<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\UpdatePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    public function update(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $previousHash = $user->getAuthPassword();
        $user->password = $request->validated('password');
        $user->setRememberToken(Str::random(60));
        DB::transaction(function () use ($user, $previousHash): void {
            Password::broker()->deleteToken($user);
            $updated = User::query()->whereKey($user->getKey())->where('password', $previousHash)
                ->where('email', $user->email)->update($user->getDirty() + [
                    'pending_email' => null,
                    'pending_email_token' => null,
                ]);
            if ($updated !== 1) {
                throw ValidationException::withMessages([
                    'current_password' => 'La contraseña o el correo cambiaron. Inicia sesión de nuevo.',
                ])->errorBag('updatePassword');
            }
        }, 3);
        $request->session()->regenerate();

        return redirect()->to(route('account.edit').'#contrasena')
            ->with('password_status', 'Tu contraseña se actualizó.');
    }
}
