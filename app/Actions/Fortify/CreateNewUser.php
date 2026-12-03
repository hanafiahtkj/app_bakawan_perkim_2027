<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['nullable', 'string', 'min:3', 'max:100', 'alpha_dash', Rule::unique(User::class)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
            'password' => $this->passwordRules(),
        ])->validate();

        $now = now();
        $user = User::create([
            'name' => $input['name'],
            'username' => $input['username'] ?? null,
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'password_changed_at' => $now,
            'password_expiry_at' => $now->copy()->addMonths(3),
        ]);

        $user->assignRole('General');

        session()->flash('success', __('notifications.register.pw_success_auto_login_enabled'));

        return $user;
    }
}
