<?php

namespace Database\Factories;

use App\Enums\ConsentPurpose;
use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'document_type' => DocumentType::CitizenId,
            'document_number' => fake()->unique()->numerify('10########'),
            'phone' => fake()->numerify('3#########'),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function teacher(): static
    {
        return $this->state(['role' => UserRole::Teacher]);
    }

    /** Administrador con la doble verificación ya configurada. */
    public function admin(): static
    {
        return $this->state(['role' => UserRole::Admin])
            ->afterCreating(fn (User $user) => $user->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP'));
    }

    public function withConsent(): static
    {
        return $this->afterCreating(fn (User $user) => $user->consents()->create([
            'email' => $user->email,
            'purpose' => ConsentPurpose::Service,
            'policy_version' => config('academia.policy_version'),
            'channel' => 'registro',
            'granted_at' => now(),
        ]));
    }
}
