<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Service;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Textos provisionales. CARE MEDIX debe reemplazarlos y su asesor debe revisar los legales.
 * No sobrescribe lo que ya se haya editado en el panel.
 */
class SiteSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Seguridad del paciente', 'Bioseguridad', 'Urgencias', 'Calidad y auditoría', 'Seguridad y salud en el trabajo'] as $position => $name) {
            Category::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'position' => $position + 1]);
        }

        foreach ($this->services() as $position => $name) {
            Service::query()->firstOrCreate(['slug' => Str::slug($name)], [
                'name' => "{$name} (ejemplo)",
                'summary' => 'Texto de ejemplo. Reemplázalo en el panel con la descripción real de este servicio.',
                'body' => '<p>Texto de ejemplo. Describe el alcance, a quién está dirigido y qué recibe el cliente.</p>',
                'position' => $position + 1,
            ]);
        }

        foreach ($this->faqs() as $position => [$question, $answer]) {
            Faq::query()->firstOrCreate(['question' => $question], ['answer' => $answer, 'position' => $position + 1]);
        }

        foreach ($this->pages() as $slug => [$title, $summary, $body]) {
            Page::query()->firstOrCreate(['slug' => $slug], ['title' => $title, 'summary' => $summary, 'body' => $body]);
        }
    }

    /** @return list<string> */
    private function services(): array
    {
        return [
            'Capacitación del talento humano en salud',
            'Habilitación de servicios de salud',
            'Auditoría para el mejoramiento de la calidad',
            'Seguridad del paciente',
            'Bioseguridad y control de infecciones',
            'Seguridad y salud en el trabajo',
            'Gestión de residuos hospitalarios',
            'Planes de emergencia y brigadas',
            'Documentación de procesos asistenciales',
            'Asesoría administrativa en salud',
        ];
    }

    /** @return list<array{string, string}> */
    private function faqs(): array
    {
        return [
            ['¿Cómo compro un curso?', 'Elige el curso, crea tu cuenta y paga en línea o por transferencia. El acceso se activa cuando se confirma el pago.'],
            ['¿Cuánto tarda en activarse el acceso?', 'Con pago en línea, cuando la pasarela confirma la transacción. Con transferencia, cuando verificamos el abono.'],
            ['¿Puedo comprar un curso para otra persona?', 'Sí. Al comprar elige "Para otra persona" y escribe sus datos. Recibirá un correo para crear su clave.'],
            ['¿Qué documento recibo?', 'Una constancia de asistencia en PDF, con folio y código QR. Es educación informal y no conduce a título.'],
            ['¿Cómo verifico una constancia?', 'Escanea su código QR o escribe el folio en la página Verificar constancia.'],
            ['¿Puedo estudiar desde el celular?', 'Sí. Funciona desde el navegador, sin instalar nada.'],
            ['¿Qué pasa si no apruebo la evaluación?', 'Puedes presentarla de nuevo mientras tengas intentos. La ficha de cada curso indica cuántos son.'],
            ['¿Puedo retractarme de la compra?', 'Sí, dentro de los cinco días hábiles siguientes. Hazlo desde Mis compras, en la orden correspondiente.'],
        ];
    }

    /** @return array<string, array{string, string, string}> */
    private function pages(): array
    {
        $review = '<p><strong>Texto provisional. Debe revisarlo el asesor jurídico antes de publicar el sitio.</strong></p>';

        return [
            'empresa' => ['Quiénes somos', 'CARE MEDIX ORG S.A.S.', '<p>Texto de ejemplo. Reemplázalo en el panel con la historia, la misión y el equipo de la empresa.</p>'],
            'terminos' => ['Términos y condiciones', 'Condiciones de compra y uso de la academia.', $review.<<<'HTML'
                <h2>1. Cursos</h2><p>Los cursos son virtuales y corresponden a educación informal (Decreto 1075 de 2015, artículo 2.6.6.8). Dan lugar a una constancia de asistencia y no conducen a título.</p>
                <h2>2. Precio y pago</h2><p>El precio se muestra en pesos colombianos antes de pagar. Se puede pagar en línea o por transferencia. El acceso se activa cuando se confirma el pago.</p>
                <h2>3. Acceso</h2><p>La cuenta es personal. El estudiante necesita conexión a internet y un navegador actualizado.</p>
                <h2>4. Constancia</h2><p>Se expide al ver todas las lecciones y aprobar la evaluación, cuando el curso la incluye.</p>
                <h2>5. Retracto y devoluciones</h2><p>Aplican las reglas de la página Derecho de retracto.</p>
                <h2>6. Peticiones, quejas y reclamos</h2><p>Se reciben en la página PQR, que entrega un número de radicado.</p>
                HTML],
            'privacidad' => ['Tratamiento de datos personales', 'Política conforme a la Ley 1581 de 2012.', $review.<<<'HTML'
                <h2>Responsable</h2><p>CARE MEDIX ORG S.A.S., NIT 902098045-4.</p>
                <h2>Datos que tratamos</h2><p>Nombre, documento, correo, celular, compras, avance académico y constancias. No guardamos datos de tarjetas ni historias clínicas.</p>
                <h2>Finalidades</h2><ul><li>Prestar el servicio académico, procesar compras y emitir constancias.</li><li>Enviar información sobre nuevos cursos y promociones, solo con autorización separada.</li></ul>
                <h2>Tus derechos</h2><p>Puedes conocer, actualizar, corregir y suprimir tus datos, pedir prueba de la autorización y retirarla. Radica la solicitud en la página PQR y datos personales.</p>
                <h2>Verificación pública</h2><p>Quien tenga el folio o el código QR de una constancia puede ver el primer nombre y la inicial del apellido, el curso, la intensidad, la fecha y el estado del documento.</p>
                HTML],
            'retracto' => ['Derecho de retracto', 'Cómo devolver una compra hecha por internet.', $review.<<<'HTML'
                <p>Puedes retractarte dentro de los cinco días hábiles siguientes a la compra (Ley 1480 de 2011, artículo 47, modificado por la Ley 2439 de 2024).</p>
                <ol><li>Entra a Mis compras y abre la orden.</li><li>Selecciona "Ejercer el derecho de retracto".</li><li>Guarda el número de radicado.</li></ol>
                <p>La devolución del dinero se hace en un plazo máximo de 15 días calendario. El acceso al curso se cancela.</p>
                HTML],
        ];
    }
}
