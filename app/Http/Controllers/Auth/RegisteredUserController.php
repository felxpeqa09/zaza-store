<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['consentVersions' => config('zaza.consent_versions')]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create($request->safe()->only(['email', 'password']));
            $acceptedAt = now('America/Bogota');
            $acceptance = [
                'user_id' => $user->id,
                'accepted_date' => $acceptedAt->toDateString(),
                'accepted_time' => $acceptedAt->toTimeString(),
                'ip_address' => $request->ip(),
                'status' => 'accepted',
                'acceptance_method' => 'registration_checkbox',
            ];

            DB::table('user_consents')->insert([
                $acceptance + ['document_type' => 'terms', 'document_version' => $request->validated('terms_version')],
                $acceptance + ['document_type' => 'privacy', 'document_version' => $request->validated('privacy_version')],
            ]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return to_route('home');
    }
}
