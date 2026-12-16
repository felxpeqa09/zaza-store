<x-auth-card title="Crear una cuenta">
    <form method="post" action="{{ route('register') }}">
        @csrf
        <x-auth-field name="email" label="Correo electrónico" type="email" autocomplete="email" />
        <x-auth-field name="password" label="Contraseña (mínimo 8 caracteres)" type="password" minlength="8" autocomplete="new-password" />
        <x-auth-field name="password_confirmation" label="Confirmar contraseña" type="password" minlength="8" autocomplete="new-password" />
        @foreach ([
            'terms' => ['Términos y Condiciones', Route::has('terms') ? route('terms') : url('/terminos-y-condiciones')],
            'privacy' => ['Política de Privacidad', route('privacy')],
        ] as $document => [$label, $link])
            @php
                $field = 'accept_'.$document;
                $versionField = $document.'_version';
                $version = $consentVersions[$document];
                $message = $errors->first($field) ?: $errors->first($versionField);
            @endphp
            <input type="hidden" name="{{ $versionField }}" value="{{ $version }}">
            <div class="form-check small mb-3">
                <input class="form-check-input" type="checkbox" value="1" id="{{ $field }}" name="{{ $field }}" required @checked(in_array(old($field), ['yes', 'on', '1', 1, true, 'true'], true) && old($versionField) === $version)
                    @if ($message) aria-invalid="true" aria-describedby="{{ $field }}-error" @endif>
                <label class="form-check-label" for="{{ $field }}">
                    Acepto {{ $document === 'terms' ? 'los' : 'la' }} <a href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ $label }}</a>.
                </label>
                @if ($message)
                    <p class="zaza-field-error mt-1 mb-0" id="{{ $field }}-error">{{ $message }}</p>
                @endif
            </div>
        @endforeach
        <button class="btn btn-light zaza-button w-100" type="submit">Registrarme</button>
    </form>
    <p class="mt-3 mb-0">¿Ya tienes una cuenta? <a href="{{ route('login') }}">Iniciar sesión</a></p>
</x-auth-card>
