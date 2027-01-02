@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => true, 'hint' => null])
@php($limit = $attributes->get('maxlength', Str::contains($name, ['phone', 'document']) ? 30 : 255))
@php($describedBy = collect([$hint ? "{$name}-hint" : null, $errors->has($name) ? "{$name}-error" : null])->filter()->implode(' '))
<div {{ $attributes->only('class') }}>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}@unless ($required) <span class="font-normal text-slate-care">(opcional)</span>@endunless</label>
        @if ($type === 'password')
            <button type="button" class="text-sm text-link underline" data-password-toggle aria-controls="{{ $name }}" aria-pressed="false" aria-label="Mostrar {{ Str::lcfirst($label) }}">Mostrar</button>
        @endif
    </div>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="input"
        @if (! in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endif
        @unless ($type === 'file') maxlength="{{ $limit }}" @endunless
        @required($required)
        @error($name) aria-invalid="true" @enderror
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->except(['class', 'maxlength']) }}>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1 text-sm text-slate-care">{{ $hint }}</p>
    @endif
    <x-error :name="$name" />
</div>
