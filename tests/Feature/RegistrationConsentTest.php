<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\PostgresTestCase;

class RegistrationConsentTest extends PostgresTestCase
{
    #[TestWith([[]])]
    #[TestWith([['accept_terms' => '1']])]
    #[TestWith([['accept_privacy' => '1']])]
    #[TestWith([['accept_terms' => '0', 'accept_privacy' => '1']])]
    public function test_registration_rejects_missing_or_unaccepted_documents(array $choices): void
    {
        $payload = array_diff_key($this->registrationData(), array_flip(['accept_terms', 'accept_privacy'])) + $choices;
        $response = $this->postJson('/registro', $payload)->assertUnprocessable();

        foreach ([
            'accept_terms' => 'Debes aceptar los Términos y Condiciones.',
            'accept_privacy' => 'Debes aceptar la Política de Privacidad.',
        ] as $field => $message) {
            if (($choices[$field] ?? null) !== '1') {
                $response->assertJsonPath('errors.'.$field.'.0', $message);
            }
        }

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_consents', 0);
        $this->assertGuest();
    }

    #[TestWith(['192.0.2.25'])]
    #[TestWith(['2001:db8::25'])]
    public function test_registration_records_two_consents_using_server_time_and_ip(string $ip): void
    {
        $this->travelTo(Carbon::parse('2026-11-26 02:15:31', 'UTC'));
        config(['zaza.consent_versions' => ['terms' => '2026.1', 'privacy' => '2026.2']]);
        Event::fake([Registered::class]);

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->withHeader('X-Forwarded-For', '198.51.100.20')
            ->post('/registro', $this->registrationData() + ['ip_address' => '198.51.100.21'])
            ->assertRedirect('/');

        $user = User::where('email', 'cliente@example.test')->sole();
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('user_consents', 2);

        $rows = DB::table('user_consents')->select('*')->selectRaw('host(ip_address) AS ip')->get()->keyBy('document_type');
        foreach (['terms' => '2026.1', 'privacy' => '2026.2'] as $type => $version) {
            $row = $rows->get($type);
            $this->assertNotNull($row);
            $this->assertSame($user->id, $row->user_id);
            $this->assertSame($version, $row->document_version);
            $this->assertSame('2026-11-25', $row->accepted_date);
            $this->assertSame('21:15:31', $row->accepted_time);
            $this->assertSame($ip, $row->ip);
            $this->assertSame('accepted', $row->status);
            $this->assertSame('registration_checkbox', $row->acceptance_method);
        }
        Event::assertDispatched(Registered::class);
    }

    public function test_failed_consent_rolls_back_registration(): void
    {
        Event::fake([Registered::class]);
        DB::statement("ALTER TABLE user_consents ADD CONSTRAINT reject_privacy_for_test CHECK (document_type <> 'privacy')");

        $this->postJson('/registro', $this->registrationData())->assertInternalServerError();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_consents', 0);
        $this->assertGuest();
        Event::assertNotDispatched(Registered::class);
    }

    public function test_registration_requires_accepting_a_changed_version_again(): void
    {
        $payload = $this->registrationData();
        $this->get('/registro')->assertOk()->assertSee('name="privacy_version" value="1"', false);
        config(['zaza.consent_versions.privacy' => '2']);

        $response = $this->from('/registro')->post('/registro', $payload)->assertRedirect('/registro')
            ->assertSessionHasErrors(['privacy_version' => 'Revisa y acepta la versión vigente de la Política de Privacidad.']);

        $cookie = $response->getCookie(config('session.cookie'));
        $this->withCookie($cookie->getName(), $cookie->getValue())->get('/registro')->assertOk()
            ->assertSee('Revisa y acepta la versión vigente de la Política de Privacidad.')
            ->assertSee('name="privacy_version" value="2"', false)
            ->assertSee('name="accept_terms" required checked', false)
            ->assertDontSee('name="accept_privacy" required checked', false);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('user_consents', 0);
    }

    public function test_form_starts_unchecked_and_preserves_choices_when_credentials_fail(): void
    {
        $this->get('/registro')->assertOk()
            ->assertSeeInOrder(['Confirmar contraseña', 'id="accept_terms"', 'id="accept_privacy"', 'Registrarme'], false)
            ->assertSee('for="accept_terms"', false)
            ->assertSee('for="accept_privacy"', false)
            ->assertSee('href="'.route('privacy').'" target="_blank"', false)
            ->assertDontSee('name="accept_terms" required checked', false)
            ->assertDontSee('name="accept_privacy" required checked', false);

        $payload = array_replace($this->registrationData(), ['email' => 'correo-inválido']);
        $this->from('/registro')->post('/registro', $payload)->assertRedirect('/registro')->assertSessionHasErrors('email');

        $this->get('/registro')->assertOk()
            ->assertSee('name="accept_terms" required checked', false)
            ->assertSee('name="accept_privacy" required checked', false);
    }

    private function registrationData(): array
    {
        return [
            'email' => 'cliente@example.test',
            'password' => 'clave-de-prueba',
            'password_confirmation' => 'clave-de-prueba',
            'accept_terms' => '1',
            'accept_privacy' => '1',
            'terms_version' => config('zaza.consent_versions.terms'),
            'privacy_version' => config('zaza.consent_versions.privacy'),
        ];
    }
}
