<?php

namespace App\Http\Controllers\Auth;

use App\Enums\ConsentPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\ConsentService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, ConsentService $consents): RedirectResponse
    {
        $user = DB::transaction(function () use ($request, $consents): User {
            $user = User::query()->create($request->safe()->only([
                'name', 'email', 'password', 'document_type', 'document_number', 'phone',
            ]));

            $consents->grant(ConsentPurpose::Service, $user->email, 'registro', $request, $user);

            if ($request->boolean('accept_marketing')) {
                $consents->grant(ConsentPurpose::Marketing, $user->email, 'registro', $request, $user);
            }

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('classroom.index'));
    }
}
