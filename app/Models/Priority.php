<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Priority extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'color',
        'description',
        'time_to_resolve',
        'position',
    ];

    protected $casts = [
        'time_to_resolve' => 'integer',
        'position' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'priority', 'slug');
    }

    public function customerOverrides(): HasMany
    {
        return $this->hasMany(CustomerPrioritySla::class);
    }
}
