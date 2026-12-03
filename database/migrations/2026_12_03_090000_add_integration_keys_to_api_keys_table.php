<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Integration keys are not tied to one application and carry scopes.
 * Existing application keys keep their application and get no scopes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->foreignId('application_id')->nullable()->change();
            $table->json('scopes')->nullable()->after('application_id');
        });
    }

    public function down(): void
    {
        // Integration keys cannot exist without the nullable column.
        DB::table('api_keys')->whereNull('application_id')->delete();

        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn('scopes');
            $table->foreignId('application_id')->nullable(false)->change();
        });
    }
};
