<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        $username = Str::lower($this->faker->unique()->userName()).'-'.Str::lower(Str::random(4));

        return [
            'name' => $this->faker->name(),
            'username' => $username,
            'user_slug' => Str::slug($username).'-'.Str::lower(Str::random(4)),
            'email' => $this->faker->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => (static::$password ??= Hash::make('password')),
            'password_changed_at' => now(),
            'locale' => 'id',
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(
            fn (array $attributes) => [
                'email_verified_at' => null,
            ],
        );
    }
}
