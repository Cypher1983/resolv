<?php

namespace App\Console\Commands;

use App\Models\Ticket;
use App\Services\ConsulteazeImport\AttachmentImporter;
use App\Services\ConsulteazeImport\AutomationSilencer;
use App\Services\ConsulteazeImport\CategoryImporter;
use App\Services\ConsulteazeImport\CustomerImporter;
use App\Services\ConsulteazeImport\ImportContext;
use App\Services\ConsulteazeImport\ImportStep;
use App\Services\ConsulteazeImport\PriorityImporter;
use App\Services\ConsulteazeImport\ReplyImporter;
use App\Services\ConsulteazeImport\StaffImporter;
use App\Services\ConsulteazeImport\TicketImporter;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

#[Signature('import:consulteaze-support
    {--database=consulteaze_support : Source database, on the same server as the default connection}
    {--files= : Source app storage folder that holds tickets/ and reply_tickets/}')]
#[Description('Import staff, customers, tickets, replies and attachments from the Consulteaze Support (TicketGo) database')]
class ImportConsulteazeSupport extends Command
{
    public function handle(): int
    {
        if (Ticket::withTrashed()->exists()) {
            $this->components->error('Tickets already exist. Import into an empty database (php artisan migrate:fresh).');

            return self::FAILURE;
        }

        $context = new ImportContext($this->sourceConnection(), rtrim((string) $this->option('files'), '/\\'), CarbonImmutable::now());

        // Imported history must not trigger observers, activity entries or notifications.
        Model::withoutEvents(fn () => DB::transaction(function () use ($context) {
            foreach ($this->steps() as $label => $step) {
                $this->components->twoColumnDetail($label, (string) $step->run($context));
            }
        }));

        foreach ($context->warnings as $warning) {
            $this->components->warn($warning);
        }

        $this->components->info('Import complete.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, ImportStep>
     */
    private function steps(): array
    {
        return [
            'Staff' => new StaffImporter,
            'Categories' => new CategoryImporter,
            'Priority SLA hours' => new PriorityImporter,
            'Customer contacts' => new CustomerImporter,
            'Tickets' => new TicketImporter,
            'Replies' => new ReplyImporter,
            'Attachments' => new AttachmentImporter,
            'Tickets with automations marked done' => new AutomationSilencer,
        ];
    }

    private function sourceConnection(): Connection
    {
        $default = config('database.default');

        config(['database.connections.consulteaze_support' => array_merge(
            config("database.connections.{$default}"),
            ['database' => $this->option('database')],
        )]);

        return DB::connection('consulteaze_support');
    }
}
