<?php

namespace App\Models;

use App\Enums\DocumentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\RequestType;
use App\Support\ColombianCalendar;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable([
    'token',
    'user_id',
    'course_id',
    'bundle_id',
    'coupon_id',
    'description',
    'unit_price',
    'quantity',
    'discount',
    'total',
    'status',
    'payment_method',
    'buyer_name',
    'buyer_document_type',
    'buyer_document_number',
    'buyer_email',
    'buyer_phone',
    'student_name',
    'student_email',
    'student_document_type',
    'student_document_number',
    'company_name',
    'receipt_path',
    'transfer_reference',
    'review_notes',
    'terms_version',
    'terms_accepted_at',
    'ip_address',
    'paid_at',
    'refunded_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'buyer_document_type' => DocumentType::class,
            'student_document_type' => DocumentType::class,
            'terms_accepted_at' => 'datetime',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<Bundle, $this> */
    public function bundle(): BelongsTo
    {
        return $this->belongsTo(Bundle::class);
    }

    /** @return BelongsTo<Coupon, $this> */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasMany<SeatPack, $this> */
    public function seatPacks(): HasMany
    {
        return $this->hasMany(SeatPack::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<CustomerRequest, $this> */
    public function customerRequests(): HasMany
    {
        return $this->hasMany(CustomerRequest::class);
    }

    /** @return Attribute<string, never> */
    protected function number(): Attribute
    {
        return Attribute::get(fn (): string => $this->displayNumber());
    }

    private function displayNumber(): string
    {
        return (string) (1000 + $this->id);
    }

    public function isCompanyPurchase(): bool
    {
        return $this->company_name !== null;
    }

    /** @return Collection<int, Course> */
    public function purchasedCourses(): Collection
    {
        return $this->bundle_id ? $this->bundle->courses : collect([$this->course]);
    }

    public function canBePaid(): bool
    {
        return in_array($this->status, [OrderStatus::Pending, OrderStatus::Rejected], true);
    }

    public function acceptsReceipt(): bool
    {
        return $this->payment_method === PaymentMethod::Transfer
            && ($this->canBePaid() || $this->status === OrderStatus::UnderReview);
    }

    /** Último día para ejercer el retracto: cinco días hábiles después de la compra. */
    public function withdrawalDeadline(): ?CarbonInterface
    {
        return $this->paid_at
            ? ColombianCalendar::addBusinessDays($this->paid_at, config('academia.withdrawal_business_days'))
            : null;
    }

    public function canRequestWithdrawal(): bool
    {
        return $this->status === OrderStatus::Paid
            && $this->total > 0
            && now()->lte($this->withdrawalDeadline()->endOfDay())
            && ! $this->customerRequests()->where('type', RequestType::Withdrawal)->exists();
    }
}
