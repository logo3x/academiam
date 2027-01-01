<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']], attributes: ['email' => 'correo']);

        Password::sendResetLink(['email' => Str::lower($request->string('email'))]);

        return back()->with('status', 'Si el correo está registrado, te llegará un enlace para crear una clave nueva.');
    }

    public function reset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email'),
            'action' => route('password.update'),
            'title' => 'Crea una clave nueva',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        return $this->setPassword($request, 'users');
    }

    /** El enlace llegó al correo, así que usarlo también demuestra que el correo es de esa persona. */
    protected function setPassword(Request $request, string $broker): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ], attributes: ['email' => 'correo', 'password' => 'clave']);

        $credentials['email'] = Str::lower($credentials['email']);

        $status = Password::broker($broker)->reset($credentials, function (User $user, string $password): void {
            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
                'email_verified_at' => $user->email_verified_at ?? now(),
            ])->save();

            event(new PasswordReset($user));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        }

        return redirect()->route('login')->with('status', 'Tu clave quedó guardada. Ya puedes ingresar.');
    }
}
