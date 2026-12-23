<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        try {
            return User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);
        } catch (UniqueConstraintViolationException $exception) {
            // Validation passed, but another request may have registered this email
            // before our insert ran. Only treat it as a duplicate email when that
            // email really exists; any other unique violation is re-thrown unchanged.
            if (! User::query()->where('email', $input['email'])->exists()) {
                throw $exception;
            }

            throw ValidationException::withMessages([
                'email' => __('The email has already been taken.'),
            ]);
        }
    }
}
