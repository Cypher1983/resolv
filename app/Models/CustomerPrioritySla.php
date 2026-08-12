<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerPrioritySla extends Model
{
    protected $table = 'customer_priority_sla';

    protected $fillable = [
        'customer_id',
        'priority_id',
        'time_to_resolve',
    ];

    protected $casts = [
        'time_to_resolve' => 'integer',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function priority(): BelongsTo
    {
        return $this->belongsTo(Priority::class);
    }
}
