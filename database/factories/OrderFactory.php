<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'token' => Str::random(40),
            'user_id' => User::factory()->withConsent(),
            'course_id' => Course::factory()->withLessons(),
            'description' => 'Curso de prueba',
            'unit_price' => 90000,
            'quantity' => 1,
            'total' => 90000,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::Online,
            'buyer_name' => fake()->name(),
            'buyer_document_type' => DocumentType::CitizenId,
            'buyer_document_number' => '1000000001',
            'buyer_email' => fake()->safeEmail(),
            'buyer_phone' => '3000000000',
            'terms_version' => config('academia.terms_version'),
            'terms_accepted_at' => now(),
        ];
    }

    public function transfer(): static
    {
        return $this->state(['payment_method' => PaymentMethod::Transfer]);
    }

    public function company(int $seats = 3): static
    {
        return $this->state([
            'company_name' => 'IPS Ejemplo S.A.S.',
            'quantity' => $seats,
            'total' => 90000 * $seats,
        ]);
    }
}
