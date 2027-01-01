<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Enums\CourseStatus;
use App\Enums\QuestionType;
use App\Models\Bundle;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Cuentas y cursos de demostración. Todas las cuentas usan la clave "password".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Los datos de demostración no se cargan en producción.');
        }

        $this->call(SiteSeeder::class);

        (User::query()->where('email', 'admin@academia.test')->first() ?? User::factory()->create(['name' => 'Administrador Demo', 'email' => 'admin@academia.test']))
            ->forceFill(['role' => 'admin'])->save();
        $teacher = User::query()->where('email', 'docente@academia.test')->first()
            ?? User::factory()->teacher()->create(['name' => 'Docente Demo', 'email' => 'docente@academia.test']);
        User::query()->where('email', 'estudiante@academia.test')->first()
            ?? User::factory()->withConsent()->create(['name' => 'Ana Pérez', 'email' => 'estudiante@academia.test']);

        $courses = collect([
            ['Seguridad del Paciente y Gestión del Riesgo Clínico', 'seguridad-del-paciente', 40, 90000, 'Identifica riesgos en la atención y aplica barreras de seguridad.'],
            ['Bioseguridad Hospitalaria y Elementos de Protección', 'bioseguridad', 30, 80000, 'Aplica las precauciones estándar y usa bien los elementos de protección.'],
            ['PAMEC: Auditoría para el Mejoramiento de la Calidad', 'calidad-y-auditoria', 60, 110000, 'Formula y hace seguimiento al programa de auditoría de tu institución.'],
        ])->map(fn (array $data): Course => $this->course($teacher, ...$data));

        $bundle = Bundle::query()->firstOrCreate(['slug' => 'paquete-seguridad-y-bioseguridad'], [
            'title' => 'Paquete Seguridad y Bioseguridad',
            'summary' => 'Dos cursos esenciales para el personal asistencial.',
            'price' => 145000,
            'ends_at' => now()->addMonths(3),
        ]);
        $bundle->courses()->sync($courses->take(2)->pluck('id'));

        Coupon::query()->firstOrCreate(['code' => 'BIENVENIDA10'], ['type' => CouponType::Percent, 'value' => 10]);
    }

    private function course(User $teacher, string $title, string $category, int $hours, int $price, string $summary): Course
    {
        $course = Course::query()->firstOrCreate(['slug' => Str::slug($title)], [
            'category_id' => Category::query()->where('slug', $category)->value('id'),
            'teacher_id' => $teacher->id,
            'title' => $title,
            'summary' => $summary,
            'description' => '<p>Curso de demostración. El contenido real lo carga CARE MEDIX desde el panel.</p>',
            'objectives' => "Reconocer los conceptos básicos.\nAplicar los procedimientos en el servicio.\nRegistrar y reportar novedades.",
            'audience' => 'Personal asistencial y administrativo del sector salud.',
            'hours' => $hours,
            'price' => $price,
            'status' => CourseStatus::Published,
        ]);

        if (! $course->wasRecentlyCreated) {
            return $course;
        }

        foreach (['Bienvenida', 'Conceptos básicos', 'Eventos adversos', 'Identificación correcta del paciente'] as $index => $lesson) {
            $course->lessons()->create([
                'title' => $lesson,
                'position' => $index + 1,
                'body' => '<p>Contenido de demostración de la lección. Aquí va el texto, el video por enlace, el audio o la guía en PDF.</p>',
            ]);
        }

        $exam = $course->exam()->create(['title' => 'Evaluación final', 'time_limit_minutes' => 20, 'max_attempts' => 3, 'passing_score' => 70]);

        $exam->questions()->create([
            'type' => QuestionType::Single,
            'statement' => '¿Qué se debe verificar antes de administrar un medicamento?',
            'options' => [
                ['text' => 'Solo el número de la habitación', 'is_correct' => false],
                ['text' => 'La identidad del paciente con al menos dos datos', 'is_correct' => true],
                ['text' => 'Únicamente el color de la manilla', 'is_correct' => false],
            ],
            'explanation' => 'La habitación y la manilla no bastan para identificar a una persona.',
        ]);
        $exam->questions()->create([
            'type' => QuestionType::Multiple,
            'statement' => '¿Cuáles son momentos para la higiene de manos?',
            'options' => [
                ['text' => 'Antes de tocar al paciente', 'is_correct' => true],
                ['text' => 'Después del contacto con fluidos corporales', 'is_correct' => true],
                ['text' => 'Solo al terminar el turno', 'is_correct' => false],
            ],
        ]);
        $exam->questions()->create([
            'type' => QuestionType::TrueFalse,
            'statement' => 'Un evento adverso debe reportarse aunque no haya causado daño grave.',
            'options' => [['text' => 'Verdadero', 'is_correct' => true], ['text' => 'Falso', 'is_correct' => false]],
        ]);

        return $course;
    }
}
