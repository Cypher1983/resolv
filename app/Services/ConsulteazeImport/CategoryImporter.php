<?php

namespace App\Services\ConsulteazeImport;

use App\Models\Category;

/**
 * Source categories, all routed to the imported Support team.
 */
class CategoryImporter implements ImportStep
{
    public function run(ImportContext $context): int
    {
        foreach ($context->source->table('categories')->orderBy('id')->get() as $source) {
            $category = new Category;
            $category->timestamps = false;
            $category->forceFill([
                'name' => trim($source->name),
                'color' => $this->color($source->color),
                'team_id' => $context->teamId,
                'created_at' => $source->created_at ?? $context->now,
                'updated_at' => $source->updated_at ?? $context->now,
            ])->save();

            $context->categories[$source->id] = $category->id;
        }

        return count($context->categories);
    }

    private function color(?string $color): string
    {
        return preg_match('/^#[0-9a-f]{6}$/i', (string) $color) ? $color : '#6B7280';
    }
}
