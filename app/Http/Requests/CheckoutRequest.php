<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Enums\PaymentMethod;
use App\Support\FieldRules;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'purchase_for' => ['required', Rule::in(['self', 'other', 'company'])],
            'buyer_name' => ['required', 'string', 'max:255'],
            'buyer_document_type' => ['required', Rule::enum(DocumentType::class)],
            'buyer_document_number' => ['required', 'string', 'max:30', FieldRules::DOCUMENT_NUMBER],
            'buyer_phone' => ['required', 'string', 'max:30', FieldRules::PHONE],
            'student_name' => ['exclude_unless:purchase_for,other', 'required', 'string', 'max:255'],
            'student_email' => ['exclude_unless:purchase_for,other', 'required', 'email', 'max:255', $this->differentFromBuyer(...)],
            'student_document_type' => ['exclude_unless:purchase_for,other', 'required', Rule::enum(DocumentType::class)],
            'student_document_number' => ['exclude_unless:purchase_for,other', 'required', 'string', 'max:30', FieldRules::DOCUMENT_NUMBER],
            'company_name' => ['exclude_unless:purchase_for,company', 'required', 'string', 'max:255'],
            'quantity' => ['exclude_unless:purchase_for,company', 'required', 'integer', 'min:1', 'max:'.config('academia.max_seats_per_order')],
            'coupon' => ['nullable', 'string', 'max:40'],
            'payment_method' => ['required', Rule::in([PaymentMethod::Online->value, PaymentMethod::Transfer->value])],
            'accept_terms' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    /** Quien compra para sí mismo debe usar «Para mí»: así no recibe una invitación a su propia cuenta. */
    private function differentFromBuyer(string $attribute, mixed $value, Closure $fail): void
    {
        if (Str::lower((string) $value) === Str::lower($this->user()->email)) {
            $fail('Ese es tu correo. Si el curso es para ti, elige «Para mí».');
        }
    }

    public function attributes(): array
    {
        return [
            'purchase_for' => 'destinatario',
            'buyer_name' => 'nombre del comprador',
            'buyer_document_type' => 'tipo de documento',
            'buyer_document_number' => 'número de documento',
            'buyer_phone' => 'celular',
            'student_name' => 'nombre del estudiante',
            'student_email' => 'correo del estudiante',
            'student_document_type' => 'tipo de documento del estudiante',
            'student_document_number' => 'documento del estudiante',
            'company_name' => 'empresa',
            'quantity' => 'cantidad de cupos',
            'coupon' => 'cupón',
            'payment_method' => 'medio de pago',
            'accept_terms' => 'términos y condiciones',
        ];
    }
}
