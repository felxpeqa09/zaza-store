<?php

namespace App\Models;

use App\Notifications\QueuedEmailVerification;
use App\Notifications\QueuedPasswordReset;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasName, MustVerifyEmail
{
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    protected $fillable = [
        'nombre1', 'nombre2', 'apellido1', 'apellido2', 'email', 'password', 'telefono', 'genero',
        'direccion', 'avatar', 'acepta_marketing',
    ];

    protected $attributes = ['is_admin' => false, 'acepta_marketing' => false];

    protected $hidden = ['password', 'remember_token', 'pending_email_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'acepta_marketing' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->is_admin === true;
    }

    public function getFilamentName(): string
    {
        return $this->fullName() ?? $this->email;
    }

    public function fullName(): ?string
    {
        $name = implode(' ', array_filter([$this->nombre1, $this->nombre2, $this->apellido1, $this->apellido2], filled(...)));

        return $name === '' ? $this->nombre_completo : $name;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new QueuedPasswordReset($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new QueuedEmailVerification);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(Cart::class);
    }

    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }
}
