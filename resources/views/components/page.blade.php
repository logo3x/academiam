@props(['title', 'intro' => null, 'width' => 'max-w-6xl', 'index' => true])
<x-layout :$title :$index>
    <div {{ $attributes->class(['mx-auto px-4 py-10 sm:py-12', $width]) }}>
        <h1 class="enter text-3xl font-bold">{{ $title }}</h1>
        @if ($intro)
            <p class="enter mt-3 max-w-2xl text-slate-care" style="--i: 1">{{ $intro }}</p>
        @endif
        <div class="enter mt-8" style="--i: 2">{{ $slot }}</div>
    </div>
</x-layout>
