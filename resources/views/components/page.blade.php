@props(['title', 'intro' => null, 'width' => 'max-w-6xl', 'index' => true])
<x-layout :$title :$index>
    <div {{ $attributes->class(['mx-auto px-4 py-10 sm:py-12', $width]) }}>
        <h1 class="text-3xl font-bold">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-3 max-w-2xl text-slate-care">{{ $intro }}</p>
        @endif
        <div class="mt-8">{{ $slot }}</div>
    </div>
</x-layout>
