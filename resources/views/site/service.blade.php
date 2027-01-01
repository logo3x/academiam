<x-page :title="$service->name" :intro="$service->summary" width="max-w-3xl">
    <div class="prose-care">{!! str($service->body ?? '')->sanitizeHtml() !!}</div>
    <a href="{{ route('quote', ['servicio' => $service->id]) }}" class="btn btn-primary mt-8">Solicitar cotización</a>
</x-page>
