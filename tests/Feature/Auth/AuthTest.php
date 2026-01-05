<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\Test;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function usuario_puede_ver_formulario_de_login()
    {
        $response = $this->get(route('login'));

        $response->assertStatus(200);
    }

    #[Test]
    public function usuario_puede_iniciar_sesion_con_credenciales_validas()
    {
        $usuario = Usuario::factory()->create([
            'email' => 'test@example.com',
            'contraseña' => Hash::make('password123'),
            'estado' => true
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($usuario);
    }

    #[Test]
    public function usuario_no_puede_iniciar_sesion_con_email_incorrecto()
    {
        Usuario::factory()->create([
            'email' => 'test@example.com',
            'contraseña' => Hash::make('password123')
        ]);

        $response = $this->post(route('login'), [
            'email' => 'wrong@example.com',
            'password' => 'password123'
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    #[Test]
    public function usuario_no_puede_iniciar_sesion_con_contraseña_incorrecta()
    {
        Usuario::factory()->create([
            'email' => 'test@example.com',
            'contraseña' => Hash::make('password123')
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'wrongpassword'
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    #[Test]
    public function usuario_no_puede_iniciar_sesion_si_esta_inactivo()
    {
        Usuario::factory()->create([
            'email' => 'test@example.com',
            'contraseña' => Hash::make('password123'),
            'estado' => false
        ]);

        $response = $this->post(route('login'), [
            'email' => 'test@example.com',
            'password' => 'password123'
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    #[Test]
    public function usuario_autenticado_puede_cerrar_sesion()
    {
        $usuario = Usuario::factory()->create();

        $response = $this->actingAs($usuario)
            ->post(route('logout'));

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    #[Test]
    public function usuario_no_autenticado_es_redirigido_al_login()
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function root_path_redirige_al_login()
    {
        $response = $this->get('/');

        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function login_requiere_email()
    {
        $response = $this->post(route('login'), [
            'password' => 'password123'
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    #[Test]
    public function login_requiere_password()
    {
        $response = $this->post(route('login'), [
            'email' => 'test@example.com'
        ]);

        $response->assertSessionHasErrors(['password']);
        $this->assertGuest();
    }

    #[Test]
    public function login_valida_formato_de_email()
    {
        $response = $this->post(route('login'), [
            'email' => 'not-an-email',
            'password' => 'password123'
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }
}