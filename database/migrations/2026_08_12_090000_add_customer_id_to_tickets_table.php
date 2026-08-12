<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained()->nullOnDelete();
        });

        DB::table('ticket_customer')
            ->select('ticket_id', DB::raw('MIN(customer_id) as customer_id'))
            ->groupBy('ticket_id')
            ->orderBy('ticket_id')
            ->get()
            ->each(function ($row) {
                DB::table('tickets')->where('id', $row->ticket_id)->update(['customer_id' => $row->customer_id]);
            });

        Schema::dropIfExists('ticket_customer');
    }

    public function down(): void
    {
        Schema::create('ticket_customer', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['ticket_id', 'customer_id']);
        });

        DB::table('tickets')
            ->whereNotNull('customer_id')
            ->get(['id', 'customer_id'])
            ->each(function ($ticket) {
                DB::table('ticket_customer')->insert([
                    'ticket_id' => $ticket->id,
                    'customer_id' => $ticket->customer_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_id');
        });
    }
};
