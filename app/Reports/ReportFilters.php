<?php

namespace App\Reports;

use App\Models\Setting;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Report scope: a period (whole days in the business timezone) plus optional
 * customer/team/agent/priority filters. Agents are limited to their own teams.
 */
final class ReportFilters
{
    /**
     * @param  array<int, int>|null  $teamScope  team ids the viewer may see; null = everything
     */
    public function __construct(
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?int $customerId = null,
        public readonly ?int $teamId = null,
        public readonly ?int $agentId = null,
        public readonly ?string $priority = null,
        public readonly ?array $teamScope = null,
    ) {}

    public static function fromRequest(Request $request, User $viewer): self
    {
        $timezone = self::timezone();
        $from = $request->filled('from')
            ? CarbonImmutable::parse($request->string('from')->value(), $timezone)
            : CarbonImmutable::now($timezone)->startOfMonth();
        $to = $request->filled('to')
            ? CarbonImmutable::parse($request->string('to')->value(), $timezone)
            : CarbonImmutable::now($timezone);

        return new self(
            from: $from->startOfDay()->utc(),
            to: $to->endOfDay()->utc(),
            customerId: $request->integer('customer_id') ?: null,
            teamId: $request->integer('team_id') ?: null,
            agentId: $request->integer('agent_id') ?: null,
            priority: $request->string('priority')->value() ?: null,
            teamScope: $viewer->isAdmin() ? null : $viewer->teams()->pluck('teams.id')->all(),
        );
    }

    /**
     * A calendar month for one customer, as used by the monthly customer report.
     */
    public static function forCustomerMonth(int $customerId, CarbonImmutable $month): self
    {
        $start = $month->setTimezone(self::timezone())->startOfMonth();

        return new self(
            from: $start->utc(),
            to: $start->endOfMonth()->utc(),
            customerId: $customerId,
        );
    }

    public static function timezone(): string
    {
        return Setting::get('sla.timezone', config('app.timezone'));
    }

    /**
     * Period boundaries as business-timezone dates, for echoing back to the filter form.
     *
     * @return array{from: string, to: string}
     */
    public function dates(): array
    {
        return [
            'from' => $this->from->setTimezone(self::timezone())->toDateString(),
            'to' => $this->to->setTimezone(self::timezone())->toDateString(),
        ];
    }
}
