<?php

namespace App\Concerns;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Validate current password and persist new password strictly for the currently authenticated user.
     *
     * @param  array<string, mixed>  $input
     */
    protected function updateAuthenticatedPassword(array $input): void
    {
        $validated = Validator::make($input, [
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        /** @var User $user */
        $user = Auth::user();

        $user->update([
            'password' => $validated['password'],
        ]);
    }

    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', Password::default(), 'confirmed'];
    }

    /**
     * Get the validation rules used to validate the current password.
     *
     * @return array<int, Password|ValidationRule|array<mixed>|string>
     */
    protected function currentPasswordRules(): array
    {
        return ['required', 'string', 'current_password'];
    }
}
