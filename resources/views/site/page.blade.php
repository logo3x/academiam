<x-page :title="$page->title" :intro="$page->summary" width="max-w-3xl">
    <div class="prose-care">{!! str($page->body ?? '')->sanitizeHtml() !!}</div>
</x-page>
