<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // System-wide working hours used by the SLA clock; one row per weekday (0 = Sunday).
        Schema::create('business_hours', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('weekday')->unique();
            $table->boolean('is_open')->default(false);
            $table->string('opens_at', 5)->nullable();
            $table->string('closes_at', 5)->nullable();
            $table->timestamps();
        });

        $now = now();

        DB::table('business_hours')->insert(collect(range(0, 6))->map(fn (int $weekday) => [
            'weekday' => $weekday,
            'is_open' => $weekday >= 1 && $weekday <= 5,
            'opens_at' => $weekday >= 1 && $weekday <= 5 ? '08:00' : null,
            'closes_at' => $weekday >= 1 && $weekday <= 5 ? '16:30' : null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all());
    }

    public function down(): void
    {
        Schema::dropIfExists('business_hours');
    }
};
