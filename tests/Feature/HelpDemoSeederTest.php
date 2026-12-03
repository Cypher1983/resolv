<?php

namespace Tests\Feature;

use App\Models\Ticket;
use App\Models\User;
use Database\Seeders\HelpDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HelpDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_a_login_for_each_role_with_fictional_emails(): void
    {
        $this->seed(HelpDemoSeeder::class);

        $this->assertTrue(User::where('email', 'admin@resolv.example')->sole()->hasRole('admin'));
        $this->assertTrue(User::where('email', 'sarah@resolv.example')->sole()->hasRole('agent'));
        $this->assertTrue(User::where('email', 'thandi@kestrel.example')->sole()->hasRole('customer'));

        $this->assertSame(0, User::where('email', 'not like', '%.example')->count());
    }

    public function test_it_seeds_tickets_with_references_slas_and_every_status(): void
    {
        $this->seed(HelpDemoSeeder::class);

        $this->assertSame(0, Ticket::whereNull('reference_id')->count());
        $this->assertSame(0, Ticket::whereNull('sla_due_at')->count());
        $this->assertEqualsCanonicalizing(
            ['open', 'pending', 'resolved', 'closed'],
            Ticket::distinct()->pluck('status')->all(),
        );
        $this->assertTrue(Ticket::whereNotNull('guest_email')->exists());
    }
}
