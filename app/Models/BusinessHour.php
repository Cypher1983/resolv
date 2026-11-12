<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessHour extends Model
{
    protected $fillable = [
        'weekday',
        'is_open',
        'opens_at',
        'closes_at',
    ];

    protected $casts = [
        'weekday' => 'integer',
        'is_open' => 'boolean',
    ];

    /**
     * Opening time as minutes after midnight, or null when closed.
     */
    public function opensAtMinutes(): ?int
    {
        return $this->is_open ? self::toMinutes($this->opens_at) : null;
    }

    /**
     * Closing time as minutes after midnight ("24:00" = 1440), or null when closed.
     */
    public function closesAtMinutes(): ?int
    {
        return $this->is_open ? self::toMinutes($this->closes_at) : null;
    }

    private static function toMinutes(?string $time): ?int
    {
        if (! $time) {
            return null;
        }

        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return $hours * 60 + $minutes;
    }
}
