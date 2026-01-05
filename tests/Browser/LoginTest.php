<?php

namespace Tests\Browser;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use PHPUnit\Framework\Attributes\Test;

class LoginTest extends DuskTestCase
{
    use DatabaseMigrations;

    #[Test]
    public function un_usuario_inicia_sesion_correctamente(): void
    {
        $user = Usuario::factory()->create([
            'email' => 'admin@admin.com',
            'contraseña' => bcrypt('admin123'),
        ]);

        $this->browse(function (Browser $browser) use ($user) {
            $browser->visit('/login')
                    ->type('email', $user->email)
                    ->type('contraseña', 'admin123')
                    ->press('Log in') // Si el botón tiene otro texto, cámbialo aquí
                    ->assertPathIs('/dashboard');
        });
    }

    #[Test]
    public function un_usuario_falla_con_credenciales_incorrectas(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                    ->type('email', 'usuario@inexistente.com')
                    ->type('contraseña', 'password-incorrecto')
                    ->press('Log in')
                    ->assertPathIs('/login')
                    ->assertSee('These credentials do not match our records.');
        });
    }

    #[Test]
    public function un_usuario_autenticado_puede_cerrar_sesion(): void
    {
        $user = Usuario::factory()->create();

        $this->browse(function (Browser $browser) use ($user) {
            $browser->loginAs($user)
                    ->visit('/dashboard')
                    ->click('@logout-button')
                    ->assertPathIs('/login');
        });
    }
}