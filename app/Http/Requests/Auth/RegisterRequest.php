<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\ValidPasswordBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Password::min(8), new ValidPasswordBytes],
            'accept_terms' => 'required|accepted',
            'accept_privacy' => 'required|accepted',
            'terms_version' => ['bail', 'required', 'string', Rule::in([config('zaza.consent_versions.terms')])],
            'privacy_version' => ['bail', 'required', 'string', Rule::in([config('zaza.consent_versions.privacy')])],
        ];
    }

    public function messages(): array
    {
        $terms = 'Debes aceptar los Términos y Condiciones.';
        $privacy = 'Debes aceptar la Política de Privacidad.';

        return [
            'accept_terms.required' => $terms,
            'accept_terms.accepted' => $terms,
            'accept_privacy.required' => $privacy,
            'accept_privacy.accepted' => $privacy,
            'terms_version.*' => 'Revisa y acepta la versión vigente de los Términos y Condiciones.',
            'privacy_version.*' => 'Revisa y acepta la versión vigente de la Política de Privacidad.',
        ];
    }
}
