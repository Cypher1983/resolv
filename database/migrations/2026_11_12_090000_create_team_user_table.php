<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('team_user', function (Blueprint $table) {
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['team_id', 'user_id']);
        });

        // Carry each user's existing single team over to the pivot.
        DB::table('team_user')->insertUsing(
            ['team_id', 'user_id'],
            DB::table('users')->whereNotNull('team_id')->select('team_id', 'id'),
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('team_user');
    }
};
