<x-page :$title :$intro width="max-w-2xl">
    <form method="post" action="{{ route('requests.store') }}" class="card grid gap-5 sm:grid-cols-2">
        @csrf
        <div class="hidden" aria-hidden="true">
            <label>No llenar <input name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        @if (count($types) > 1)
            <x-select name="type" label="Tipo de solicitud" class="sm:col-span-2" :options="collect($types)->mapWithKeys(fn ($type) => [$type->value => $type->getLabel()])" />
        @else
            <input type="hidden" name="type" value="{{ $types[0]->value }}">
        @endif
        <x-field name="name" label="Nombre" :value="auth()->user()?->name" autocomplete="name" />
        <x-field name="email" label="Correo" type="email" :value="auth()->user()?->email" autocomplete="email" />
        <x-field name="phone" label="Celular" type="tel" :value="auth()->user()?->phone" :required="false" autocomplete="tel" />
        <x-field name="company" label="Empresa" :required="false" autocomplete="organization" />
        @if ($services->isNotEmpty())
            <x-select name="service_id" label="Servicio" class="sm:col-span-2" :required="false" placeholder="Selecciona un servicio" :value="request('servicio')" :options="$services->pluck('name', 'id')" />
        @endif
        <x-field name="subject" label="Asunto" class="sm:col-span-2" />
        <div class="sm:col-span-2">
            <label for="message" class="text-sm font-medium">Mensaje</label>
            <textarea id="message" name="message" rows="6" class="input" maxlength="5000" required @error('message') aria-invalid="true" aria-describedby="message-error" @enderror>{{ old('message') }}</textarea>
            <x-error name="message" />
        </div>
        <div class="sm:col-span-2">
            <x-accept name="accept_policy">Autorizo el uso de mis datos para atender esta solicitud, según la <a class="link" href="{{ route('pages.show', 'privacidad') }}" target="_blank">política de tratamiento de datos</a>.</x-accept>
        </div>
        <button class="btn btn-primary sm:col-span-2">Enviar solicitud</button>
    </form>
</x-page>
