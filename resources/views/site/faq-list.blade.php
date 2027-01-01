@foreach ($faqs as $faq)
    <details class="group border-b border-line">
        <summary class="flex items-center justify-between gap-4 py-4 font-medium hover:text-brand">{{ $faq->question }}<x-heroicon-m-chevron-down class="size-5 shrink-0 text-slate-care transition-transform group-open:rotate-180" aria-hidden="true" /></summary>
        <div class="max-w-[68ch] pb-5 whitespace-pre-line text-slate-care">{{ $faq->answer }}</div>
    </details>
@endforeach
