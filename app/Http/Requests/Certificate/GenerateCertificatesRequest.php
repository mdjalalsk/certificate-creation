<?php

namespace App\Http\Requests\Certificate;

use App\Models\CertificateBatch;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the "Generate Certificates" submission: the list of employee
 * IDs selected on the certificate picker page.
 */
class GenerateCertificatesRequest extends FormRequest
{
    /**
     * Only admins may start a certificate generation batch.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', CertificateBatch::class);
    }

    /**
     * Requires at least one selected user, that every selected ID actually
     * corresponds to an existing user, and that no ID is submitted twice —
     * a duplicate would otherwise make CertificateBatchService attempt to
     * create two certificates with the same certificate_number and crash
     * on the database's unique constraint.
     */
    public function rules(): array
    {
        return [
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['distinct', 'integer', 'exists:users,id'],
        ];
    }
}
