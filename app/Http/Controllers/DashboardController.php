<?php

namespace App\Http\Controllers;

use App\Repositories\Contracts\CertificateBatchRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Renders the post-login landing page: the four summary stat cards (total
 * users, total certificates, running/completed batches) and a short list
 * of the most recent certificate batches.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly CertificateBatchRepositoryInterface $batches,
    ) {}

    /**
     * Gather the dashboard's aggregate counts and recent-batches list and
     * render the "dashboard" Inertia page.
     */
    public function index(): Response
    {
        return Inertia::render('dashboard', [
            'stats' => [
                'totalUsers' => $this->users->countAll(),
                'totalCertificates' => $this->batches->countCertificates(),
                'runningBatches' => $this->batches->countByStatus('pending', 'processing'),
                'completedBatches' => $this->batches->countByStatus('completed', 'completed_with_errors'),
            ],
            'recentBatches' => $this->batches->paginateRecent(5)->through(fn ($batch) => [
                'id' => $batch->id,
                'name' => $batch->name,
                'status' => $batch->status,
                'progress' => $batch->progress,
                'total' => $batch->total,
                'completed' => $batch->completed,
                'failed' => $batch->failed,
            ])->items(),
        ]);
    }
}
