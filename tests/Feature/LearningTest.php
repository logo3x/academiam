<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\QuestionType;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Question;
use App\Models\User;
use App\Notifications\CertificateIssued;
use App\Services\CertificateService;
use App\Services\ExamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LearningTest extends TestCase
{
    use RefreshDatabase;

    private Enrollment $enrollment;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $this->enrollment = Enrollment::factory()->create();
        $this->course = $this->enrollment->course;
        $this->actingAs($this->enrollment->user);
    }

    private function completeLessons(): void
    {
        foreach ($this->course->lessons as $lesson) {
            $this->post(route('classroom.complete', [$this->course, $lesson]))->assertRedirect();
        }
    }

    private function answer(ExamAttempt $attempt, bool $correctly): void
    {
        foreach ($attempt->questions as $index => $question) {
            $options = collect($question['options'])->keys()->filter(fn (int $key): bool => $question['options'][$key]['is_correct'] === $correctly)->values();
            $this->post(route('exam.answer', [$this->course, $attempt->id, $index + 1]), [
                'options' => $question['type'] === 'multiple' ? $options->all() : [$options->first()],
                'go' => $index + 1 === count($attempt->questions) ? 'finish' : 'next',
            ])->assertRedirect();
        }
    }

    public function test_progress_is_saved_and_the_certificate_is_issued_without_an_exam(): void
    {
        [$first, $second] = $this->course->lessons->all();

        $this->get("/aula/{$this->course->slug}")->assertRedirect(route('classroom.lesson', [$this->course, $first]));
        $this->get(route('classroom.lesson', [$this->course, $first]))->assertOk()->assertSee('Avance: 0 %');
        $this->post(route('classroom.complete', [$this->course, $first]))->assertRedirect(route('classroom.lesson', [$this->course, $second]));
        $this->get("/aula/{$this->course->slug}")->assertRedirect(route('classroom.lesson', [$this->course, $second]));
        $this->get('/mis-cursos')->assertSee('Avance: 50 %');
        $this->assertDatabaseEmpty('certificates');

        $this->post(route('classroom.complete', [$this->course, $second]))->assertRedirect(route('certificates.index'));
        $this->post(route('classroom.complete', [$this->course, $second]));

        $this->assertSame(1, Certificate::query()->count());
        $this->assertSame(EnrollmentStatus::Completed, $this->enrollment->fresh()->status);
        Notification::assertSentToTimes($this->enrollment->user, CertificateIssued::class, 1);
    }

    public function test_the_classroom_and_its_files_are_private(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('lessons/pdf/guia.pdf', '%PDF-1.4');
        $lesson = $this->course->lessons->first();
        $lesson->update(['pdf_path' => 'lessons/pdf/guia.pdf']);
        $url = route('classroom.file', [$this->course, $lesson, 'pdf']);

        $this->get($url)->assertOk();

        $foreignLesson = Course::factory()->withLessons(1)->create()->lessons->first();
        $this->get(route('classroom.lesson', [$this->course, $foreignLesson]))->assertNotFound();

        $this->actingAs(User::factory()->withConsent()->create());
        $this->get($url)->assertNotFound();
        $this->get(route('classroom.lesson', [$this->course, $lesson]))->assertNotFound();
    }

    public function test_passing_the_exam_issues_the_certificate(): void
    {
        $exam = Exam::factory()->for($this->course)->withQuestions(2)->create();
        Question::factory()->for($exam)->create(['type' => QuestionType::Multiple, 'options' => [
            ['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => true], ['text' => 'C', 'is_correct' => false],
        ]]);

        $this->post(route('exam.start', $this->course))->assertSessionHasErrors('exam');
        $this->completeLessons();
        $this->assertDatabaseEmpty('certificates');

        $this->post(route('exam.start', $this->course))->assertRedirect();
        $attempt = ExamAttempt::query()->sole();
        $this->get(route('exam.question', [$this->course, $attempt->id, 1]))->assertOk()->assertDontSee('is_correct');
        $this->get(route('exam.result', [$this->course, $attempt->id]))->assertRedirect(route('exam.show', $this->course));
        $this->answer($attempt, true);

        $this->assertSame(100, $attempt->fresh()->score);
        $this->get(route('exam.result', [$this->course, $attempt->id]))->assertOk()->assertSee('100 %');
        $this->get(route('exam.show', $this->course))->assertOk();
        $this->assertSame(1, Certificate::query()->count());
    }

    public function test_the_student_can_jump_between_questions_without_losing_answers(): void
    {
        $exam = Exam::factory()->for($this->course)->has(Question::factory()->count(3))->create();
        $this->completeLessons();
        $this->post(route('exam.start', $this->course));
        $attempt = ExamAttempt::query()->sole();

        $this->post(route('exam.answer', [$this->course, $attempt->id, 1]), ['options' => [0], 'go' => '3'])
            ->assertRedirect(route('exam.question', [$this->course, $attempt->id, 3]));
        $this->assertSame([0], $attempt->fresh()->answers[0]);
        $this->get(route('exam.question', [$this->course, $attempt->id, 3]))->assertSee('Pregunta 1, respondida')->assertSee('Pregunta 2, sin responder');

        $this->post(route('exam.answer', [$this->course, $attempt->id, 3]), ['go' => '99'])
            ->assertRedirect(route('exam.question', [$this->course, $attempt->id, 3]));
        $this->post(route('exam.answer', [$this->course, $attempt->id, 3]), ['go' => 'otro'])->assertSessionHasErrors('go');
    }

    public function test_attempts_are_limited_and_a_partial_multiple_answer_is_wrong(): void
    {
        Exam::factory()->for($this->course)->withQuestions(2)->create(['max_attempts' => 1]);
        $this->completeLessons();

        $attempt = app(ExamService::class)->start($this->enrollment);
        $this->answer($attempt, false);
        $this->assertSame(0, $attempt->fresh()->score);
        $this->assertFalse($attempt->fresh()->passed);
        $this->get(route('exam.result', [$this->course, $attempt->id]))->assertOk()->assertDontSee('Retroalimentación');

        $this->post(route('exam.start', $this->course))->assertSessionHasErrors('exam');
        $this->enrollment->increment('extra_attempts');
        $this->post(route('exam.start', $this->course))->assertSessionHasNoErrors();

        $question = ['options' => [['is_correct' => true], ['is_correct' => true], ['is_correct' => false]]];
        $this->assertFalse(app(ExamService::class)->isCorrect($question, [0]));
        $this->assertTrue(app(ExamService::class)->isCorrect($question, [1, 0]));
    }

    public function test_random_questions_and_an_attempt_keeps_its_own_copy(): void
    {
        $exam = Exam::factory()->for($this->course)->withQuestions(6)->create(['questions_per_attempt' => 3]);
        $this->completeLessons();
        $attempt = app(ExamService::class)->start($this->enrollment);
        $this->assertCount(3, $attempt->questions);

        $exam->questions()->update(['options' => json_encode([['text' => 'Cambiada', 'is_correct' => false]])]);
        $this->answer($attempt, true);

        $this->assertSame(100, $attempt->fresh()->score);
    }

    public function test_time_runs_on_the_server(): void
    {
        Exam::factory()->for($this->course)->withQuestions(2)->create(['time_limit_minutes' => 10]);
        $this->completeLessons();
        $attempt = app(ExamService::class)->start($this->enrollment);

        $this->travel(11)->minutes();
        $this->post(route('exam.answer', [$this->course, $attempt->id, 1]), ['options' => [0], 'go' => 'next'])
            ->assertRedirect(route('exam.result', [$this->course, $attempt->id]));

        $this->assertSame([], $attempt->fresh()->answers);
        $this->assertSame(0, $attempt->fresh()->score);
    }

    public function test_abandoned_attempts_are_graded_by_the_scheduler(): void
    {
        Exam::factory()->for($this->course)->withQuestions(1)->create(['time_limit_minutes' => 10]);
        $this->completeLessons();
        $attempt = app(ExamService::class)->start($this->enrollment);
        $this->travel(1)->hours();

        $this->artisan('academia:close-exams')->assertSuccessful();

        $this->assertNotNull($attempt->fresh()->submitted_at);
    }

    public function test_certificate_download_and_public_verification(): void
    {
        $this->enrollment->user->update(['name' => 'Ana María Pérez Gómez']);
        $this->completeLessons();
        $certificate = Certificate::query()->sole();

        $response = $this->get(route('certificates.download', $certificate))->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertSame(1, preg_match_all('#/Type /Page\b#', $response->getContent()));

        $this->actingAs(User::factory()->withConsent()->create())->get(route('certificates.download', $certificate))->assertNotFound();

        $this->post('/salir');
        foreach ([$certificate->verificationUrl(), '/verificar?folio='.strtolower($certificate->folio)] as $url) {
            $this->get($url)->assertOk()->assertSee('Vigente')->assertSee('Ana P.')->assertDontSee('Gómez')->assertDontSee($certificate->holder_document);
        }
        $this->get('/verificar?folio=CMX-0000-1')->assertSee('No existe una constancia');
    }

    public function test_reissue_and_revoke(): void
    {
        $this->completeLessons();
        $original = Certificate::query()->sole();
        $this->enrollment->user->update(['name' => 'Nombre Corregido']);

        $replacement = app(CertificateService::class)->reissue($original, 'Nombre mal escrito');
        $this->assertSame('Nombre Corregido', $replacement->holder_name);
        $this->assertSame(CertificateStatus::Replaced, $original->fresh()->status);
        $this->get($original->verificationUrl())->assertSee('Reemplazada')->assertSee($replacement->folio);
        $this->get(route('certificates.download', $original))->assertStatus(410);

        app(CertificateService::class)->revoke($replacement, 'Error');
        $this->get($replacement->verificationUrl())->assertSee('Anulada');
    }
}
