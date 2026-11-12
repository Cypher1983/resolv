<?php

namespace App\Mail;

use App\Reports\MonthlyCustomerReport;
use App\Reports\MonthlyReportPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonthlyCustomerReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        private readonly MonthlyCustomerReport $report,
        private readonly string $recipientName,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Your support report for {$this->report->periodLabel()}",
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.monthly-customer-report',
            with: [
                'recipientName' => $this->recipientName,
                'report' => $this->report->data(),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $pdf = new MonthlyReportPdf($this->report);

        return [
            Attachment::fromData(fn () => $pdf->output(), $pdf->filename())->withMime('application/pdf'),
        ];
    }
}
