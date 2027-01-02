<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Bundle;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CustomerRequest;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Notifications\CourseActivated;
use App\Notifications\OrderPaid;
use App\Services\OrderFulfillment;
use App\Services\WompiGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    private const BUYER = [
        'purchase_for' => 'self', 'buyer_name' => 'Ana Pérez', 'buyer_document_type' => 'CC', 'buyer_document_number' => '1098',
        'buyer_phone' => '3001112233', 'payment_method' => 'transfer', 'accept_terms' => '1',
    ];

    private User $user;

    private Course $course;

    /** Lo que Wompi responde al consultar cada transacción. @var array<string, array<string, mixed>> */
    private array $gatewayTransactions = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.wompi' => [
            ...config('services.wompi'),
            'public_key' => 'pub_test_x', 'private_key' => 'prv_test_x', 'integrity_secret' => 'integridad', 'events_secret' => 'eventos',
        ]]);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $transaction = $this->gatewayTransactions[basename($request->url())] ?? null;

            return $transaction ? Http::response(['data' => $transaction]) : null;
        });
        Notification::fake();

        $this->user = User::factory()->withConsent()->create();
        $this->course = Course::factory()->withLessons()->create(['price' => 90000]);
    }

    /** @return array<string, mixed> */
    private function event(Payment $payment, string $status = 'APPROVED', ?int $cents = null, string $id = 'tx-1'): array
    {
        $cents ??= $payment->amount * 100;
        $transaction = ['id' => $id, 'status' => $status, 'amount_in_cents' => $cents, 'reference' => $payment->reference, 'currency' => 'COP', 'payment_method_type' => 'PSE'];
        $this->gatewayTransactions[$id] = $transaction;

        return [
            'event' => 'transaction.updated',
            'data' => ['transaction' => $transaction],
            'timestamp' => 1800000000,
            'signature' => [
                'properties' => ['transaction.id', 'transaction.status', 'transaction.amount_in_cents'],
                'checksum' => hash('sha256', $id.$status.$cents.'1800000000eventos'),
            ],
        ];
    }

    private function onlinePayment(): Payment
    {
        $order = Order::factory()->for($this->user)->for($this->course)->create();
        app(WompiGateway::class)->checkoutUrl($order);

        return $order->payments()->sole();
    }

    public function test_checkout_requires_an_account(): void
    {
        $this->get("/comprar/curso/{$this->course->slug}")->assertRedirect(route('login'));
    }

    public function test_online_checkout_redirects_to_wompi_with_a_signed_amount(): void
    {
        $this->actingAs($this->user)->get("/comprar/curso/{$this->course->slug}")->assertOk()->assertSee('$ 90.000');

        $response = $this->post("/comprar/curso/{$this->course->slug}", [...self::BUYER, 'payment_method' => 'online', 'total' => 1])->assertRedirect();

        $payment = Payment::query()->sole();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->assertSame('9000000', $query['amount-in-cents']);
        $this->assertSame(hash('sha256', $payment->reference.'9000000COPintegridad'), $query['signature:integrity']);
        $this->assertDatabaseEmpty('enrollments');
    }

    public function test_an_approved_webhook_activates_access_only_once(): void
    {
        $payment = $this->onlinePayment();

        $this->postJson('/webhooks/wompi', $this->event($payment))->assertOk();
        $this->postJson('/webhooks/wompi', $this->event($payment))->assertOk();

        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);
        $this->assertSame(1, Enrollment::query()->count());
        $this->assertSame(3671, $payment->fresh()->fee);
        $this->assertNull($payment->fresh()->issue);
        Notification::assertSentToTimes($this->user, OrderPaid::class, 1);
        Notification::assertSentToTimes($this->user, CourseActivated::class, 1);
    }

    public function test_a_forged_webhook_is_rejected(): void
    {
        $payment = $this->onlinePayment();
        $event = $this->event($payment);
        $event['signature']['checksum'] = str_repeat('a', 64);
        $this->postJson('/webhooks/wompi', $event)->assertForbidden();

        $unsignedStatus = $this->event($payment);
        $unsignedStatus['signature'] = ['properties' => [], 'checksum' => hash('sha256', '1800000000eventos')];
        $this->postJson('/webhooks/wompi', $unsignedStatus)->assertForbidden();
        $this->postJson('/webhooks/wompi', [])->assertForbidden();

        $this->assertDatabaseEmpty('enrollments');
    }

    public function test_a_signed_event_cannot_be_moved_to_another_order(): void
    {
        $paid = $this->onlinePayment();
        $unpaid = Order::factory()->for(User::factory()->withConsent())->for($this->course)->create();
        app(WompiGateway::class)->checkoutUrl($unpaid);

        $event = $this->event($paid);
        $event['data']['transaction']['reference'] = $unpaid->payments()->sole()->reference;
        $this->postJson('/webhooks/wompi', $event)->assertOk();

        $this->assertSame(OrderStatus::Pending, $unpaid->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $paid->order->fresh()->status);
    }

    public function test_the_webhook_asks_for_a_retry_when_the_gateway_does_not_answer(): void
    {
        $event = $this->event($this->onlinePayment());
        $this->gatewayTransactions = [];
        Http::fake(['*/transactions/tx-1' => Http::failedConnection()]);

        $this->postJson('/webhooks/wompi', $event)->assertServiceUnavailable();
        $this->assertDatabaseEmpty('enrollments');
    }

    public function test_a_late_receipt_does_not_reopen_an_approved_order(): void
    {
        Storage::fake('local');
        $order = Order::factory()->for($this->user)->for($this->course)->create(['payment_method' => PaymentMethod::Transfer]);
        $stale = Order::query()->find($order->id);
        $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

        $this->assertThrows(
            fn () => app(OrderFulfillment::class)->submitReceipt($stale, UploadedFile::fake()->image('soporte.png'), 'ABC'),
            ValidationException::class,
        );
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_different_amount_does_not_activate_access(): void
    {
        $payment = $this->onlinePayment();
        $this->postJson('/webhooks/wompi', $this->event($payment, cents: 100))->assertOk();

        $this->assertDatabaseEmpty('enrollments');
        $this->assertNotNull($payment->fresh()->issue);
    }

    public function test_a_declined_payment_can_be_retried(): void
    {
        $payment = $this->onlinePayment();
        $this->postJson('/webhooks/wompi', $this->event($payment, 'DECLINED'))->assertOk();
        $this->assertSame(PaymentStatus::Declined, $payment->fresh()->status);

        $this->actingAs($this->user)->post(route('orders.pay', $payment->order))->assertRedirect();
        $this->assertSame(2, Payment::query()->count());

        $second = Payment::query()->latest('id')->first();
        $this->postJson('/webhooks/wompi', $this->event($second, id: 'tx-2'))->assertOk();
        $this->assertSame(OrderStatus::Paid, $payment->order->fresh()->status);

        $this->postJson('/webhooks/wompi', $this->event($second, 'VOIDED', id: 'tx-2'))->assertOk();
        $this->assertSame(PaymentStatus::Voided, $second->fresh()->status);
        $this->assertNotNull($second->fresh()->issue);
    }

    public function test_the_return_page_trusts_only_the_gateway(): void
    {
        $payment = $this->onlinePayment();
        Http::fake(['*/transactions/tx-9' => Http::response(['data' => $this->event($payment, 'PENDING', id: 'tx-9')['data']['transaction']])]);

        $this->actingAs($this->user)->get('/pago/resultado?id=tx-9&status=APPROVED')->assertRedirect(route('orders.show', $payment->order));
        $this->assertDatabaseEmpty('enrollments');
        $this->get(route('orders.show', $payment->order))->assertOk();
    }

    public function test_lost_notifications_are_recovered(): void
    {
        $payment = $this->onlinePayment();
        $this->travel(10)->minutes();
        Http::fake(['*/transactions?reference=*' => Http::response(['data' => [$this->event($payment)['data']['transaction']]])]);

        $this->artisan('academia:reconcile-payments')->assertSuccessful();

        $this->assertSame(1, Enrollment::query()->count());
    }

    public function test_transfer_flow(): void
    {
        Storage::fake('local');
        $admin = User::factory()->admin()->create();

        $this->actingAs($this->user)->post("/comprar/curso/{$this->course->slug}", self::BUYER);
        $order = Order::query()->sole();
        $this->post(route('orders.receipt', $order), ['receipt' => UploadedFile::fake()->create('virus.exe', 10), 'transfer_reference' => 'B-1'])->assertSessionHasErrors('receipt');
        $this->post(route('orders.receipt', $order), ['receipt' => UploadedFile::fake()->image('soporte.png'), 'transfer_reference' => 'B-1'])->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::UnderReview, $order->fresh()->status);
        Storage::disk('local')->assertExists($order->fresh()->receipt_path);
        $this->assertDatabaseEmpty('enrollments');

        $this->get(route('staff.receipt', $order))->assertNotFound();
        $this->actingAs($admin)->get(route('staff.receipt', $order))->assertOk();

        try {
            app(OrderFulfillment::class)->approveTransfer($order, $admin, 50000, 'B-1');
            $this->fail('Debió rechazar un valor distinto.');
        } catch (ValidationException) {
            $this->assertDatabaseEmpty('enrollments');
        }

        app(OrderFulfillment::class)->approveTransfer($order, $admin, 90000, 'B-1');
        $this->assertSame(1, Enrollment::query()->where('user_id', $this->user->id)->count());
    }

    public function test_an_order_is_private(): void
    {
        $order = Order::factory()->create();

        $this->actingAs($this->user)->get(route('orders.show', $order))->assertNotFound();
        $this->post(route('orders.withdraw', $order))->assertNotFound();
    }

    public function test_buying_for_another_person_rejects_the_buyers_own_email(): void
    {
        $this->actingAs($this->user)->post("/comprar/curso/{$this->course->slug}", [
            ...self::BUYER, 'purchase_for' => 'other', 'student_name' => 'Yo Mismo', 'student_email' => Str::upper($this->user->email),
            'student_document_type' => 'CC', 'student_document_number' => '55',
        ])->assertSessionHasErrors('student_email');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_buying_for_another_person_creates_and_invites_the_student(): void
    {
        $this->actingAs($this->user)->get("/comprar/curso/{$this->course->slug}?purchase_for=other")->assertOk()->assertSee('Datos del estudiante');
        $this->post("/comprar/curso/{$this->course->slug}", [
            ...self::BUYER, 'purchase_for' => 'other', 'student_name' => 'Juan Ruiz', 'student_email' => 'Juan@Example.com',
            'student_document_type' => 'CC', 'student_document_number' => '55',
        ])->assertSessionHasNoErrors();

        app(OrderFulfillment::class)->markAsPaid(Order::query()->sole());

        $student = User::query()->where('email', 'juan@example.com')->sole();
        $this->assertTrue($student->enrollments()->where('course_id', $this->course->id)->exists());
        $this->assertFalse($this->user->enrollments()->exists());
        Notification::assertSentTo($student, AccountInvitation::class);
    }

    public function test_a_student_cannot_buy_the_same_course_twice(): void
    {
        Enrollment::factory()->for($this->user)->for($this->course)->create();

        $this->actingAs($this->user)->post("/comprar/curso/{$this->course->slug}", self::BUYER)->assertSessionHasErrors('purchase_for');
        $this->assertDatabaseEmpty('orders');
    }

    public function test_coupons_respect_validity_course_and_limit(): void
    {
        Coupon::factory()->create(['code' => 'DIEZ', 'value' => 10, 'max_uses' => 1]);
        Coupon::factory()->create(['code' => 'VENCIDO', 'ends_at' => now()->subDay()]);
        Coupon::factory()->for(Course::factory())->create(['code' => 'OTRO']);

        $this->actingAs($this->user)->get("/comprar/curso/{$this->course->slug}?coupon=diez")->assertSee('$ 81.000');

        foreach (['VENCIDO', 'OTRO', 'NOEXISTE'] as $code) {
            $this->post("/comprar/curso/{$this->course->slug}", [...self::BUYER, 'coupon' => $code])->assertSessionHasErrors('coupon');
        }

        $this->post("/comprar/curso/{$this->course->slug}", [...self::BUYER, 'coupon' => 'diez'])->assertSessionHasNoErrors();
        $this->assertSame(81000, Order::query()->sole()->total);

        $other = User::factory()->withConsent()->create();
        $this->actingAs($other)->post("/comprar/curso/{$this->course->slug}", [...self::BUYER, 'coupon' => 'DIEZ'])->assertSessionHasErrors('coupon');
    }

    public function test_a_full_discount_activates_without_payment(): void
    {
        Coupon::factory()->create(['code' => 'BECA', 'value' => 100]);

        $this->actingAs($this->user)->post("/comprar/curso/{$this->course->slug}", [...self::BUYER, 'coupon' => 'BECA'])->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Paid, Order::query()->sole()->status);
        $this->assertSame(1, Enrollment::query()->count());
    }

    public function test_a_bundle_enrolls_in_every_course_and_respects_validity(): void
    {
        $bundle = Bundle::factory()->hasAttached(Course::factory()->count(2)->withLessons())->create();
        $expired = Bundle::factory()->hasAttached(Course::factory())->create(['ends_at' => now()->subMinute()]);

        $this->actingAs($this->user)->get("/comprar/paquete/{$expired->slug}")->assertNotFound();
        $this->post("/comprar/paquete/{$bundle->slug}", self::BUYER)->assertSessionHasNoErrors();
        app(OrderFulfillment::class)->markAsPaid(Order::query()->sole());

        $this->assertSame(2, $this->user->enrollments()->count());
    }

    public function test_withdrawal_within_five_business_days_and_refund(): void
    {
        $this->travelTo('2027-02-01 10:00');
        $order = Order::factory()->for($this->user)->for($this->course)->create();
        app(OrderFulfillment::class)->markAsPaid($order);

        $this->travelTo('2027-02-08 20:00');
        $this->actingAs($this->user)->get(route('orders.show', $order))->assertSee('derecho de retracto');
        $this->post(route('orders.withdraw', $order))->assertSessionHasNoErrors();
        $this->assertSame('2027-02-23', CustomerRequest::query()->sole()->due_on->format('Y-m-d'));
        $this->post(route('orders.withdraw', $order))->assertSessionHasErrors('withdrawal');

        app(OrderFulfillment::class)->registerRefund($order, 'Devuelto');
        $this->assertSame(EnrollmentStatus::Cancelled, Enrollment::query()->sole()->status);
        $this->get("/aula/{$this->course->slug}")->assertNotFound();
    }

    public function test_withdrawal_expires(): void
    {
        $this->travelTo('2027-02-01 10:00');
        $order = Order::factory()->for($this->user)->for($this->course)->create();
        app(OrderFulfillment::class)->markAsPaid($order);

        $this->travelTo('2027-02-09 00:01');
        $this->actingAs($this->user)->post(route('orders.withdraw', $order))->assertSessionHasErrors('withdrawal');
    }

    public function test_unpaid_orders_expire(): void
    {
        $order = Order::factory()->create();
        $this->travel(6)->days();
        $this->artisan('academia:expire-orders')->assertSuccessful();

        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);
    }
}
