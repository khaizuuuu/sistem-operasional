<?php

namespace App\Jobs;

use App\Mail\PayslipMail;
use App\Models\Payroll;
use App\Models\PayslipDelivery;
use App\Services\PayslipService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendPayslipJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $payrollId,
        public int $deliveryId,
    ) {}

    public function handle(PayslipService $payslipService): void
    {
        $delivery = PayslipDelivery::query()->findOrFail($this->deliveryId);
        $payroll = Payroll::query()
            ->with(['payrollPeriod', 'employee.user', 'employee.department', 'employee.position', 'items'])
            ->findOrFail($this->payrollId);

        try {
            $document = $payslipService->ensureArchivePdf($payroll);
            $signedUrl = $payslipService->signedDownloadUrl($payroll);

            Mail::to($delivery->email)->send(new PayslipMail($payroll, $document->file_path, $signedUrl));

            $delivery->update([
                'status' => 'sent',
                'sent_at' => now(),
                'error' => null,
            ]);
        } catch (Throwable $e) {
            $delivery->update([
                'status' => 'failed',
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
