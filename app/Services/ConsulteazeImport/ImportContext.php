<?php

namespace App\Services\ConsulteazeImport;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;

/**
 * State shared by the import steps: the source connection and the
 * source id => new id maps each step builds for the steps after it.
 */
class ImportContext
{
    /** @var array<int, int> source user id => user id */
    public array $users = [];

    /** @var array<int, int> source category id => category id */
    public array $categories = [];

    /** @var array<int, string> source priority id => priority slug */
    public array $priorities = [];

    /** @var array<string, array{user_id: ?int, customer_id: ?int, name: string, email: string}> lowercased email => requester (no user_id for guests) */
    public array $requesters = [];

    /** @var array<int, int> source ticket id => ticket id */
    public array $tickets = [];

    /** @var array<int, array{user_id: ?int, customer_id: ?int, name: string, email: string}> source ticket id => requester */
    public array $ticketRequesters = [];

    /** @var array<int, array{id: int, user_id: ?int}> source conversion id => reply */
    public array $replies = [];

    public ?int $teamId = null;

    /** @var list<string> */
    public array $warnings = [];

    public function __construct(
        public readonly Connection $source,
        public readonly string $filesPath,
        public readonly CarbonImmutable $now,
    ) {}

    public function warn(string $message): void
    {
        $this->warnings[] = $message;
    }
}
