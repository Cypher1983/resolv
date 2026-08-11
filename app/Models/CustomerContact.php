<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerContact extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'customer_id',
        'user_id',
        'name',
        'email',
        'phone',
        'role',
        'is_default',
        'can_view_all_tickets',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'can_view_all_tickets' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updated(function (CustomerContact $contact) {
            if (! $contact->wasChanged('customer_id')) {
                return;
            }

            $previousCustomerId = $contact->getOriginal('customer_id');

            Ticket::query()
                ->where(function ($query) use ($contact) {
                    $query->whereRaw('LOWER(guest_email) = ?', [strtolower($contact->email)]);

                    if ($contact->user_id) {
                        $query->orWhere('user_id', $contact->user_id);
                    }
                })
                ->get()
                ->each(function (Ticket $ticket) use ($previousCustomerId, $contact) {
                    if ($previousCustomerId) {
                        $ticket->customers()->detach($previousCustomerId);
                    }

                    $ticket->customers()->syncWithoutDetaching([$contact->customer_id]);
                });
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
