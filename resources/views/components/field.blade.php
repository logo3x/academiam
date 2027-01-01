@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => true, 'hint' => null])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}@unless ($required) <span class="font-normal text-slate-care">(opcional)</span>@endunless</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="input"
        @if (! in_array($type, ['password', 'file'])) value="{{ old($name, $value) }}" @endif
        @required($required)
        @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
        {{ $attributes->except('class') }}>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-care">{{ $hint }}</p>
    @endif
    <x-error :name="$name" />
</div>
