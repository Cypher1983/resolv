<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Days the SLA clock does not run. Annual holidays match on month/day every year.
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->string('name');
            $table->boolean('repeats_annually')->default(false);
            $table->timestamps();

            $table->index('date');
        });

        $now = now();

        // South African public holidays. Fixed-date ones repeat every year; Easter-based ones are per year.
        $holidays = [
            ['2026-01-01', "New Year's Day", true],
            ['2026-03-21', 'Human Rights Day', true],
            ['2026-04-27', 'Freedom Day', true],
            ['2026-05-01', "Workers' Day", true],
            ['2026-06-16', 'Youth Day', true],
            ['2026-08-09', "National Women's Day", true],
            ['2026-09-24', 'Heritage Day', true],
            ['2026-12-16', 'Day of Reconciliation', true],
            ['2026-12-25', 'Christmas Day', true],
            ['2026-12-26', 'Day of Goodwill', true],
            ['2027-03-26', 'Good Friday', false],
            ['2027-03-29', 'Family Day', false],
            ['2028-04-14', 'Good Friday', false],
            ['2028-04-17', 'Family Day', false],
        ];

        DB::table('holidays')->insert(array_map(fn (array $holiday) => [
            'date' => $holiday[0],
            'name' => $holiday[1],
            'repeats_annually' => $holiday[2],
            'created_at' => $now,
            'updated_at' => $now,
        ], $holidays));
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
