<?php

namespace App\Actions;

use App\Models\Certificate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Single-purpose action: renders one certificate's PDF from the
 * certificates.pdf Blade view and writes it to local storage. Used by
 * GenerateCertificateJob for each certificate in a batch.
 */
class GenerateCertificatePdfAction
{
    /**
     * Render the certificate PDF and store it under
     * storage/app/certificates/{batch_id}/{certificate_number}.pdf,
     * returning that relative path.
     */
    public function handle(Certificate $certificate): string
    {
        $user = $certificate->user;

        $pdf = Pdf::loadView('certificates.pdf', [
            'certificateNumber' => $certificate->certificate_number,
            'userName' => $user->name,
            'department' => $user->department ?? 'General',
            'issuedAt' => now()->format('F j, Y'),
        ]);

        $path = "certificates/{$certificate->batch_id}/{$certificate->certificate_number}.pdf";

        Storage::disk('local')->put($path, $pdf->output());

        return $path;
    }
}
