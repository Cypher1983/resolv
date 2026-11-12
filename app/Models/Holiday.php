<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class Holiday extends Model
{
    protected $fillable = [
        'date',
        'name',
        'repeats_annually',
    ];

    protected $casts = [
        'date' => 'date',
        'repeats_annually' => 'boolean',
    ];

    public function fallsOn(CarbonInterface $day): bool
    {
        return $this->repeats_annually
            ? $this->date->format('m-d') === $day->format('m-d')
            : $this->date->isSameDay($day);
    }
}
