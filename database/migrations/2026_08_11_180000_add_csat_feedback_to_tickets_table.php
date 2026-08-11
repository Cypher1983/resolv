<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedTinyInteger('csat_rating')->nullable()->after('sla_warning_sent_at');
            $table->text('csat_comment')->nullable()->after('csat_rating');
            $table->timestamp('csat_submitted_at')->nullable()->after('csat_comment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['csat_rating', 'csat_comment', 'csat_submitted_at']);
        });
    }
};
