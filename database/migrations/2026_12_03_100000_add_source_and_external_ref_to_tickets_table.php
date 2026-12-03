<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a ticket came from, e.g. "watchtowerx", and that system's own
 * reference for it. Unique together, so a retried request finds the
 * ticket it already opened. Existing tickets keep both empty.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('source', 50)->nullable()->after('application_id');
            $table->string('external_ref', 191)->nullable()->after('source');
            $table->unique(['source', 'external_ref']);
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropUnique(['source', 'external_ref']);
            $table->dropColumn(['source', 'external_ref']);
        });
    }
};
