<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Models\Tarea;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class ProyectoTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function puede_crear_proyecto_con_datos_validos()
    {
        $proyecto = Proyecto::create([
            'titulo' => 'Proyecto de Prueba',
            'descripcion' => 'Descripción del proyecto de prueba',
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
        ]);

        $this->assertInstanceOf(Proyecto::class, $proyecto);
        $this->assertEquals('Proyecto de Prueba', $proyecto->titulo);
        $this->assertEquals('Descripción del proyecto de prueba', $proyecto->descripcion);
    }

    #[Test]
    public function usa_tabla_personalizada_proyectos()
    {
        $proyecto = new Proyecto();
        $this->assertEquals('proyectos', $proyecto->getTable());
    }

    #[Test]
    public function usa_timestamps_personalizados()
    {
        $this->assertEquals('fecha_creacion', Proyecto::CREATED_AT);
        $this->assertEquals('fecha_actualizacion', Proyecto::UPDATED_AT);
    }

    #[Test]
    public function puede_asociarse_con_usuarios()
    {
        $proyecto = Proyecto::factory()->create();
        $usuario = Usuario::factory()->create();

        $proyecto->usuarios()->attach($usuario);

        $this->assertTrue($proyecto->usuarios->contains($usuario));
        $this->assertCount(1, $proyecto->usuarios);
    }

    #[Test]
    public function puede_tener_tareas()
    {
        $proyecto = Proyecto::factory()->create();
        $usuario = Usuario::factory()->create();
        $tarea = Tarea::factory()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $usuario->id
        ]);

        $this->assertTrue($proyecto->tareas->contains($tarea));
        $this->assertCount(1, $proyecto->tareas);
    }
}