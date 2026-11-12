<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tie-breaker for automatic assignment: the user assigned longest ago goes first.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('last_assigned_at')->nullable()->after('is_available');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_assigned_at');
        });
    }
};
