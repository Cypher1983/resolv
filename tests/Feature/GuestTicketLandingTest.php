<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Category;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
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

    public function test_landing_page_lists_only_active_applications(): void
    {
        Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);
        Application::create(['name' => 'Retired', 'slug' => 'retired', 'is_active' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('applications', 1)
            ->where('applications.0.name', 'CRM'));
    }

    public function test_guest_can_choose_the_affected_application(): void
    {
        $crm = Application::create(['name' => 'CRM', 'slug' => 'crm', 'is_active' => true]);

        $this->post('/guest/tickets', [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'CRM is slow',
            'description' => 'Pages take a minute to load.',
            'application_id' => $crm->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', ['subject' => 'CRM is slow', 'application_id' => $crm->id]);
    }

    public function test_guest_cannot_choose_an_inactive_application(): void
    {
        $retired = Application::create(['name' => 'Retired', 'slug' => 'retired', 'is_active' => false]);

        $this->post('/guest/tickets', [
            'name' => 'Jane Visitor',
            'email' => 'jane@example.com',
            'subject' => 'Old system',
            'description' => 'Still using it.',
            'application_id' => $retired->id,
        ])->assertSessionHasErrors('application_id');
    }
}
