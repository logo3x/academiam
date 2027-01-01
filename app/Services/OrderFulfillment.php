<?php

namespace App\Services;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use App\Notifications\OrderPaid;
use App\Notifications\OrderRefunded;
use App\Notifications\OrderRejected;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderFulfillment
{
    public function __construct(private EnrollmentService $enrollments, private StudentAccounts $accounts) {}

    /** Aprueba la orden una sola vez, aunque la pasarela repita la confirmación. */
    public function markAsPaid(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($order->status, [OrderStatus::Paid, OrderStatus::Refunded], true)) {
                return;
            }

            $order->update(['status' => OrderStatus::Paid, 'paid_at' => now(), 'review_notes' => null]);

            $order->isCompanyPurchase() ? $this->createSeatPacks($order) : $this->enrollStudent($order);

            $order->user->notify(new OrderPaid($order));
        });
    }

    /** Se bloquea la orden para que un soporte tardío no reabra una que ya se aprobó. */
    public function submitReceipt(Order $order, UploadedFile $receipt, string $reference): void
    {
        $previousReceipt = DB::transaction(function () use ($order, $receipt, $reference): ?string {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->acceptsReceipt()) {
                throw ValidationException::withMessages(['order' => 'Esta orden no está esperando un soporte.']);
            }

            $previousReceipt = $order->receipt_path;
            $order->update([
                'receipt_path' => $receipt->store('receipts', 'local'),
                'transfer_reference' => $reference,
                'status' => OrderStatus::UnderReview,
                'review_notes' => null,
            ]);

            return $previousReceipt;
        });

        if ($previousReceipt) {
            Storage::disk('local')->delete($previousReceipt);
        }
    }

    /** El administrador confirma que el abono llegó al banco. */
    public function approveTransfer(Order $order, User $admin, int $receivedAmount, string $bankReference): void
    {
        DB::transaction(function () use ($order, $admin, $receivedAmount, $bankReference): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            $isReviewable = $order->payment_method === PaymentMethod::Transfer
                && in_array($order->status, [OrderStatus::UnderReview, OrderStatus::Pending, OrderStatus::Rejected, OrderStatus::Expired], true);

            if (! $isReviewable) {
                throw ValidationException::withMessages(['order' => 'La orden ya no está pendiente de verificación.']);
            }

            if ($receivedAmount !== $order->total) {
                throw ValidationException::withMessages(['received_amount' => 'El valor recibido no coincide con el total de la orden.']);
            }

            $order->payments()->create([
                'reference' => 'TR-'.$order->number.'-'.Str::upper(Str::random(8)),
                'provider' => 'transfer',
                'transaction_id' => $bankReference,
                'method' => 'TRANSFERENCIA',
                'status' => PaymentStatus::Approved,
                'amount' => $order->total,
                'received_amount' => $receivedAmount,
                'fee' => 0,
                'approved_at' => now(),
                'reconciled_at' => now(),
                'reconciled_by' => $admin->id,
            ]);

            $this->markAsPaid($order);
        });
    }

    public function rejectTransfer(Order $order, string $reason): void
    {
        DB::transaction(function () use ($order, $reason): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::UnderReview) {
                throw ValidationException::withMessages(['order' => 'La orden ya no está pendiente de verificación.']);
            }

            $order->update(['status' => OrderStatus::Rejected, 'review_notes' => $reason]);
            $order->user->notify(new OrderRejected($order));
        });
    }

    /** Registra una devolución ya realizada y retira el acceso que dio la orden. */
    public function registerRefund(Order $order, ?string $notes = null): void
    {
        DB::transaction(function () use ($order, $notes): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->status !== OrderStatus::Paid) {
                throw ValidationException::withMessages(['order' => 'Solo se puede reembolsar una orden aprobada.']);
            }

            $order->update(['status' => OrderStatus::Refunded, 'refunded_at' => now(), 'review_notes' => $notes]);
            $order->enrollments()->update(['status' => EnrollmentStatus::Cancelled]);
            $order->user->notify(new OrderRefunded($order));
        });
    }

    private function createSeatPacks(Order $order): void
    {
        foreach ($order->purchasedCourses() as $course) {
            $order->seatPacks()->create([
                'course_id' => $course->id,
                'company_name' => $order->company_name,
                'seats' => $order->quantity,
            ]);
        }
    }

    private function enrollStudent(Order $order): void
    {
        $student = $order->student_email
            ? $this->accounts->findOrCreate([
                'name' => $order->student_name,
                'email' => $order->student_email,
                'document_type' => $order->student_document_type,
                'document_number' => $order->student_document_number,
            ])
            : $order->user;

        $courses = $order->purchasedCourses();
        $enrolled = $courses->filter(fn ($course): bool => $this->enrollments->enroll($student, $course, $order) !== null);

        if ($enrolled->count() < $courses->count()) {
            $order->update(['review_notes' => 'Revisar: el estudiante ya tenía acceso a uno o más cursos de esta orden. Puede proceder una devolución.']);
        }

        if ($enrolled->isNotEmpty()) {
            $this->enrollments->notifyActivation($student, $enrolled);
        }
    }
}
