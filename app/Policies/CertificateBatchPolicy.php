<?php

namespace App\Policies;

use App\Models\CertificateBatch;
use App\Models\User;

/**
 * Authorizes access to certificate batch generation and progress viewing.
 * Every ability is admin-only, mirroring UserPolicy.
 */
class CertificateBatchPolicy
{
    /**
     * Whether $user may see the list of past/running certificate batches.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether $user may view a single batch's progress/results page.
     */
    public function view(User $user, CertificateBatch $certificateBatch): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether $user may select employees and start a new certificate
     * generation run.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }
}
