<?php

namespace App\Services;

use App\Jobs\GenerateCertificateJob;
use App\Models\CertificateBatch;
use App\Models\User;
use App\Repositories\Contracts\CertificateBatchRepositoryInterface;
use Illuminate\Support\Facades\DB;

/**
 * Kicks off a certificate generation run: creates the batch and its
 * per-user certificate rows, then dispatches one queue job per certificate.
 */
class CertificateBatchService
{
    public function __construct(
        private readonly CertificateBatchRepositoryInterface $batches,
    ) {}

    /**
     * Create a batch plus a "pending" certificate row for each selected
     * user, then dispatch one GenerateCertificateJob per certificate.
     *
     * The batch/certificate rows are created and committed inside their own
     * transaction *before* any jobs are dispatched, since the database
     * queue driver runs with after_commit=false: dispatching from inside an
     * open transaction risks a worker picking up the job before the row it
     * depends on is actually committed.
     *
     * @param  array<int, int>  $userIds
     */
    public function generateForUsers(array $userIds, User $createdBy): CertificateBatch
    {
        $batch = DB::transaction(function () use ($userIds, $createdBy) {
            $batch = $this->batches->create([
                'name' => 'Certificate Batch #'.now()->format('YmdHis'),
                'status' => 'pending',
                'total' => count($userIds),
                'created_by' => $createdBy->id,
            ]);

            foreach ($userIds as $userId) {
                $batch->certificates()->create([
                    'user_id' => $userId,
                    'certificate_number' => sprintf('CERT-%d-%04d', $batch->id, $userId),
                    'status' => 'pending',
                ]);
            }

            return $batch;
        });

        foreach ($batch->certificates as $certificate) {
            GenerateCertificateJob::dispatch($certificate->id);
        }

        return $batch;
    }
}
