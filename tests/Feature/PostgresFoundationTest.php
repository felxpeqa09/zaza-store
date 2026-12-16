<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\PostgresTestCase;

class PostgresFoundationTest extends PostgresTestCase
{
    public function test_every_public_table_has_rls_and_the_connection_is_the_owner(): void
    {

        $unsafeTables = DB::select(<<<'SQL'
            SELECT c.relname
            FROM pg_class AS c
            JOIN pg_namespace AS n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p')
              AND (NOT c.relrowsecurity OR c.relforcerowsecurity OR pg_get_userbyid(c.relowner) <> current_user)
            SQL);

        $this->assertSame([], $unsafeTables);
        $this->assertFalse(DB::table('pg_policies')->where('schemaname', 'public')->exists());
    }

    public function test_name_migration_preserves_existing_full_names(): void
    {
        $migration = require database_path('migrations/2026_11_24_134316_replace_full_name_with_name_parts_on_users_table.php');
        $migration->down();

        try {
            $id = DB::table('users')->insertGetId([
                'nombre_completo' => 'Ana María de la Cruz',
                'email' => 'anterior@example.test',
                'password' => Hash::make('password'),
            ]);
        } finally {
            $migration->up();
        }

        $this->assertSame('Ana María de la Cruz', User::findOrFail($id)->fullName());
    }

    public function test_public_registration_does_not_require_a_profile_and_cannot_assign_admin_role(): void
    {
        $this->get('/registro')->assertOk()
            ->assertDontSee('name="nombre1"', false)->assertDontSee('name="nombre_completo"', false)
            ->assertDontSee('name="telefono"', false);

        $this->post('/registro', [
            'email' => 'cliente@example.test',
            'password' => 'clave-de-prueba',
            'password_confirmation' => 'clave-de-prueba',
            'is_admin' => true,
            'accept_terms' => '1',
            'accept_privacy' => '1',
            'terms_version' => config('zaza.consent_versions.terms'),
            'privacy_version' => config('zaza.consent_versions.privacy'),
        ])->assertRedirect('/');

        $this->assertDatabaseHas('users', [
            'email' => 'cliente@example.test', 'is_admin' => false, 'telefono' => null,
            'nombre1' => null, 'nombre2' => null, 'apellido1' => null, 'apellido2' => null,
        ]);
        $this->assertAuthenticated();
        $this->get('/cuenta')->assertOk()->assertSee('Nombre sin registrar');
    }

    public function test_health_records_valid_pings(): void
    {
        config(['zaza.health_token' => 'secreto-de-prueba']);
        $this->get('/health/db', ['X-Health-Token' => 'secreto-de-prueba'])->assertOk()->assertJson(['status' => 'ok']);
        $this->assertDatabaseHas('keepalive_pings', ['source' => 'http']);
    }

    public function test_admin_seeding_preserves_existing_credentials_and_rejects_conflicts(): void
    {
        config(['zaza.admin' => [
            'email' => 'admin@example.test', 'name' => 'Administración', 'password' => 'contraseña-inicial',
        ]]);
        $this->seed(AdminSeeder::class);
        config(['zaza.admin.password' => 'contraseña-distinta']);
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('contraseña-inicial', $admin->password));

        $customer = User::factory()->create();
        config(['zaza.admin.email' => $customer->email]);
        $this->expectException(RuntimeException::class);
        $this->seed(AdminSeeder::class);
    }
}
