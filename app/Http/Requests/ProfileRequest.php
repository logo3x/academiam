<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Support\FieldRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'document_type' => ['required', Rule::enum(DocumentType::class)],
            'document_number' => ['required', 'string', 'max:30', FieldRules::DOCUMENT_NUMBER],
            'phone' => ['required', 'string', 'max:30', FieldRules::PHONE],
            'accept_marketing' => ['nullable', 'boolean'],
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
        ];
    }
}
