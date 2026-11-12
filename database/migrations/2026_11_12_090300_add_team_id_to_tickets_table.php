<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The team that owns the ticket, set by routing; the ticket sits in this team's queue until an agent takes it.
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('application_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
        });
    }
};
