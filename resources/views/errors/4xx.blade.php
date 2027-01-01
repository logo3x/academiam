@php
    $messages = [
        401 => ['Ingresa para ver esta página', 'Tu sesión pudo haber terminado.'],
        403 => ['No tienes acceso a esta página', 'El enlace pudo vencer o pertenecer a otra cuenta.'],
        404 => ['No encontramos esta página', 'El enlace puede estar incompleto o el contenido ya no está publicado.'],
        410 => ['Este documento ya no está vigente', 'Consulta en tus constancias si hay una versión nueva.'],
        419 => ['La página estuvo abierta demasiado tiempo', 'Vuelve atrás, recarga la página y envía el formulario otra vez.'],
        429 => ['Hiciste demasiados intentos', 'Espera un minuto y vuelve a probar.'],
    ];
    [$title, $detail] = $messages[$exception->getStatusCode()] ?? ['No pudimos abrir esta página', 'Revisa el enlace y vuelve a probar.'];
@endphp
@include('errors.message')
