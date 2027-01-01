<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderReceived;
use App\Support\PriceQuote;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private OrderFulfillment $fulfillment) {}

    public function quote(Course|Bundle $product, int $quantity = 1, ?string $couponCode = null): PriceQuote
    {
        return new PriceQuote($product->price, $quantity, $this->findCoupon($product, $couponCode));
    }

    /**
     * Crea la orden con el precio calculado en el servidor.
     *
     * @param  array<string, mixed>  $data
     */
    public function createOrder(User $user, Course|Bundle $product, array $data, ?string $ipAddress = null): Order
    {
        $isCompany = ($data['purchase_for'] ?? 'self') === 'company';
        $isForOther = ($data['purchase_for'] ?? 'self') === 'other';

        if (! $isCompany) {
            $this->ensureStudentCanEnroll($product, $isForOther ? $data['student_email'] : $user->email);
        }

        return DB::transaction(function () use ($user, $product, $data, $isCompany, $isForOther, $ipAddress): Order {
            $quote = $this->quote($product, $isCompany ? (int) $data['quantity'] : 1, $data['coupon'] ?? null);

            $order = Order::query()->create([
                ...Arr::only($data, [
                    'buyer_name', 'buyer_document_type', 'buyer_document_number', 'buyer_phone',
                ]),
                ...($isForOther ? Arr::only($data, [
                    'student_name', 'student_email', 'student_document_type', 'student_document_number',
                ]) : []),
                'buyer_email' => $user->email,
                'company_name' => $isCompany ? $data['company_name'] : null,
                'token' => Str::random(40),
                'user_id' => $user->id,
                'course_id' => $product instanceof Course ? $product->id : null,
                'bundle_id' => $product instanceof Bundle ? $product->id : null,
                'coupon_id' => $quote->coupon?->id,
                'description' => $product->title,
                'unit_price' => $quote->unitPrice,
                'quantity' => $quote->quantity,
                'discount' => $quote->discount,
                'total' => $quote->total,
                'status' => OrderStatus::Pending,
                'payment_method' => $quote->total === 0 ? PaymentMethod::Free : $data['payment_method'],
                'terms_version' => config('academia.terms_version'),
                'terms_accepted_at' => now(),
                'ip_address' => $ipAddress,
            ]);

            if ($order->total === 0) {
                $this->fulfillment->markAsPaid($order);
            } else {
                $user->notify(new OrderReceived($order));
            }

            return $order->refresh();
        });
    }

    private function findCoupon(Course|Bundle $product, ?string $code): ?Coupon
    {
        $code = Str::upper(trim((string) $code));

        if ($code === '') {
            return null;
        }

        $coupon = Coupon::query()->where('code', $code)->lockForUpdate()->first();

        $error = match (true) {
            ! $coupon || ! $coupon->isCurrent() => 'El cupón no existe o no está vigente.',
            $coupon->course_id && ! ($product instanceof Course && $product->id === $coupon->course_id) => 'El cupón no aplica para esta compra.',
            $coupon->max_uses !== null && $coupon->timesUsed() >= $coupon->max_uses => 'El cupón ya alcanzó su límite de usos.',
            default => null,
        };

        if ($error) {
            throw ValidationException::withMessages(['coupon' => $error]);
        }

        return $coupon;
    }

    private function ensureStudentCanEnroll(Course|Bundle $product, string $email): void
    {
        $courses = $product instanceof Bundle ? $product->courses : collect([$product]);

        $alreadyEnrolled = User::query()
            ->where('email', Str::lower($email))
            ->whereHas('enrollments', fn ($query) => $query
                ->whereIn('course_id', $courses->pluck('id'))
                ->where('status', '!=', EnrollmentStatus::Cancelled))
            ->exists();

        if ($alreadyEnrolled) {
            throw ValidationException::withMessages([
                'purchase_for' => 'El estudiante ya tiene acceso a este curso o a uno de los cursos del paquete.',
            ]);
        }
    }
}
