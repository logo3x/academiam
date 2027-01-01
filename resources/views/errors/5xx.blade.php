@php
    [$title, $detail] = $exception->getStatusCode() === 503
        ? ['Estamos actualizando la academia', 'Vuelve a probar en unos minutos. Tu avance está guardado.']
        : ['Algo falló de nuestro lado', 'Vuelve a probar en unos minutos. Si pagaste, no repitas el pago: lo confirmaremos por correo.'];
@endphp
@include('errors.message')
