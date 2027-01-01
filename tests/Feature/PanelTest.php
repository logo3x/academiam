<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Enums\OrderStatus;
use App\Enums\QuestionType;
use App\Enums\UserRole;
use App\Filament\Pages\SiteSettings;
use App\Filament\Resources\Bundles\BundleResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Certificates\CertificateResource;
use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\Consents\ConsentResource;
use App\Filament\Resources\Coupons\CouponResource;
use App\Filament\Resources\Coupons\Pages\ManageCoupons;
use App\Filament\Resources\Courses\CourseResource;
use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\RelationManagers\LessonsRelationManager;
use App\Filament\Resources\Courses\RelationManagers\QuestionsRelationManager;
use App\Filament\Resources\CustomerRequests\CustomerRequestResource;
use App\Filament\Resources\CustomerRequests\Pages\ViewCustomerRequest;
use App\Filament\Resources\Enrollments\EnrollmentResource;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Filament\Resources\Faqs\FaqResource;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\PaymentResource;
use App\Filament\Resources\SeatPacks\Pages\ListSeatPacks;
use App\Filament\Resources\SeatPacks\SeatPackResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Course;
use App\Models\CustomerRequest;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Question;
use App\Models\SeatPack;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Notifications\RequestAnswered;
use App\Services\CertificateService;
use App\Services\CustomerRequestService;
use App\Services\OrderFulfillment;
use App\Services\SeatImporter;
use App\Support\Spreadsheet;
use Database\Seeders\DemoSeeder;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_RESOURCES = [
        BundleResource::class, CategoryResource::class, CertificateResource::class, ConsentResource::class, CouponResource::class,
        CustomerRequestResource::class, FaqResource::class, OrderResource::class, PageResource::class, PaymentResource::class,
        SeatPackResource::class, ServiceResource::class, UserResource::class,
    ];

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Filament::setCurrentPanel('admin');

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    /** @param list<list<string>> $rows */
    private function workbook(array $rows): string
    {
        $path = tempnam(sys_get_temp_dir(), 'test').'.xlsx';
        ob_start();
        Spreadsheet::download('x.xlsx', SeatImporter::HEADINGS, $rows)->sendContent();
        file_put_contents($path, ob_get_clean());

        return $path;
    }

    private function paidSeatPack(int $seats): SeatPack
    {
        $order = Order::factory()->company($seats)->create();
        app(OrderFulfillment::class)->markAsPaid($order);

        return $order->seatPacks()->sole();
    }

    public function test_every_admin_page_loads_with_data(): void
    {
        $this->seed(DemoSeeder::class);
        $enrollment = Enrollment::factory()->create();
        app(CertificateService::class)->issue($enrollment);
        $pack = $this->paidSeatPack(2);
        $request = app(CustomerRequestService::class)->registerWithdrawal($pack->order, null);
        Payment::query()->create(['order_id' => $pack->order_id, 'reference' => 'R1', 'provider' => 'wompi', 'status' => 'approved', 'amount' => 1, 'received_amount' => 1, 'approved_at' => now()]);

        $this->get('/admin')->assertOk();
        $this->get(SiteSettings::getUrl())->assertOk();
        $this->get(CourseResource::getUrl())->assertOk();
        $this->get(CourseResource::getUrl('create'))->assertOk();
        $this->get(CourseResource::getUrl('edit', ['record' => Course::query()->first()]))->assertOk();
        $this->get(EnrollmentResource::getUrl())->assertOk();
        $this->get(OrderResource::getUrl('view', ['record' => $pack->order]))->assertOk();
        $this->get(CustomerRequestResource::getUrl('view', ['record' => $request]))->assertOk();
        $this->get(UserResource::getUrl('create'))->assertOk();
        $this->get(UserResource::getUrl('edit', ['record' => $this->admin]))->assertOk();

        foreach (self::ADMIN_RESOURCES as $resource) {
            $this->get($resource::getUrl())->assertOk();
        }
    }

    public function test_access_by_role(): void
    {
        $teacher = User::factory()->teacher()->create();
        $own = Course::factory()->for($teacher, 'teacher')->create();
        $foreign = Course::factory()->create();

        $this->actingAs($teacher);
        $this->get('/admin')->assertOk();
        $this->get(CourseResource::getUrl('edit', ['record' => $own]))->assertOk();
        $this->get(CourseResource::getUrl('edit', ['record' => $foreign]))->assertNotFound();
        $this->get(EnrollmentResource::getUrl())->assertOk();
        $this->get(SiteSettings::getUrl())->assertForbidden();

        foreach (self::ADMIN_RESOURCES as $resource) {
            $this->get($resource::getUrl())->assertForbidden();
        }

        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_an_admin_must_set_up_the_second_factor(): void
    {
        $this->admin->saveAppAuthenticationSecret(null);

        $this->get('/admin')->assertRedirectContains('multi-factor');
        $this->get(OrderResource::getUrl())->assertRedirectContains('multi-factor');
    }

    public function test_a_teacher_creates_a_course_without_setting_the_price(): void
    {
        $teacher = User::factory()->teacher()->create();
        $this->actingAs($teacher);

        Livewire::test(CreateCourse::class)
            ->assertFormFieldHidden('price')
            ->fillForm(['title' => 'Curso nuevo', 'slug' => 'curso-nuevo', 'category_id' => Category::factory()->create()->id, 'hours' => 20, 'summary' => 'Resumen'])
            ->call('create')
            ->assertHasNoFormErrors();

        $course = Course::query()->sole();
        $this->assertSame($teacher->id, $course->teacher_id);
        $this->assertSame(CourseStatus::Draft, $course->refresh()->status);
        $this->assertNull($course->price);

        Livewire::test(EditCourse::class, ['record' => $course->id])->callAction('publish')->assertNotified('No se pudo completar');
        $this->assertFalse($course->fresh()->isPublished());
    }

    public function test_building_and_publishing_a_course(): void
    {
        $course = Course::factory()->draft()->create();

        Livewire::test(LessonsRelationManager::class, ['ownerRecord' => $course, 'pageClass' => EditCourse::class])
            ->callAction(TestAction::make(CreateAction::class)->table(), ['title' => 'Lección uno', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertHasNoFormErrors();

        Livewire::test(EditCourse::class, ['record' => $course->id])
            ->callAction('exam', ['title' => 'Examen', 'passing_score' => 80, 'max_attempts' => 2])
            ->assertHasNoFormErrors();
        Livewire::test(EditCourse::class, ['record' => $course->id])->callAction('publish')->assertNotified('No se pudo completar');

        $questions = Livewire::test(QuestionsRelationManager::class, ['ownerRecord' => $course->fresh(), 'pageClass' => EditCourse::class]);
        $questions->callAction(TestAction::make(CreateAction::class)->table(), [
            'type' => QuestionType::Single->value, 'statement' => '¿Cuál?',
            'options' => [['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => true]],
        ])->assertHasFormErrors(['options']);
        $this->assertDatabaseEmpty('questions');
        $questions->setActionData(['options' => [['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => false]]])
            ->callMountedAction()->assertHasNoFormErrors();

        $this->assertSame($course->exam->id, Question::query()->sole()->exam_id);

        Livewire::test(EditCourse::class, ['record' => $course->id])->callAction('publish')->assertNotified('Curso publicado');
        $this->assertTrue($course->fresh()->isPublished());
    }

    public function test_a_coupon_is_saved_in_uppercase_and_percent_is_limited(): void
    {
        Livewire::test(ManageCoupons::class)
            ->callAction(CreateAction::class, ['code' => 'salud', 'type' => 'percent', 'value' => 150, 'is_active' => true])
            ->assertHasFormErrors(['value']);
        Livewire::test(ManageCoupons::class)
            ->callAction(CreateAction::class, ['code' => 'salud', 'type' => 'percent', 'value' => 15, 'is_active' => true])
            ->assertHasNoFormErrors();

        $this->assertSame('SALUD', Coupon::query()->sole()->code);
    }

    public function test_approving_a_transfer_and_rejecting_a_reused_bank_reference(): void
    {
        $order = Order::factory()->transfer()->create(['status' => OrderStatus::UnderReview]);
        $page = Livewire::test(ViewOrder::class, ['record' => $order->id]);

        $page->callAction('approve', ['received_amount' => 10, 'bank_reference' => 'BANCO-1'])->assertNotified('No se pudo completar');
        $this->assertSame(OrderStatus::UnderReview, $order->fresh()->status);

        Livewire::test(ViewOrder::class, ['record' => $order->id])->callAction('approve', ['received_amount' => 90000, 'bank_reference' => 'BANCO-1'])->assertNotified('Transferencia aprobada');
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        $second = Order::factory()->transfer()->create(['status' => OrderStatus::UnderReview]);
        Livewire::test(ViewOrder::class, ['record' => $second->id])
            ->callAction('approve', ['received_amount' => 90000, 'bank_reference' => 'BANCO-1'])
            ->assertHasFormErrors(['bank_reference']);
    }

    public function test_importing_company_participants(): void
    {
        $pack = $this->paidSeatPack(2);
        $importer = app(SeatImporter::class);

        try {
            $importer->import($pack, $this->workbook([['Ana', 'ana@example.com', 'CC', '1', ''], ['', 'mal', 'XX', '', '']]));
            $this->fail('Debió rechazar las filas con errores.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Fila 3', implode(' ', $exception->validator->errors()->all()));
        }
        $this->assertDatabaseEmpty('enrollments');

        $result = $importer->import($pack, $this->workbook([['Ana', 'ana@example.com', 'CC', '1', ''], ['Luis', 'luis@example.com', 'CC', '2', '300']]));
        $this->assertSame(['enrolled' => 2, 'skipped' => 0], $result);
        $this->assertSame(0, $pack->availableSeats());
        Notification::assertSentTo(User::query()->where('email', 'ana@example.com')->sole(), AccountInvitation::class);

        $this->assertSame(['enrolled' => 0, 'skipped' => 1], $importer->import($pack, $this->workbook([['Ana', 'ana@example.com', 'CC', '1', '']])));

        $this->expectException(ValidationException::class);
        $importer->import($pack, $this->workbook([['Otra', 'otra@example.com', 'CC', '3', '']]));
    }

    public function test_the_company_progress_link_filters_its_participants(): void
    {
        $pack = $this->paidSeatPack(1);
        app(SeatImporter::class)->import($pack, $this->workbook([['Participante Empresa', 'p@example.com', 'CC', '1', '']]));
        $other = Enrollment::factory()->create();

        $this->get(EnrollmentResource::getUrl('index', ['filters' => ['seat_pack_id' => ['value' => $pack->id]]]))
            ->assertSee('p@example.com')
            ->assertDontSee($other->user->email);
    }

    public function test_lists_are_exported_to_excel_without_running_formulas(): void
    {
        Order::factory()->create(['buyer_name' => '=1+1']);
        Enrollment::factory()->create();

        foreach ([ListOrders::class, ListEnrollments::class, ListCertificates::class, ListPayments::class] as $page) {
            Livewire::test($page)->callAction(TestAction::make('export')->table())->assertFileDownloaded();
        }
        Livewire::test(ListSeatPacks::class)->callAction(TestAction::make('template')->table())->assertFileDownloaded('plantilla-participantes.xlsx');

        $path = $this->workbook([['=1+1', 'a', 'b', 'c', 'd']]);
        $this->assertStringNotContainsString('<f>', file_get_contents("zip://{$path}#xl/worksheets/sheet1.xml"));
    }

    public function test_answering_requests_and_withdrawals(): void
    {
        $order = Order::factory()->create();
        app(OrderFulfillment::class)->markAsPaid($order);
        $request = app(CustomerRequestService::class)->registerWithdrawal($order, null);

        Livewire::test(ViewCustomerRequest::class, ['record' => $request->id])->callAction('answer', ['response' => 'Listo'])->assertNotified('No se pudo completar');

        app(OrderFulfillment::class)->registerRefund($order);
        Livewire::test(ViewCustomerRequest::class, ['record' => $request->id])->callAction('answer', ['response' => 'Devolución hecha'])->assertNotified('Respuesta enviada');

        $this->assertSame($this->admin->id, CustomerRequest::query()->sole()->answered_by);
        Notification::assertSentOnDemand(RequestAnswered::class);
    }

    public function test_reconciling_a_payment(): void
    {
        $order = Order::factory()->create();
        $payment = Payment::query()->create(['order_id' => $order->id, 'reference' => 'R1', 'provider' => 'wompi', 'status' => 'approved', 'amount' => 90000, 'received_amount' => 90000, 'fee' => 3671, 'approved_at' => now()]);

        Livewire::test(ListPayments::class)->callAction(TestAction::make('reconcile')->table($payment), ['fee' => 3700, 'notes' => null])->assertHasNoFormErrors();

        $this->assertNotNull($payment->fresh()->reconciled_at);
        $this->assertSame(86300, $payment->fresh()->netAmount());
    }

    public function test_managing_users(): void
    {
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Docente', 'email' => 'Doc@Example.com', 'role' => 'teacher', 'is_active' => true])
            ->call('create')->assertHasNoFormErrors();

        $teacher = User::query()->where('email', 'doc@example.com')->sole();
        $this->assertSame(UserRole::Teacher, $teacher->role);
        Notification::assertSentTo($teacher, AccountInvitation::class);

        Livewire::test(EditUser::class, ['record' => $this->admin->id])->fillForm(['role' => 'student', 'name' => 'Yo'])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($this->admin->fresh()->isAdmin());
    }

    public function test_settings_are_shown_on_the_site(): void
    {
        Livewire::test(SiteSettings::class)->fillForm(['hero_title' => 'Título nuevo', 'contact_phone' => '607 000'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('Título nuevo', Setting::read('hero_title'));
        $this->get('/')->assertSee('Título nuevo')->assertSee('607 000');
    }

    public function test_deadline_alerts(): void
    {
        $order = Order::factory()->create();
        app(OrderFulfillment::class)->markAsPaid($order);
        app(CustomerRequestService::class)->registerWithdrawal($order, null);

        $this->artisan('academia:deadline-alerts')->expectsOutputToContain('por vencer: 0');
        $this->travel(11)->days();
        $this->artisan('academia:deadline-alerts')->expectsOutputToContain('por vencer: 1');
    }
}
