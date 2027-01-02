<?php

namespace App\Http\Requests;

use App\Enums\RequestType;
use App\Support\FieldRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRequestForm extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', FieldRules::PHONE],
            'company' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in($this->allowedTypes())],
            'service_id' => ['nullable', Rule::exists('services', 'id')->where('is_active', true)],
            'subject' => ['required', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
            'accept_policy' => ['accepted'],
            'website' => ['prohibited'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nombre',
            'email' => 'correo',
            'phone' => 'celular',
            'document_type' => 'tipo de documento',
            'document_number' => 'número de documento',
            'password' => 'clave',
            'company' => 'empresa',
            'type' => 'tipo de solicitud',
            'service_id' => 'servicio',
            'subject' => 'asunto',
            'message' => 'mensaje',
            'accept_policy' => 'autorización de datos personales',
        ];
    }

    /**
     * El retracto no se radica por aquí: sale de la página de la orden.
     *
     * @return list<string>
     */
    private function allowedTypes(): array
    {
        return collect(RequestType::cases())
            ->reject(fn (RequestType $type): bool => $type === RequestType::Withdrawal)
            ->map->value
            ->values()
            ->all();
    }
}
