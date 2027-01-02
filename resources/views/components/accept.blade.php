@props(['name', 'required' => true, 'checked' => false])
<div>
    <label class="flex min-h-11 items-start gap-3 py-2.5 text-sm">
        <input type="checkbox" name="{{ $name }}" value="1" class="mt-1 size-4 shrink-0 accent-brand" @checked(old($name, $checked)) @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
        <span>{{ $slot }}</span>
    </label>
    <x-error :name="$name" />
</div>
