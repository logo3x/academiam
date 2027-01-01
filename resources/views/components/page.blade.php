@props(['title', 'intro' => null, 'width' => 'max-w-6xl'])
<x-layout :title="$title">
    <div {{ $attributes->class(['mx-auto px-4 py-10', $width]) }}>
        <h1 class="text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
        @if ($intro)
            <p class="mt-2 max-w-2xl text-slate-care">{{ $intro }}</p>
        @endif
        <div class="mt-6">{{ $slot }}</div>
    </div>
</x-layout>
