<?php

namespace App\Repositories\Contracts;

use App\Models\Certificate;
use App\Models\CertificateBatch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Persistence boundary for certificate batches, so controllers/services
 * depend on this abstraction rather than the Eloquent model directly.
 */
interface CertificateBatchRepositoryInterface
{
    /**
     * Create a new batch record from already-validated attributes.
     */
    public function create(array $attributes): CertificateBatch;

    /**
     * Paginate batches, optionally filtered by status, sorted by creation
     * date, for the "recent batches" list on the dashboard.
     *
     * @return LengthAwarePaginator<int, CertificateBatch>
     */
    public function paginateRecent(int $perPage = 10, ?string $status = null, string $sort = 'desc'): LengthAwarePaginator;

    /**
     * Paginate individual generated certificates (each with its user and
     * batch eager-loaded), optionally filtered by status, sorted by
     * creation date, for the Certificate List page.
     *
     * @return LengthAwarePaginator<int, Certificate>
     */
    public function paginateCertificates(int $perPage = 15, ?string $status = null, string $sort = 'desc'): LengthAwarePaginator;

    /**
     * Load a single batch with its certificates (and each certificate's
     * user) eager-loaded, for the progress/results page.
     */
    public function findWithCertificates(int $id): CertificateBatch;

    /**
     * Count batches currently in any of the given statuses, used for the
     * "Running Batch" / "Completed Batch" dashboard stats.
     */
    public function countByStatus(string ...$statuses): int;

    /**
     * Total number of successfully completed certificates across all
     * batches, used for the "Total Certificates" dashboard stat.
     */
    public function countCertificates(): int;

    /**
     * Whether at least one batch has ever been created, used to decide
     * whether to show the filter/pagination UI on the dashboard's recent
     * batches list.
     */
    public function existsAny(): bool;

    /**
     * Whether at least one certificate has ever been generated, used to
     * decide whether to show the filter/pagination UI on the Certificate
     * List page.
     */
    public function certificateExistsAny(): bool;
}
