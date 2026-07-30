<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorizes access to the User CRUD screens/routes. Every ability is
 * admin-only, since regular employees have no self-service access to the
 * user management area.
 */
class UserPolicy
{
    /**
     * Whether $user may see the paginated users index/table.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether $user may view another employee's profile page.
     */
    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether $user may create a new employee record.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether $user may edit an existing employee record.
     */
    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    /**
     * Whether $user may delete $model. Admins cannot delete their own
     * account through this screen, to avoid locking themselves out.
     */
    public function delete(User $user, User $model): bool
    {
        return $user->isAdmin() && $user->isNot($model);
    }
}
