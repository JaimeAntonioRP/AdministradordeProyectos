<?php

namespace Tests\Browser;

use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;
use PHPUnit\Framework\Attributes\Test;

class TareaTest extends DuskTestCase
{
    use DatabaseMigrations;

    #[Test]
    public function un_usuario_puede_agregar_una_tarea_a_un_proyecto(): void
    {
        $user = Usuario::factory()->create();
        $proyecto = Proyecto::factory()->create();
        $user->proyectos()->attach($proyecto->id);

        $this->browse(function (Browser $browser) use ($user, $proyecto) {
            $browser->loginAs($user)
                    // Va a la página de detalles del proyecto
                    ->visit('/proyectos/' . $proyecto->id)
                    // Hace clic en el enlace para ir al formulario de crear tarea
                    ->click('@crear-tarea-link')
                    // Ahora en el formulario, llena los campos
                    ->type('titulo', 'Mi Nueva Tarea de Prueba') // Asume un input con name="titulo"
                    ->press('Guardar Tarea') // Asume un botón con ese texto o dusk selector
                    // Verifica que fue redirigido a la página del proyecto
                    ->assertPathIs('/proyectos/' . $proyecto->id)
                    ->assertSee('Mi Nueva Tarea de Prueba');
        });
    }
}