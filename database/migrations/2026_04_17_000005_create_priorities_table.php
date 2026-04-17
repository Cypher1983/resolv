<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('priorities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('color', 7)->default('#64748B');
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('time_to_resolve')->default(24);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });

        $now = now();

        DB::table('priorities')->insert([
            [
                'name' => 'Low',
                'slug' => 'low',
                'color' => '#64748B',
                'description' => 'Low impact issues and routine requests.',
                'time_to_resolve' => 72,
                'position' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Medium',
                'slug' => 'medium',
                'color' => '#3B82F6',
                'description' => 'Standard support requests needing timely attention.',
                'time_to_resolve' => 24,
                'position' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'High',
                'slug' => 'high',
                'color' => '#F59E0B',
                'description' => 'Business-impacting issues that should be prioritised.',
                'time_to_resolve' => 8,
                'position' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Urgent',
                'slug' => 'urgent',
                'color' => '#EF4444',
                'description' => 'Critical incidents requiring immediate response.',
                'time_to_resolve' => 4,
                'position' => 4,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('priorities');
    }
};
