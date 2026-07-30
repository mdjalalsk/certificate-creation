<?php

namespace App\Http\Controllers;

use App\Http\Requests\Certificate\GenerateCertificatesRequest;
use App\Models\Certificate;
use App\Models\CertificateBatch;
use App\Models\User;
use App\Repositories\Contracts\CertificateBatchRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\CertificateBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-only certificate generation flow: browse past batches, pick
 * employees to generate certificates for, kick off the batch, and watch its
 * progress. Actual batch/job creation is delegated to CertificateBatchService.
 */
class CertificateBatchController extends Controller
{
    public function __construct(
        private readonly CertificateBatchRepositoryInterface $batches,
        private readonly UserRepositoryInterface $users,
        private readonly CertificateBatchService $batchService,
    ) {}

    /**
     * List individually generated certificates (not batches), filterable by
     * status and sortable by creation date. Also reports whether any
     * certificate exists at all, so the frontend can hide the
     * filter/pagination UI when there's nothing to filter yet.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', CertificateBatch::class);

        $sort = $request->string('sort')->value() === 'asc' ? 'asc' : 'desc';

        return Inertia::render('certificates/index', [
            'certificates' => $this->batches->paginateCertificates(
                status: $request->string('status')->value() ?: null,
                sort: $sort,
            )->through(fn (Certificate $certificate) => [
                'id' => $certificate->id,
                'certificate_number' => $certificate->certificate_number,
                'status' => $certificate->status,
                'user_name' => $certificate->user->name,
                'department' => $certificate->user->department,
                'batch_name' => $certificate->batch->name,
                'created_at' => $certificate->created_at?->format('F j, Y'),
            ]),
            'filters' => [
                'status' => $request->string('status')->value(),
                'sort' => $sort,
            ],
            'hasAnyCertificates' => $this->batches->certificateExistsAny(),
        ]);
    }

    /**
     * Render the employee picker used to select who a new certificate
     * batch should be generated for.
     */
    public function create(Request $request): Response
    {
        $this->authorize('create', CertificateBatch::class);

        return Inertia::render('certificates/create', [
            'users' => $this->users->search(
                term: $request->string('search')->value() ?: null,
                department: $request->string('department')->value() ?: null,
            ),
            'filters' => [
                'search' => $request->string('search')->value(),
                'department' => $request->string('department')->value(),
            ],
            'departments' => $this->users->departments(),
        ]);
    }

    /**
     * Kick off a new certificate batch for the selected users and redirect
     * straight to its progress page. GenerateCertificatesRequest has
     * already validated that at least one valid user was selected.
     */
    public function store(GenerateCertificatesRequest $request): RedirectResponse
    {
        $batch = $this->batchService->generateForUsers($request->validated('user_ids'), $request->user());

        return to_route('certificates.show', $batch);
    }

    /**
     * Render a single batch's progress/results page. Polled repeatedly by
     * the frontend while the batch is still running.
     */
    public function show(CertificateBatch $batch): Response
    {
        $this->authorize('view', $batch);

        $batch = $this->batches->findWithCertificates($batch->id);

        return Inertia::render('certificates/show', [
            'batch' => [
                'id' => $batch->id,
                'name' => $batch->name,
                'status' => $batch->status,
                'total' => $batch->total,
                'completed' => $batch->completed,
                'failed' => $batch->failed,
                'progress' => $batch->progress,
                'current_user_name' => $batch->current_user_name,
                'certificates' => $batch->certificates->map(fn ($certificate) => [
                    'id' => $certificate->id,
                    'user_name' => $certificate->user->name,
                    'department' => $certificate->user->department,
                    'status' => $certificate->status,
                ]),
            ],
        ]);
    }

    /**
     * Stream a single completed certificate's PDF inline, so the "View"
     * button on the batch progress page opens it in a new tab.
     */
    public function showCertificatePdf(Certificate $certificate): StreamedResponse
    {
        $this->authorize('view', $certificate->batch);

        abort_unless($certificate->status === 'completed' && $certificate->pdf_path, 404);

        return Storage::disk('local')->response(
            $certificate->pdf_path,
            "{$certificate->certificate_number}.pdf",
        );
    }

    /**
     * Force-download a single completed certificate's PDF, for the
     * "Download" button on the batch progress page.
     */
    public function downloadCertificatePdf(Certificate $certificate): StreamedResponse
    {
        $this->authorize('view', $certificate->batch);

        abort_unless($certificate->status === 'completed' && $certificate->pdf_path, 404);

        return Storage::disk('local')->download(
            $certificate->pdf_path,
            "{$certificate->certificate_number}.pdf",
        );
    }

    /**
     * Delete a single certificate (and its stored PDF, if any) from a batch,
     * keeping the batch's aggregate counters in sync. Only certificates that
     * have finished processing (completed/failed) may be removed this way,
     * since a "pending" one may still have a queued job in flight.
     */
    public function destroyCertificate(Certificate $certificate): RedirectResponse
    {
        $batch = $certificate->batch;

        $this->authorize('view', $batch);

        abort_if($certificate->status === 'pending', 422, 'Cannot delete a certificate that is still processing.');

        if ($certificate->pdf_path) {
            Storage::disk('local')->delete($certificate->pdf_path);
        }

        $batch->removeCertificate($certificate);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Certificate deleted.')]);

        return back();
    }
}
