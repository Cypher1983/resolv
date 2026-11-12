<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('team_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('team_id')->nullable()->after('role')->constrained()->nullOnDelete();
        });

        // Restore a single team per user from the pivot (lowest team id wins).
        DB::table('team_user')
            ->selectRaw('user_id, MIN(team_id) as team_id')
            ->groupBy('user_id')
            ->get()
            ->each(fn ($row) => DB::table('users')->where('id', $row->user_id)->update(['team_id' => $row->team_id]));
    }
};
