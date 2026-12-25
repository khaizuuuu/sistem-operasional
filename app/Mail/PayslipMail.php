<?php

namespace App\Mail;

use App\Models\Payroll;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PayslipMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Payroll $payroll,
        public string $filePath,
        public string $signedUrl,
    ) {
        $this->payroll->loadMissing(['payrollPeriod', 'employee.user']);
    }

    public function envelope(): Envelope
    {
        $period = $this->payroll->payrollPeriod;
        $employeeName = $this->payroll->employee?->user?->name ?? "Karyawan #{$this->payroll->employee_id}";

        return new Envelope(
            subject: sprintf('Slip Gaji %02d/%04d - %s', $period->month, $period->year, $employeeName),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payslip',
        );
    }

    /**
     * @return list<Attachment>
     */
    public function attachments(): array
    {
        $period = $this->payroll->payrollPeriod;

        return [
            Attachment::fromStorageDisk('private', $this->filePath)
                ->as(sprintf('slip-gaji-%04d-%02d.pdf', $period->year, $period->month))
                ->withMime('application/pdf'),
        ];
    }
}
