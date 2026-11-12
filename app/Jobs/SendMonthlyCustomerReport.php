<?php

namespace App\Jobs;

use App\Mail\MonthlyCustomerReportMail;
use App\Models\Customer;
use App\Models\MonthlyReport;
use App\Reports\MonthlyCustomerReport;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Email one customer's report for one month and record the attempt in the send log.
 * Failures are logged rather than retried, so a bad address can't spam the queue.
 */
class SendMonthlyCustomerReport implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public readonly int $customerId,
        public readonly string $period,
        public readonly ?int $sentBy = null,
    ) {}

    public function handle(): void
    {
        $customer = Customer::find($this->customerId);

        if (! $customer) {
            return;
        }

        $report = new MonthlyCustomerReport($customer, CarbonImmutable::parse($this->period));
        $recipient = $customer->reportRecipient();

        $log = MonthlyReport::create([
            'customer_id' => $customer->id,
            'period' => $report->period()->toDateString(),
            'recipient_email' => $recipient['email'] ?? null,
            'sent_by' => $this->sentBy,
        ]);

        if (! $recipient) {
            $log->update(['failed_at' => now(), 'error' => 'No default contact or customer email address.']);

            return;
        }

        try {
            Mail::to($recipient['email'], $recipient['name'])->send(new MonthlyCustomerReportMail($report, $recipient['name']));
            $log->update(['sent_at' => now()]);
        } catch (Throwable $e) {
            $log->update(['failed_at' => now(), 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            Log::warning('Monthly customer report failed', ['customer_id' => $customer->id, 'period' => $this->period, 'error' => $e->getMessage()]);
        }
    }
}
