<?php

return [

    /*
     * Direcciones del proxy o CDN que está delante del servidor, separadas por comas.
     * Sin esto, detrás de un proxy todos los visitantes comparten la misma IP en los
     * límites de intentos y en la prueba de las autorizaciones.
     */
    'proxies' => env('TRUSTED_PROXIES'),

];
