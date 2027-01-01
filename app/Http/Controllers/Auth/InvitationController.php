<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvitationController extends PasswordResetController
{
    public function show(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->string('email'),
            'action' => route('invitation.store'),
            'title' => 'Crea tu clave',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->setPassword($request, 'invitations');
    }
}
