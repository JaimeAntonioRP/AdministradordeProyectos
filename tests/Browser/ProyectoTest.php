<?php

namespace Tests\Browser;

use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use PHPUnit\Framework\Attributes\Test;

class ProyectoTest extends DuskTestCase
{
    use DatabaseMigrations;

    #[Test]
    public function un_administrador_puede_crear_un_proyecto(): void
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);

        $this->browse(function (Browser $browser) use ($admin) {
            $browser->loginAs($admin)
                    ->visit('/proyectos')
                    ->click('@crear-proyecto-link')
                    ->type('titulo', 'Nuevo Proyecto de Prueba con Dusk')
                    ->type('descripcion', 'Esta es una descripción detallada.')
                    ->press('@guardar-proyecto-button')
                    ->assertPathIs('/proyectos')
                    ->assertSee('Nuevo Proyecto de Prueba con Dusk');
        });
    }

    #[Test]
    public function un_usuario_puede_ver_un_proyecto_existente(): void
    {
        $user = Usuario::factory()->create();
        $proyecto = Proyecto::factory()->create(['titulo' => 'Proyecto Visible']);
        $user->proyectos()->attach($proyecto->id);

        $this->browse(function (Browser $browser) use ($user, $proyecto) {
            $browser->loginAs($user)
                    ->visit('/proyectos/' . $proyecto->id)
                    ->assertSee($proyecto->titulo);
        });
    }

    #[Test]
    public function un_administrador_puede_eliminar_un_proyecto(): void
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);
        $proyecto = Proyecto::factory()->create(['titulo' => 'Proyecto a Eliminar']);

        $this->browse(function (Browser $browser) use ($admin, $proyecto) {
            $browser->loginAs($admin)
                    ->visit('/proyectos/' . $proyecto->id)
                    ->press('@delete-button-' . $proyecto->id) 
                    ->acceptDialog()
                    ->assertPathIs('/proyectos')
                    ->assertDontSee($proyecto->titulo);
        });
    }
}