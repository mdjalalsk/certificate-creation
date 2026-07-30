<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Eloquent-backed implementation of UserRepositoryInterface.
 */
class UserRepository implements UserRepositoryInterface
{
    /**
     * Search across name/email/department, optionally narrowed by status
     * and department, sorted by name ascending or descending.
     */
    public function search(
        ?string $term,
        int $perPage = 15,
        ?string $status = null,
        ?string $department = null,
        string $sort = 'asc',
    ): LengthAwarePaginator {
        return User::query()
            ->when($term, fn ($query) => $query->where(function ($query) use ($term) {
                $query->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('department', 'like', "%{$term}%");
            }))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($department, fn ($query) => $query->where('department', $department))
            ->orderBy('name', $sort === 'desc' ? 'desc' : 'asc')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Insert a new employee row.
     */
    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    /**
     * Persist changes to an existing employee row.
     */
    public function update(User $user, array $attributes): User
    {
        $user->update($attributes);

        return $user;
    }

    /**
     * Delete an employee row.
     */
    public function delete(User $user): void
    {
        $user->delete();
    }

    /**
     * Count every user in the system, regardless of role or status.
     */
    public function countAll(): int
    {
        return User::query()->count();
    }

    /**
     * Every distinct, non-null department currently in use, alphabetically
     * sorted, for populating filter dropdowns.
     */
    public function departments(): array
    {
        return User::query()
            ->whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department')
            ->all();
    }
}
