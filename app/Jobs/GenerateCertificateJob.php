<?php

namespace App\Jobs;

use App\Actions\GenerateCertificatePdfAction;
use App\Models\Certificate;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * The unit of background work dispatched once per selected employee when a
 * certificate batch is generated. Simulates a slow real-world processing
 * step, renders the PDF, and updates both the certificate row and the
 * parent batch's aggregate progress — which is what the frontend polls.
 */
class GenerateCertificateJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $certificateId,
    ) {}

    /**
     * Mark the batch as processing this employee, simulate a 2-second
     * processing delay, render the PDF, and record success or failure on
     * both the certificate and its parent batch.
     */
    public function handle(GenerateCertificatePdfAction $generatePdf): void
    {
        $certificate = Certificate::query()->with('user', 'batch')->findOrFail($this->certificateId);
        $batch = $certificate->batch;

        $batch->markProcessingUser($certificate->user->name);

        // Simulates a slow, real-world certificate rendering/delivery step.
        sleep(2);

        try {
            $path = $generatePdf->handle($certificate);

            $certificate->update([
                'pdf_path' => $path,
                'status' => 'completed',
            ]);

            $batch->recordResult(succeeded: true);
        } catch (Throwable $exception) {
            $certificate->update(['status' => 'failed']);
            $batch->recordResult(succeeded: false);

            throw $exception;
        }
    }
}
