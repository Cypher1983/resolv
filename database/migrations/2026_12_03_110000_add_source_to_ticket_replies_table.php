<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Marks replies an integration posted, e.g. "integration" for WatchTowerX
 * events, so they are recognised even when they are not internal. Events
 * recorded so far are the internal replies without a user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->string('source', 50)->nullable()->after('guest_email');
        });

        DB::table('ticket_replies')
            ->whereNull('user_id')
            ->where('is_internal', true)
            ->update(['source' => 'integration']);
    }

    public function down(): void
    {
        Schema::table('ticket_replies', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
