<?php

namespace App\Http\Requests\User;

use App\Concerns\UserValidationRules;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the "Edit User" form submitted from the Users index dialog.
 */
class UpdateUserRequest extends FormRequest
{
    use UserValidationRules;

    /**
     * Only admins may edit employee records.
     */
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->route('user');

        return $this->user()->can('update', $user);
    }

    /**
     * Shares the common employee field rules with StoreUserRequest, but
     * makes the password optional (leaving it blank keeps the current one)
     * and excludes the user being edited from the email-uniqueness check.
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->route('user');

        return [
            ...$this->userRules($user->id),
            'password' => ['nullable', 'string', 'min:8'],
        ];
    }

    /**
     * Normalize a blank password field to null before validation, so the
     * "leave blank to keep current password" UX doesn't fail the min:8
     * rule (Laravel's `nullable` only skips other rules for an actual null
     * value, not an empty string).
     */
    protected function prepareForValidation(): void
    {
        if ($this->input('password') === '') {
            $this->merge(['password' => null]);
        }
    }
}
