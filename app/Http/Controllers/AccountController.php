<?php

namespace App\Http\Controllers;

use App\Enums\ConsentPurpose;
use App\Http\Requests\ProfileRequest;
use App\Services\ConsentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', [
            'user' => $request->user(),
            'acceptsMarketing' => $this->acceptsMarketing($request),
        ]);
    }

    public function update(ProfileRequest $request, ConsentService $consents): RedirectResponse
    {
        $user = $request->user();
        $user->update($request->safe()->except('accept_marketing'));

        $wantsMarketing = $request->boolean('accept_marketing');

        if ($wantsMarketing && ! $this->acceptsMarketing($request)) {
            $consents->grant(ConsentPurpose::Marketing, $user->email, 'mi cuenta', $request, $user);
        }

        if (! $wantsMarketing) {
            $consents->revoke($user, ConsentPurpose::Marketing);
        }

        return back()->with('status', 'Tus datos quedaron actualizados.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], attributes: ['current_password' => 'clave actual', 'password' => 'clave nueva']);

        Auth::logoutOtherDevices($data['current_password']);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Tu clave quedó actualizada.');
    }

    private function acceptsMarketing(Request $request): bool
    {
        return $request->user()->consents()->active()->where('purpose', ConsentPurpose::Marketing)->exists();
    }
}
