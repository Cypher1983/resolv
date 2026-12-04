<?php

namespace App\Models;

use App\Observers\TicketSlaObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

#[ObservedBy([TicketSlaObserver::class])]
class Ticket extends Model
{
    use LogsActivity, SoftDeletes;

    /** Source of tickets opened by WatchTowerX through the integration API. */
    public const SOURCE_WATCHTOWERX = 'watchtowerx';

    protected $fillable = [
        'reference_id',
        'subject',
        'description',
        'status',
        'priority',
        'category_id',
        'application_id',
        'source',
        'external_ref',
        'team_id',
        'user_id',
        'customer_id',
        'guest_name',
        'guest_email',
        'assigned_to',
        'first_replied_at',
        'resolved_at',
        'closed_at',
        'sla_breached_at',
        'sla_due_at',
        'sla_paused_at',
        'sla_paused_minutes',
        'sla_met',
        'resolution_business_minutes',
        'sla_warning_sent_at',
        'agent_reminder_sent_at',
        'customer_reminder_sent_at',
        'escalated_at',
        'unassigned_escalated_at',
        'csat_rating',
        'csat_comment',
        'csat_submitted_at',
    ];

    protected $appends = [
        'requester_name',
        'requester_email',
        'effective_sla_hours',
    ];

    protected $casts = [
        'first_replied_at' => 'datetime',
        'resolved_at' => 'datetime',
        'closed_at' => 'datetime',
        'sla_breached_at' => 'datetime',
        'sla_due_at' => 'datetime',
        'sla_paused_at' => 'datetime',
        'sla_paused_minutes' => 'integer',
        'sla_met' => 'boolean',
        'resolution_business_minutes' => 'integer',
        'sla_warning_sent_at' => 'datetime',
        'agent_reminder_sent_at' => 'datetime',
        'customer_reminder_sent_at' => 'datetime',
        'escalated_at' => 'datetime',
        'unassigned_escalated_at' => 'datetime',
        'csat_submitted_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        // Only user-facing fields; system timestamps, guest details and CSAT data stay out of the log.
        return LogOptions::defaults()
            ->useLogName('ticket')
            ->logOnly(['subject', 'status', 'priority', 'category_id', 'application_id', 'team_id', 'assigned_to', 'customer_id'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Why the system (not a person) is changing this ticket; stored on the next activity entry.
     */
    public ?string $automationReason = null;

    /**
     * Update the ticket on the system's behalf, recording the reason in the activity log.
     */
    public function updateAutomatically(array $attributes, string $reason): bool
    {
        $this->automationReason = $reason;

        try {
            return $this->update($attributes);
        } finally {
            $this->automationReason = null;
        }
    }

    public function beforeActivityLogged(Model $activity, string $event): void
    {
        if ($this->automationReason !== null) {
            $activity->properties = $activity->properties->put('automation', $this->automationReason);
        }
    }

    protected static function booted(): void
    {
        static::created(function (Ticket $ticket) {
            $ticket->updateQuietly([
                'reference_id' => 'TKT-'.str_pad($ticket->id, 5, '0', STR_PAD_LEFT),
            ]);
        });

        // A new assignee starts with a clean slate: escalations can fire again for them.
        static::updating(function (Ticket $ticket) {
            if ($ticket->isDirty('assigned_to')) {
                $ticket->escalated_at = null;
                $ticket->unassigned_escalated_at = null;
            }
        });

        static::deleting(function (Ticket $ticket) {
            if ($ticket->isForceDeleting()) {
                $ticket->attachments()->withTrashed()->get()->each(function (TicketAttachment $attachment) {
                    if (Storage::disk('local')->exists($attachment->path)) {
                        Storage::disk('local')->delete($attachment->path);
                    }
                });

                $ticket->attachments()->withTrashed()->forceDelete();

                return;
            }

            $ticket->attachments()->delete();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function prioritySetting(): BelongsTo
    {
        return $this->belongsTo(Priority::class, 'priority', 'slug');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class)->orderBy('created_at');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class)->latest();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'ticket_tag');
    }

    public function customer(): BelongsTo
    {
        // A deleted customer stays on its tickets, keeping their history and SLA targets
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function effectiveSlaHours(): ?int
    {
        if ($this->customer_id && $this->prioritySetting) {
            $override = $this->customer->prioritySlas
                ->firstWhere('priority_id', $this->prioritySetting->id);

            if ($override) {
                return $override->time_to_resolve;
            }
        }

        return $this->prioritySetting?->time_to_resolve;
    }

    public function getEffectiveSlaHoursAttribute(): ?int
    {
        return $this->effectiveSlaHours();
    }

    public function resolveCustomer(string $email): ?Customer
    {
        $contact = CustomerContact::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

        return $contact?->customer ?? Customer::whereRaw('LOWER(email) = ?', [strtolower($email)])->first();
    }

    public function getRequesterNameAttribute(): string
    {
        return $this->user?->name ?? $this->guest_name ?? 'Guest';
    }

    public function getRequesterEmailAttribute(): ?string
    {
        return $this->user?->email ?? $this->guest_email;
    }

    public function scopeForUser($query, User $user)
    {
        if (! $user->hasRole('customer')) {
            return $query;
        }

        $contact = $user->contact;

        if ($contact && $contact->can_view_all_tickets) {
            return $query->where('customer_id', $contact->customer_id);
        }

        return $query->where('user_id', $user->id);
    }

    public function isViewableBy(User $user): bool
    {
        if (! $user->hasRole('customer')) {
            return true;
        }

        if ($this->user_id === $user->id) {
            return true;
        }

        $contact = $user->contact;

        return $contact
            && $contact->can_view_all_tickets
            && $this->customer_id === $contact->customer_id;
    }

    public function scopeWithStatus($query, ?string $status)
    {
        if ($status && $status !== 'all') {
            return $query->where('status', $status);
        }

        return $query;
    }

    /**
     * Open tickets not yet breached whose SLA is due within the window and not paused.
     */
    public function scopeSlaAtRisk($query, int $withinMinutes = 120)
    {
        return $query->whereNotIn('status', ['resolved', 'closed'])
            ->whereNull('sla_breached_at')
            ->whereNull('sla_paused_at')
            ->whereNotNull('sla_due_at')
            ->where('sla_due_at', '<=', now()->addMinutes($withinMinutes));
    }

    /**
     * Open tickets whose SLA has been breached.
     */
    public function scopeSlaBreached($query)
    {
        return $query->whereNotIn('status', ['resolved', 'closed'])
            ->whereNotNull('sla_breached_at');
    }

    public function notifyRequester(Notification $notification): void
    {
        if ($this->user) {
            $this->user->notify($notification);

            return;
        }

        if ($this->guest_email) {
            NotificationFacade::route('mail', $this->guest_email)->notify($notification);
        }
    }

    public function guestTrackUrl(int $days = 90): string
    {
        return URL::temporarySignedRoute('tickets.track.show', now()->addDays($days), ['ticket' => $this->id]);
    }
}
