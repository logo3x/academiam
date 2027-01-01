@props(['name' => 'document_type', 'value' => null, 'label' => 'Tipo de documento'])
<x-select :$name :$label :value="$value instanceof BackedEnum ? $value->value : ($value ?? 'CC')"
    :options="collect(App\Enums\DocumentType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->getLabel()])" {{ $attributes }} />
