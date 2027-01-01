<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Services\ConsentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConsentController extends Controller
{
    public function show(): View
    {
        return view('auth.consent');
    }

    public function store(Request $request, ConsentService $consents): RedirectResponse
    {
        $request->validate(['accept_policy' => ['accepted']], attributes: ['accept_policy' => 'autorización de datos personales']);

        $user = $request->user();

        if (! $user->hasAcceptedCurrentPolicy()) {
            $consents->grant(ConsentPurpose::Service, $user->email, 'primer ingreso', $request, $user);
        }

        return redirect()->intended(route('classroom.index'));
    }
}
