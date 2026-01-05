<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Usuario;
use App\Models\Proyecto;
use App\Models\Tarea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function puede_crear_y_recuperar_usuario()
    {
        $usuario = Usuario::factory()->create([
            'nombre_completo' => 'Test User',
            'email' => 'test@example.com'
        ]);

        $this->assertDatabaseHas('usuarios', [
            'nombre_completo' => 'Test User',
            'email' => 'test@example.com'
        ]);

        $recuperado = Usuario::where('email', 'test@example.com')->first();
        $this->assertEquals('Test User', $recuperado->nombre_completo);
    }

    #[Test]
    public function relacion_proyecto_usuario_funciona()
    {
        $proyecto = Proyecto::factory()->create();
        $usuario = Usuario::factory()->create();

        $proyecto->usuarios()->attach($usuario);

        $this->assertDatabaseHas('proyectos_usuarios', [
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $usuario->id
        ]);
    }

    #[Test]
    public function cascada_elimina_tareas_al_eliminar_proyecto()
    {
        $proyecto = Proyecto::factory()->create();
        $usuario = Usuario::factory()->create();
        $tarea = Tarea::factory()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $usuario->id
        ]);

        $tareaId = $tarea->id;
        $proyecto->delete();

        // Verificar que la tarea ya no existe
        $this->assertDatabaseMissing('tareas', ['id' => $tareaId]);
    }

    #[Test]
    public function timestamps_personalizados_funcionan()
    {
        $usuario = Usuario::factory()->create();

        $this->assertNotNull($usuario->fecha_creacion);
        $this->assertNotNull($usuario->fecha_actualizacion);
    }
}