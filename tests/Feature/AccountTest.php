<?php

namespace Tests\Feature;

use App\Enums\ConsentPurpose;
use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\AccountCreated;
use App\Notifications\PasswordResetRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const REGISTRATION = [
        'name' => 'Ana Pérez', 'email' => 'Ana@Example.com', 'document_type' => 'CC', 'document_number' => '1098000111',
        'phone' => '3001112233', 'password' => 'clave-segura-1', 'password_confirmation' => 'clave-segura-1', 'accept_policy' => '1',
    ];

    public function test_registration_creates_a_student_with_consent(): void
    {
        Notification::fake();

        $this->post('/registro', [...self::REGISTRATION, 'role' => 'admin'])->assertRedirect(route('classroom.index'));

        $user = User::query()->sole();
        $this->assertSame('ana@example.com', $user->email);
        $this->assertSame(UserRole::Student, $user->role);
        $this->assertTrue($user->hasAcceptedCurrentPolicy());
        $this->assertFalse($user->consents()->where('purpose', ConsentPurpose::Marketing)->exists());
        Notification::assertSentTo($user, AccountCreated::class);
    }

    public function test_passwords_found_in_data_leaks_are_rejected(): void
    {
        config(['academia.reject_leaked_passwords' => true]);
        $hash = strtoupper(sha1(self::REGISTRATION['password']));
        Http::preventStrayRequests();
        Http::fake(['api.pwnedpasswords.com/range/'.substr($hash, 0, 5) => Http::response(substr($hash, 5).':12')]);

        $this->post('/registro', self::REGISTRATION)->assertSessionHasErrors('password');

        $this->assertSame(0, User::query()->count());
    }

    public function test_a_password_is_accepted_when_the_leak_service_fails(): void
    {
        Notification::fake();
        config(['academia.reject_leaked_passwords' => true]);
        Http::fake(['api.pwnedpasswords.com/*' => Http::failedConnection()]);

        $this->post('/registro', self::REGISTRATION)->assertSessionHasNoErrors();

        $this->assertSame(1, User::query()->count());
    }

    public function test_registration_requires_the_data_authorization(): void
    {
        $this->post('/registro', [...self::REGISTRATION, 'accept_policy' => null])->assertSessionHasErrors('accept_policy');
        $this->assertDatabaseEmpty('users');
    }

    public function test_the_classroom_requires_a_verified_email(): void
    {
        $user = User::factory()->unverified()->withConsent()->create();

        $this->actingAs($user)->get('/mis-cursos')->assertRedirect(route('verification.notice'));

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->get($url)->assertRedirect(route('classroom.index'));
        $this->actingAs($user->fresh())->get('/mis-cursos')->assertOk();
    }

    public function test_staff_cannot_skip_the_second_factor_through_the_public_login(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();

        foreach ([$admin, $teacher] as $user) {
            $this->post('/ingresar', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
            $this->assertGuest();
        }
    }

    public function test_a_student_can_log_in_and_an_inactive_one_cannot(): void
    {
        $student = User::factory()->withConsent()->create();
        $this->post('/ingresar', ['email' => $student->email, 'password' => 'password'])->assertRedirect(route('classroom.index'));
        $this->assertAuthenticatedAs($student);

        $student->forceFill(['is_active' => false])->save();
        $this->actingAs($student->fresh())->get('/mis-cursos')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post('/ingresar', ['email' => $student->email, 'password' => 'password'])->assertSessionHasErrors('email');
    }

    public function test_password_recovery(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $token = null;

        $this->post('/recuperar-clave', ['email' => $user->email])->assertSessionHas('status');
        $this->post('/recuperar-clave', ['email' => 'nadie@example.com'])->assertSessionHas('status')->assertSessionHasNoErrors();
        Notification::assertSentTo($user, PasswordResetRequested::class, function (PasswordResetRequested $notification) use ($user, &$token): bool {
            preg_match('#recuperar-clave/(\w+)#', $notification->toMail($user)->actionUrl, $match);
            $token = $match[1];

            return true;
        });

        $this->get("/recuperar-clave/{$token}?email={$user->email}")->assertOk();
        $this->post('/nueva-clave', ['token' => $token, 'email' => $user->email, 'password' => 'otra-clave-22', 'password_confirmation' => 'otra-clave-22'])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('otra-clave-22', $user->fresh()->password));
    }

    public function test_an_invited_student_creates_a_password_and_accepts_the_policy(): void
    {
        $user = User::factory()->unverified()->create();
        $token = Password::broker('invitations')->createToken($user);

        $this->travel(3)->days();
        $this->post('/invitacion', ['token' => $token, 'email' => $user->email, 'password' => 'mi-clave-2027', 'password_confirmation' => 'mi-clave-2027'])->assertRedirect(route('login'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());

        $this->post('/ingresar', ['email' => $user->email, 'password' => 'mi-clave-2027']);
        $this->get('/mis-cursos')->assertRedirect(route('consent.show'));
        $this->post('/autorizacion-datos', ['accept_policy' => '1'])->assertRedirect('/mis-cursos');
        $this->get('/mis-cursos')->assertOk();
    }

    public function test_a_user_can_update_data_and_withdraw_marketing_consent(): void
    {
        $user = User::factory()->withConsent()->create();
        $data = ['name' => 'Nombre Nuevo', 'document_type' => 'CE', 'document_number' => 'AB123', 'phone' => '300 111 2233'];

        $this->actingAs($user)->put('/mi-cuenta', [...$data, 'accept_marketing' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(1, $user->consents()->active()->where('purpose', ConsentPurpose::Marketing)->count());

        $this->put('/mi-cuenta', $data);
        $this->assertSame(0, $user->consents()->active()->where('purpose', ConsentPurpose::Marketing)->count());
        $this->assertSame('Nombre Nuevo', $user->fresh()->name);
        $this->get('/mi-cuenta')->assertOk();
    }
}
