<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'role', 'is_available', 'theme'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, SoftDeletes;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_available' => 'boolean',
            'last_assigned_at' => 'datetime',
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'assigned_to');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class);
    }

    public function supportedApplications(): BelongsToMany
    {
        return $this->belongsToMany(Application::class);
    }

    public function contact(): HasOne
    {
        return $this->hasOne(CustomerContact::class);
    }

    public function customer(): HasOneThrough
    {
        return $this->hasOneThrough(
            Customer::class,
            CustomerContact::class,
            'user_id',
            'id',
            'id',
            'customer_id',
        );
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isAgent(): bool
    {
        return $this->hasRole('agent');
    }

    public function isCustomer(): bool
    {
        return $this->hasRole('customer');
    }

    public function isStaff(): bool
    {
        return $this->hasAnyRole(['admin', 'agent']);
    }

    public const THEMES = ['dark', 'light'];

    /**
     * The theme this user actually sees. Only staff can choose; customers always get light.
     */
    public function effectiveTheme(): string
    {
        $theme = $this->theme ?? 'dark';

        return $this->isStaff() && in_array($theme, self::THEMES, true) ? $theme : 'light';
    }

    public function claimGuestTickets(): int
    {
        $tickets = Ticket::whereNull('user_id')
            ->where('guest_email', $this->email)
            ->get();

        if ($tickets->isEmpty()) {
            return 0;
        }

        Ticket::whereIn('id', $tickets->pluck('id'))->update(['user_id' => $this->id]);

        $tickets->each(function (Ticket $ticket) {
            if (! $ticket->customer_id && $customer = $ticket->resolveCustomer($this->email)) {
                $ticket->update(['customer_id' => $customer->id]);
            }
        });

        return $tickets->count();
    }

    public function claimCustomerContact(): void
    {
        CustomerContact::whereNull('user_id')
            ->whereRaw('LOWER(email) = ?', [strtolower($this->email)])
            ->update(['user_id' => $this->id]);
    }

    public function getRoleAttribute(mixed $value): string
    {
        return $this->getRoleNames()->first() ?? (is_string($value) ? $value : 'customer');
    }
}
