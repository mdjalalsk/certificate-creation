<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Business logic for creating/updating/deleting employee records, kept out
 * of UserController: password hashing and avatar file storage (upload,
 * replace-and-delete-old, delete-on-account-removal).
 */
class UserService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
    ) {}

    /**
     * Create a new employee record. Hashes the plaintext password and, if
     * an avatar file was uploaded, stores it on the public disk first.
     */
    public function create(array $attributes, ?UploadedFile $avatar): User
    {
        $attributes['password'] = Hash::make($attributes['password']);

        if ($avatar) {
            $attributes['avatar_path'] = $avatar->store('avatars', 'public');
        }

        return $this->users->create($attributes);
    }

    /**
     * Update an existing employee record. Leaves the password untouched
     * when it was submitted blank (rather than hashing an empty string),
     * and replaces the stored avatar (deleting the old file) only when a
     * new one was uploaded.
     */
    public function update(User $user, array $attributes, ?UploadedFile $avatar): User
    {
        if (empty($attributes['password'])) {
            unset($attributes['password']);
        } else {
            $attributes['password'] = Hash::make($attributes['password']);
        }

        if ($avatar) {
            $this->deleteAvatar($user);
            $attributes['avatar_path'] = $avatar->store('avatars', 'public');
        }

        return $this->users->update($user, $attributes);
    }

    /**
     * Delete an employee record along with any avatar file they had
     * stored, so deleted users don't leave orphaned files on disk.
     */
    public function delete(User $user): void
    {
        $this->deleteAvatar($user);
        $this->users->delete($user);
    }

    /**
     * Remove the user's stored avatar file, if they have one.
     */
    private function deleteAvatar(User $user): void
    {
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
    }
}
