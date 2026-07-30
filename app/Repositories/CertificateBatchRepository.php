<?php

namespace App\Repositories;

use App\Models\Certificate;
use App\Models\CertificateBatch;
use App\Repositories\Contracts\CertificateBatchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Eloquent-backed implementation of CertificateBatchRepositoryInterface.
 */
class CertificateBatchRepository implements CertificateBatchRepositoryInterface
{
    /**
     * Insert a new batch row.
     */
    public function create(array $attributes): CertificateBatch
    {
        return CertificateBatch::query()->create($attributes);
    }

    /**
     * List batches newest/oldest first, optionally narrowed to a single
     * status.
     */
    public function paginateRecent(int $perPage = 10, ?string $status = null, string $sort = 'desc'): LengthAwarePaginator
    {
        return CertificateBatch::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('created_at', $sort === 'asc' ? 'asc' : 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * List individual generated certificates newest/oldest first, with
     * their user and batch eager-loaded, optionally narrowed to a single
     * status.
     */
    public function paginateCertificates(int $perPage = 15, ?string $status = null, string $sort = 'desc'): LengthAwarePaginator
    {
        return Certificate::query()
            ->with(['user:id,name,department', 'batch:id,name'])
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('created_at', $sort === 'asc' ? 'asc' : 'desc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Fetch one batch with its certificates and each certificate's user
     * eager-loaded, to avoid N+1 queries when rendering the progress page.
     */
    public function findWithCertificates(int $id): CertificateBatch
    {
        return CertificateBatch::query()
            ->with(['certificates.user:id,name,department'])
            ->findOrFail($id);
    }

    /**
     * Count how many batches currently sit in any of the given statuses.
     */
    public function countByStatus(string ...$statuses): int
    {
        return CertificateBatch::query()->whereIn('status', $statuses)->count();
    }

    /**
     * Count every certificate that has finished generating successfully,
     * across all batches.
     */
    public function countCertificates(): int
    {
        return Certificate::query()->where('status', 'completed')->count();
    }

    /**
     * Whether any batch row exists at all.
     */
    public function existsAny(): bool
    {
        return CertificateBatch::query()->exists();
    }

    /**
     * Whether any certificate row exists at all.
     */
    public function certificateExistsAny(): bool
    {
        return Certificate::query()->exists();
    }
}
