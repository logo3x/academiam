@props(['name', 'required' => true, 'checked' => false])
<div>
    <label class="flex items-start gap-3 text-sm">
        <input type="checkbox" name="{{ $name }}" value="1" class="mt-1 size-4 shrink-0 accent-brand" @checked(old($name, $checked)) @required($required)>
        <span>{{ $slot }}</span>
    </label>
    <x-error :name="$name" />
</div>
