<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'city' => fake()->city(),
            'role' => 'CLIENT',
            'main_skill' => fake()->randomElement(['Plumbing', 'Electrical', 'Carpentry', 'Painting', 'Cleaning']),
            'quality_score' => fake()->randomFloat(2, 1, 5),
            'quality_feedback' => fake()->optional()->sentence(),
            'username' => fake()->unique()->userName(),
            'banned' => false,
            'ban_reason' => null,
            'verification_status' => 'not_requested',
            'verification_note' => null,
            'cin_document_url' => null,
            'face_photo_url' => null,
            'verified_at' => null,
            'signature_token' => null,
            'hourly_rate' => fake()->randomFloat(2, 15, 100),
            'profile_photo' => null,
            'phone' => fake()->optional()->phoneNumber(),
            'bio' => fake()->optional()->paragraph(),
            'trust_flag' => false,
            'stripe_account_id' => null,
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

    /**
     * Indicate that the user is a worker.
     */
    public function worker(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'TRAVAILLEUR',
        ]);
    }

    /**
     * Indicate that the user is an admin.
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'ADMIN',
        ]);
    }

    /**
     * Indicate that the user is verified.
     */
    public function verified(): static
    {
        return $this->state(fn (array $attributes) => [
            'verification_status' => 'approved',
            'verified_at' => now(),
        ]);
    }
}
