<?php

namespace App\Http\Requests\User;

use App\Concerns\UserValidationRules;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the "Add User" form submitted from the Users index dialog.
 */
class StoreUserRequest extends FormRequest
{
    use UserValidationRules;

    /**
     * Only admins may create employee records.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * Shares the common employee field rules with UpdateUserRequest, adding
     * a required password since new accounts must be created with one.
     */
    public function rules(): array
    {
        return [
            ...$this->userRules(),
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}
