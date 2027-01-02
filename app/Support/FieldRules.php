<?php

namespace App\Support;

/** Reglas de formato que comparten los formularios del sitio. */
class FieldRules
{
    /** Entre 7 y 20 caracteres: dígitos, espacios, paréntesis y guiones, con indicativo opcional. */
    public const PHONE = 'regex:/^\+?[0-9][0-9 ()\-]{6,19}$/';

    /** Letras, números y guiones: cubre cédulas, pasaportes y documentos extranjeros. */
    public const DOCUMENT_NUMBER = 'regex:/^[A-Za-z0-9\-]+$/';
}
