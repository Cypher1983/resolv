<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GuestTicketLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_page_is_a_public_ticket_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertOk();
    }

    public function test_guest_can_submit_a_ticket_from_the_landing_page(): void
    {
        $category = Category::create([
            'name' => 'General Support',
            'color' => '#2563EB',
            'description' => 'General questions',
        ]);

        $response = $this->post('/guest/tickets', [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Need help with onboarding',
            'description' => 'I am unable to complete the first step.',
            'category_id' => $category->id,
        ]);

        $response->assertRedirectContains('/submitted');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', [
            'subject' => 'Need help with onboarding',
            'guest_name' => 'Jane Visitor',
            'guest_email' => 'jane@example.com',
            'category_id' => $category->id,
            'status' => 'open',
        ]);
    }

    public function test_guest_can_submit_a_ticket_with_multiple_attachments(): void
    {
        Storage::fake('local');

        $category = Category::create([
            'name' => 'Billing',
            'color' => '#2563EB',
            'description' => 'Billing questions',
        ]);

        $response = $this->post('/guest/tickets', [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Need help with invoice',
            'description' => 'Please see the attached documents.',
            'category_id' => $category->id,
            'attachments' => [
                UploadedFile::fake()->create('invoice.pdf', 120, 'application/pdf'),
                UploadedFile::fake()->create('statement.docx', 180, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ],
        ]);

        $response->assertRedirectContains('/submitted');
        $response->assertSessionHasNoErrors();

        $ticket = Ticket::query()->with('attachments')->where('subject', 'Need help with invoice')->firstOrFail();

        $this->assertCount(2, $ticket->attachments);
        $this->assertDatabaseCount('ticket_attachments', 2);

        foreach ($ticket->attachments as $attachment) {
            Storage::disk('local')->assertExists($attachment->path);
        }
    }
}
