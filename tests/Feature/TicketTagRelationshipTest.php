<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketTagRelationshipTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_can_attach_and_load_tags(): void
    {
        $user = User::factory()->create();
        $tag = Tag::create([
            'name' => 'Bug',
            'color' => '#EF4444',
        ]);

        $ticket = Ticket::create([
            'subject' => 'Cannot save record',
            'description' => 'An SQL error is shown.',
            'status' => 'open',
            'priority' => 'medium',
            'user_id' => $user->id,
        ]);

        $ticket->tags()->attach($tag->id);
        $ticket->load('tags');

        $this->assertCount(1, $ticket->tags);
        $this->assertSame('Bug', $ticket->tags->first()->name);
    }
}
