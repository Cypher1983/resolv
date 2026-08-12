<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_priority_sla', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('priority_id')->constrained('priorities')->cascadeOnDelete();
            $table->unsignedInteger('time_to_resolve');
            $table->timestamps();
            $table->unique(['customer_id', 'priority_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_priority_sla');
    }
};
