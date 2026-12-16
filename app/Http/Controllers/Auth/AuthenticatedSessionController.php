<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\RecaptchaVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Muestra la pantalla de inicio de sesión.
     */
    public function create(): View
    {
        $recaptchaEnabled = config('zaza.recaptcha.enabled');
        $recaptchaSiteKey = config('zaza.recaptcha.site_key');

        return view('auth.login', compact('recaptchaEnabled', 'recaptchaSiteKey'));
    }

    /**
     * Procesa una solicitud de inicio de sesión.
     */
    public function store(LoginRequest $request, RecaptchaVerifier $recaptcha): RedirectResponse
    {
        $request->authenticate($recaptcha);

        $request->session()->regenerate();

        return redirect()->intended(route('home', absolute: false));
    }

    /**
     * Cierra la sesión autenticada.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
