@props(['name', 'label', 'options', 'value' => null, 'placeholder' => null, 'required' => true])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="text-sm font-medium">{{ $label }}@unless ($required) <span class="font-normal text-slate-care">(opcional)</span>@endunless</label>
    <select id="{{ $name }}" name="{{ $name }}" class="input" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    <x-error :name="$name" />
</div>
