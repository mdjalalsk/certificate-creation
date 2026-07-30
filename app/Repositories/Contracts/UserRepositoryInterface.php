<?php

namespace App\Repositories\Contracts;

use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Persistence boundary for employee (User) records, so controllers/services
 * depend on this abstraction rather than the Eloquent model directly.
 */
interface UserRepositoryInterface
{
    /**
     * Paginate users matching an optional free-text search (name/email/
     * department), status, and department filter, sorted by name.
     *
     * @return LengthAwarePaginator<int, User>
     */
    public function search(
        ?string $term,
        int $perPage = 15,
        ?string $status = null,
        ?string $department = null,
        string $sort = 'asc',
    ): LengthAwarePaginator;

    /**
     * Create a new employee record from already-validated attributes.
     */
    public function create(array $attributes): User;

    /**
     * Update an existing employee record's attributes.
     */
    public function update(User $user, array $attributes): User;

    /**
     * Permanently remove an employee record.
     */
    public function delete(User $user): void;

    /**
     * Total number of users, used for the "Total Users" dashboard stat.
     */
    public function countAll(): int;

    /**
     * Distinct, sorted list of department names in use, for populating
     * department filter dropdowns.
     *
     * @return array<int, string>
     */
    public function departments(): array;
}
