<?php

namespace App\Console\Commands;

use App\Jobs\RecalculateOpenTicketSla;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tickets:recalculate-sla')]
#[Description('Recompute SLA due dates for all unresolved tickets using the current business calendar')]
class RecalculateTicketSla extends Command
{
    public function handle(): void
    {
        $count = (new RecalculateOpenTicketSla)->handle();

        $this->info("Recalculated SLA for {$count} ticket(s).");
    }
}
