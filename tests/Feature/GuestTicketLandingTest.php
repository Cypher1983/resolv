<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $response->assertRedirect('/');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tickets', [
            'subject' => 'Need help with onboarding',
            'guest_name' => 'Jane Visitor',
            'guest_email' => 'jane@example.com',
            'category_id' => $category->id,
            'status' => 'open',
        ]);
    }
}
