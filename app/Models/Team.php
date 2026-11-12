<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['name', 'color', 'description'])]
class Team extends Model
{
    use HasFactory, SoftDeletes;

    public function categories(): HasMany
    {
        return $this->hasMany(Category::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('is_lead');
    }

    public function leads(): BelongsToMany
    {
        return $this->users()->wherePivot('is_lead', true);
    }

    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'team_customer');
    }
}
