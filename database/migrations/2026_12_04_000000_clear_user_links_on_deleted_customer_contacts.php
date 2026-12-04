<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Soft-deleted contacts kept their unique user_id, which stopped that user's
     * live contact being linked again (and failed their login). Release them.
     */
    public function up(): void
    {
        DB::table('customer_contacts')
            ->whereNotNull('deleted_at')
            ->whereNotNull('user_id')
            ->update(['user_id' => null]);
    }

    public function down(): void
    {
        // The released links cannot be restored.
    }
};
