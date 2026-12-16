<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\AccountEmailChange;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class UpdateAccountProfile
{
    public function update(User $account, array $attributes, ?UploadedFile $avatar, bool $removeAvatar): void
    {
        $confirmedHash = null;
        if ($attributes['email'] !== $account->email) {
            $password = $attributes['email_change_password'] ?? null;
            $confirmedHash = $account->getAuthPassword();
            if ($password === null || ! Hash::check($password, $confirmedHash)) {
                throw ValidationException::withMessages([
                    'email_change_password' => 'Ingresa tu contraseña actual para cambiar el correo.',
                ]);
            }
        }

        $path = $avatar ? $avatar->store('avatars', 'local') : null;
        if ($path === false) {
            throw ValidationException::withMessages(['avatar' => 'No se pudo guardar la imagen. Inténtalo de nuevo.']);
        }

        try {
            [$user, $oldAvatar] = DB::transaction(fn () => $this->save($account, $attributes, $path, $removeAvatar, $confirmedHash), 3);
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($oldAvatar !== null && str_starts_with($oldAvatar, 'avatars/')) {
            Storage::disk('local')->delete($oldAvatar);
        }
        if ($user->wasChanged('pending_email_token') && $user->pending_email) {
            $url = URL::temporarySignedRoute('account.email.confirm', now()->addHour(), [
                'token' => $user->pending_email_token,
            ]);
            Notification::route('mail', $user->pending_email)->notify(new AccountEmailChange($url));
            Notification::route('mail', $user->email)->notify(new AccountEmailChange);
        }
    }

    public function confirmEmail(User $account, string $token): void
    {
        try {
            DB::transaction(function () use ($account, $token): void {
                $user = User::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
                abort_unless($user->pending_email && hash_equals((string) $user->pending_email_token, $token), 403);

                Password::broker()->deleteToken($user);
                $user->email = $user->pending_email;
                $user->email_verified_at = now();
                $user->pending_email = null;
                $user->pending_email_token = null;
                $user->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Ese correo ya está en uso.']);
        }
    }

    private function save(User $account, array $attributes, ?string $path, bool $removeAvatar, ?string $confirmedHash): array
    {
        $user = User::query()->whereKey($account->getKey())->lockForUpdate()->firstOrFail();
        $oldAvatar = null;
        $user->fill(Arr::only($attributes, [
            'nombre1', 'nombre2', 'apellido1', 'apellido2', 'telefono', 'genero', 'direccion', 'acepta_marketing',
        ]));
        if ($attributes['email'] !== $user->email) {
            if ($confirmedHash === null || ! hash_equals($user->getAuthPassword(), $confirmedHash)) {
                throw ValidationException::withMessages([
                    'email_change_password' => 'Ingresa tu contraseña actual para cambiar el correo.',
                ]);
            }

            $user->pending_email = $attributes['email'];
            $user->pending_email_token = (string) Str::uuid();
        }
        if ($path !== null || $removeAvatar) {
            $oldAvatar = $user->avatar;
            $user->avatar = $path;
        }
        $user->save();

        return [$user, $oldAvatar];
    }
}
