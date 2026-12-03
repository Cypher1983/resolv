<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Priority;
use Illuminate\Support\Str;

/**
 * Maps source priorities to ours by name and adopts the source resolve times from its SLA policies.
 */
class PriorityImporter implements ImportStep
{
    private const HOURS_PER_UNIT = ['hour' => 1, 'day' => 24, 'week' => 168, 'month' => 720];

    public function run(ImportContext $context): int
    {
        $policies = $context->source->table('policies')->get()->keyBy('priority_id');
        $updated = 0;

        foreach ($context->source->table('priorities')->orderBy('id')->get() as $source) {
            $slug = Str::slug($source->name);
            $priority = Priority::where('slug', $slug)->first();

            if (! $priority) {
                $context->warn("Source priority \"{$source->name}\" has no match; its tickets are imported as medium.");
                $context->priorities[$source->id] = 'medium';

                continue;
            }

            $context->priorities[$source->id] = $slug;
            $hours = $this->resolveHours($policies[$source->id] ?? null);

            if ($hours) {
                $priority->update(['time_to_resolve' => $hours]);
                $updated++;
            }
        }

        return $updated;
    }

    private function resolveHours(?object $policy): ?int
    {
        if (! $policy || ! $policy->resolve_within) {
            return null;
        }

        $perUnit = self::HOURS_PER_UNIT[Str::lower((string) $policy->resolve_time)] ?? 1;

        return (int) $policy->resolve_within * $perUnit;
    }
}
