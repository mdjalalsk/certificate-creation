<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One certificate owed to a single user within a batch. Created as
 * "pending" when the batch is generated, then updated to "completed" (with
 * a rendered pdf_path) or "failed" by GenerateCertificateJob.
 *
 * @property int $id
 * @property int $batch_id
 * @property int $user_id
 * @property string $certificate_number
 * @property string|null $pdf_path
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['batch_id', 'user_id', 'certificate_number', 'pdf_path', 'status'])]
class Certificate extends Model
{
    use HasFactory;

    /**
     * The certificate batch this certificate was generated as part of.
     *
     * @return BelongsTo<CertificateBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(CertificateBatch::class, 'batch_id');
    }

    /**
     * The employee this certificate was issued to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
