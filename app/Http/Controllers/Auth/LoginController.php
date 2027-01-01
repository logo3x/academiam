<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], attributes: ['email' => 'correo', 'password' => 'clave']);

        $credentials['email'] = Str::lower($credentials['email']);

        /*
         * El personal entra solo por el panel, que exige la doble verificación.
         * Si pudiera iniciar sesión aquí, llegaría a /admin sin el segundo factor.
         */
        $isStudent = fn (User $user): bool => $user->is_active && ! $user->isStaff();

        if (! Auth::attemptWhen($credentials, $isStudent, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Los datos no coinciden o la cuenta no está activa. Si eres docente o administrador, ingresa por el panel.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('classroom.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
