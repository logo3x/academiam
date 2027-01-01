@foreach ($faqs as $faq)
    <details class="border-b border-line py-4">
        <summary class="cursor-pointer font-medium">{{ $faq->question }}</summary>
        <div class="mt-3 whitespace-pre-line">{{ $faq->answer }}</div>
    </details>
@endforeach
