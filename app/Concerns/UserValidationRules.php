<?php

namespace App\Concerns;

use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Shared validation rules for the employee CRUD form, mixed into both
 * StoreUserRequest and UpdateUserRequest so create/edit stay in sync.
 */
trait UserValidationRules
{
    use ProfileValidationRules;

    /**
     * Get the validation rules used to validate an employee record.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    protected function userRules(?int $userId = null): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules($userId),
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['required', 'string', 'max:100'],
            'status' => ['required', 'in:active,inactive'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ];
    }
}
