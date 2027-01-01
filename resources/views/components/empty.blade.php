@props(['href', 'action'])
<div {{ $attributes->class('enter rounded-lg bg-mist px-6 py-10 text-center') }}>
    <p>{{ $slot }}</p>
    <a href="{{ $href }}" class="btn btn-primary mt-5">{{ $action }}</a>
</div>
