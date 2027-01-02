<?php

namespace Tests\Feature;

use App\Enums\RequestType;
use App\Models\Bundle;
use App\Models\Consent;
use App\Models\Course;
use App\Models\CustomerRequest;
use App\Models\Service;
use App\Models\User;
use App\Notifications\RequestReceived;
use App\Notifications\StaffAlert;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_offer_dark_mode_without_inline_scripts(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('js/theme.js')
            ->assertSee('data-theme-toggle', false)
            ->assertDontSee('<script>', false);
    }

    public function test_public_pages_load_with_the_initial_content(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(10, Service::query()->count());

        $urls = [
            '/', '/servicios', '/servicios/'.Service::query()->first()->slug, '/preguntas-frecuentes', '/empresas',
            '/pagina/empresa', '/pagina/terminos', '/pagina/privacidad', '/pagina/retracto', '/contacto', '/cotizacion', '/pqr',
            '/cursos', '/cursos/'.Course::query()->first()->slug, '/paquetes/'.Bundle::query()->first()->slug,
            '/verificar', '/ingresar', '/registro', '/recuperar-clave',
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_responses_carry_the_security_policy(): void
    {
        $policy = $this->get('/')->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self';", $policy);
        $this->assertStringContainsString('form-action \'self\' https://checkout.wompi.co', $policy);
        $this->assertStringContainsString("'unsafe-eval'", $this->get('/admin/login')->headers->get('Content-Security-Policy'));

        $private = $this->actingAs(User::factory()->withConsent()->create())->get('/mi-cuenta')->assertOk();
        $this->assertStringContainsString('no-store', $private->headers->get('Cache-Control'));
    }

    public function test_errors_are_explained_in_spanish_without_the_database(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('No encontramos esta página');

        DB::enableQueryLog();
        $this->view('errors.5xx', ['exception' => new HttpException(503)])->assertSee('Tu avance está guardado');
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_the_visitor_address_comes_from_a_trusted_proxy_only(): void
    {
        $forwarded = ['HTTP_X_FORWARDED_FOR' => '203.0.113.9', 'REMOTE_ADDR' => '10.0.0.1'];
        $this->post('/solicitudes', $this->contactForm(), $forwarded);
        $this->assertSame('10.0.0.1', Consent::query()->latest('id')->value('ip_address'));

        config(['trustedproxy.proxies' => '10.0.0.1']);
        $this->post('/solicitudes', $this->contactForm(), $forwarded);
        $this->assertSame('203.0.113.9', Consent::query()->latest('id')->value('ip_address'));
    }

    /** @return array<string, mixed> */
    private function contactForm(): array
    {
        return ['type' => 'contact', 'name' => 'Ana', 'email' => 'ana@example.com', 'subject' => 'Hola', 'message' => 'Mensaje', 'accept_policy' => '1'];
    }

    public function test_catalog_filters_and_hides_drafts(): void
    {
        $visible = Course::factory()->create(['title' => 'Bioseguridad básica', 'hours' => 10]);
        $other = Course::factory()->create(['title' => 'Urgencias', 'hours' => 80]);
        $draft = Course::factory()->draft()->create(['title' => 'Bioseguridad oculta']);

        $this->get('/cursos?buscar=bioseguridad')->assertSee($visible->title)->assertDontSee($other->title)->assertDontSee($draft->title);
        $this->get('/cursos?duracion=largo')->assertSee($other->title)->assertDontSee($visible->title);
        $this->get('/cursos?categoria='.$visible->category->slug)->assertSee($visible->title)->assertDontSee($other->title);
        $this->get('/cursos/'.$draft->slug)->assertNotFound();
    }

    public function test_rich_content_is_sanitized(): void
    {
        $course = Course::factory()->create(['description' => '<p>Hola</p><script>alert(1)</script><img src=x onerror=alert(2)>']);

        $this->get('/cursos/'.$course->slug)->assertSee('<p>Hola</p>', false)->assertDontSee('alert(1)', false)->assertDontSee('onerror', false);
    }

    public function test_a_quote_request_gets_a_number_and_notifies(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->post('/solicitudes', [
            'type' => 'quote', 'name' => 'Luis', 'email' => 'luis@example.com', 'subject' => 'Capacitación', 'message' => 'Para 20 personas', 'accept_policy' => '1',
        ])->assertRedirect(route('requests.confirmation'));

        $request = CustomerRequest::query()->sole();
        $this->assertMatchesRegularExpression('/^RAD-\d{4}-\d{5}$/', $request->number);
        $this->assertNull($request->due_on);
        $this->assertDatabaseHas('consents', ['email' => 'luis@example.com', 'channel' => 'formulario']);
        Notification::assertSentOnDemand(RequestReceived::class);
        Notification::assertSentTo($admin, StaffAlert::class);
    }

    public function test_a_pqr_has_a_legal_deadline_and_a_withdrawal_cannot_be_faked(): void
    {
        $this->travelTo('2027-02-01 10:00');
        $data = ['name' => 'Luis', 'email' => 'luis@example.com', 'subject' => 'Mis datos', 'message' => 'Corregir', 'accept_policy' => '1'];

        $this->post('/solicitudes', [...$data, 'type' => 'personal_data'])->assertRedirect();
        $this->assertSame('2027-02-15', CustomerRequest::query()->where('type', RequestType::PersonalData)->sole()->due_on->format('Y-m-d'));

        $this->post('/solicitudes', [...$data, 'type' => 'withdrawal'])->assertSessionHasErrors('type');
        $this->post('/solicitudes', [...$data, 'type' => 'claim', 'accept_policy' => null])->assertSessionHasErrors('accept_policy');
    }
}
