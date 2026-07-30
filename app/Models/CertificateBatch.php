<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * One "Generate Certificates" run for a set of selected users. Tracks
 * aggregate progress (total/completed/failed/progress) that the frontend
 * polls while GenerateCertificateJob works through the batch's certificates
 * one at a time.
 *
 * @property int $id
 * @property string $name
 * @property string $status
 * @property int $total
 * @property int $completed
 * @property int $failed
 * @property int $progress
 * @property string|null $current_user_name
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'status', 'total', 'completed', 'failed', 'progress', 'current_user_name', 'created_by'])]
class CertificateBatch extends Model
{
    use HasFactory;

    /**
     * The per-user certificate rows that make up this batch.
     *
     * @return HasMany<Certificate, $this>
     */
    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class, 'batch_id');
    }

    /**
     * The admin who triggered this batch's generation.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Whether the batch still has jobs left to process (used by the
     * frontend to decide whether to keep polling for progress updates).
     */
    public function isRunning(): bool
    {
        return in_array($this->status, ['pending', 'processing'], true);
    }

    /**
     * Record which employee's certificate is currently being generated, so
     * the progress page can display "Current User: ...". Called by the job
     * right before it starts its simulated processing delay.
     */
    public function markProcessingUser(string $userName): void
    {
        $this->forceFill([
            'status' => 'processing',
            'current_user_name' => $userName,
        ])->save();
    }

    /**
     * Atomically record the outcome of one job and recompute the batch's progress.
     */
    public function recordResult(bool $succeeded): void
    {
        DB::transaction(function () use ($succeeded) {
            /** @var self $batch */
            $batch = self::query()->lockForUpdate()->findOrFail($this->id);

            $batch->completed += $succeeded ? 1 : 0;
            $batch->failed += $succeeded ? 0 : 1;

            $processed = $batch->completed + $batch->failed;
            $batch->progress = $batch->total > 0 ? (int) round(($processed / $batch->total) * 100) : 100;

            if ($processed >= $batch->total) {
                $batch->status = $batch->failed > 0 ? 'completed_with_errors' : 'completed';
                $batch->current_user_name = null;
            }

            $batch->save();
        });
    }

    /**
     * Remove a single finished certificate from this batch and atomically
     * recompute the batch's total/progress to match, so deleting a row
     * (e.g. to regenerate it later) never leaves the aggregate counters out
     * of sync. Only ever called for a "completed" or "failed" certificate —
     * a still-"pending" one may have a queued job in flight for it.
     */
    public function removeCertificate(Certificate $certificate): void
    {
        DB::transaction(function () use ($certificate) {
            /** @var self $batch */
            $batch = self::query()->lockForUpdate()->findOrFail($this->id);

            $wasCompleted = $certificate->status === 'completed';
            $wasFailed = $certificate->status === 'failed';

            $certificate->delete();

            $batch->total = max(0, $batch->total - 1);
            $batch->completed = max(0, $batch->completed - ($wasCompleted ? 1 : 0));
            $batch->failed = max(0, $batch->failed - ($wasFailed ? 1 : 0));

            $processed = $batch->completed + $batch->failed;
            $batch->progress = $batch->total > 0 ? (int) round(($processed / $batch->total) * 100) : 100;
            $batch->status = $batch->failed > 0 ? 'completed_with_errors' : 'completed';

            $batch->save();
        });
    }
}
