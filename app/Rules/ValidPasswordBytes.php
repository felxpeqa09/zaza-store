<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPasswordBytes implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        if (str_contains($value, "\0")) {
            $fail('La contraseña no puede contener caracteres nulos.');
        } elseif (config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
            $fail('La contraseña no puede superar los 72 bytes. Algunas letras y símbolos ocupan más de un byte.');
        }
    }
}
