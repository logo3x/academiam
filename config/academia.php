<?php

return [

    /*
     * Cambia estas versiones cuando se modifique el texto legal: el sistema
     * pedirá de nuevo la aceptación a cada usuario.
     */
    'policy_version' => '2027-01',
    'terms_version' => '2027-01',

    'informal_hours_limit' => 160,

    'withdrawal_business_days' => 5,
    'refund_calendar_days' => 15,

    /*
     * Plazo de respuesta, en días hábiles, por tipo de solicitud.
     */
    'response_business_days' => [
        'petition' => 15,
        'complaint' => 15,
        'claim' => 15,
        'personal_data' => 10,
    ],

    /*

     * Rechaza claves que aparecen en filtraciones públicas. Consulta api.pwnedpasswords.com

     * enviando solo los primeros cinco caracteres del hash; si no responde, la clave se acepta.

     */

    'reject_leaked_passwords' => (bool) env('REJECT_LEAKED_PASSWORDS', env('APP_ENV') === 'production'),

    'certificate_prefix' => env('CERTIFICATE_PREFIX', 'CMX'),

    'max_seats_per_order' => 500,

    /*
     * Días que una orden sin pagar conserva su precio y su cupón.
     */
    'pending_order_days' => 5,

    /*
     * Tarifa publicada por Wompi, para estimar el valor neto en la conciliación.
     */
    'gateway_fee' => [
        'percent' => (float) env('WOMPI_FEE_PERCENT', 2.65),
        'fixed' => (int) env('WOMPI_FEE_FIXED', 700),
        'vat' => (float) env('WOMPI_FEE_VAT', 19),
    ],

    /*
     * Valores iniciales de los ajustes que el administrador edita en el panel.
     */
    'settings' => [
        'company_name' => 'CARE MEDIX ORG S.A.S.',
        'company_tax_id' => '902098045-4',
        'hero_title' => 'Cursos virtuales para el talento humano en salud',
        'hero_text' => 'Estudia a tu ritmo, presenta la evaluación y descarga tu constancia con código QR.',
        'contact_email' => null,
        'contact_phone' => null,
        'contact_address' => null,
        'contact_hours' => null,
        'bank_details' => null,
        'signer_name' => null,
        'signer_title' => null,
    ],

];
