@props(['steps', 'current'])
<ol {{ $attributes->class('grid gap-3 sm:auto-cols-fr sm:grid-flow-col') }}>
    @foreach ($steps as $step)
        @php($isDone = $loop->index < $current)
        <li @if ($loop->index === $current) aria-current="step" @endif @class(['flex items-center gap-2 border-l-4 pl-3 text-sm sm:border-t-4 sm:border-l-0 sm:pt-2 sm:pl-0', 'border-approved text-approved' => $isDone, 'border-brand font-semibold' => $loop->index === $current, 'border-line text-slate-care' => $loop->index > $current])>
            @if ($isDone)
                <x-heroicon-m-check class="enter-pop size-5 shrink-0" style="--i: {{ $loop->index }}" aria-hidden="true" />
            @endif
            <span>{{ $step }}@if ($isDone)<span class="sr-only"> (listo)</span>@endif</span>
        </li>
    @endforeach
</ol>
