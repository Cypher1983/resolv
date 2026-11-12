<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Who staff alerts about a ticket go to.
 */
class TicketRecipients
{
    /**
     * Reminders and SLA alerts: the assignee, else the available members of the
     * ticket's team, else every admin.
     *
     * @return Collection<int, User>
     */
    public static function responders(Ticket $ticket): Collection
    {
        if ($ticket->assignedAgent) {
            return collect([$ticket->assignedAgent]);
        }

        $members = $ticket->team?->users()->where('users.is_available', true)->get() ?? collect();

        return $members->isNotEmpty() ? $members : self::admins();
    }

    /**
     * Escalations: the leads of the ticket's team, else every admin.
     *
     * @return Collection<int, User>
     */
    public static function leads(Ticket $ticket): Collection
    {
        $leads = $ticket->team?->leads()->get() ?? collect();

        return $leads->isNotEmpty() ? $leads : self::admins();
    }

    /**
     * @return Collection<int, User>
     */
    public static function admins(): Collection
    {
        // whereHas rather than User::role(), which throws when the role does not exist yet.
        return User::whereHas('roles', fn ($q) => $q->where('name', 'admin')->where('guard_name', 'web'))->get();
    }
}
