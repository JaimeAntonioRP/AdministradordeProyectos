<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function proyecto_requiere_titulo()
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);
        $usuarios = Usuario::factory()->count(1)->create();

        $response = $this->actingAs($admin)
            ->post(route('proyectos.store'), [
                'titulo' => '', // Vacío
                'descripcion' => 'Descripción válida',
                'usuarios' => $usuarios->pluck('id')->toArray(),
            ]);

        $response->assertSessionHasErrors(['titulo']);
    }

    #[Test]
    public function proyecto_requiere_al_menos_un_usuario()
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);

        $response = $this->actingAs($admin)
            ->post(route('proyectos.store'), [
                'titulo' => 'Título válido',
                'descripcion' => 'Descripción válida',
                'usuarios' => [], // Vacío
            ]);

        $response->assertSessionHasErrors(['usuarios']);
    }

    #[Test]
    public function fecha_fin_debe_ser_posterior_a_fecha_inicio()
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);
        $usuarios = Usuario::factory()->count(1)->create();

        $response = $this->actingAs($admin)
            ->post(route('proyectos.store'), [
                'titulo' => 'Título válido',
                'fecha_inicio' => '2025-12-31',
                'fecha_fin' => '2025-01-01', // Anterior a inicio
                'usuarios' => $usuarios->pluck('id')->toArray(),
            ]);

        $response->assertSessionHasErrors(['fecha_fin']);
    }

    #[Test]
    public function titulo_no_puede_ser_muy_largo()
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);
        $usuarios = Usuario::factory()->count(1)->create();

        $tituloLargo = str_repeat('a', 101); // Más de 100 caracteres

        $response = $this->actingAs($admin)
            ->post(route('proyectos.store'), [
                'titulo' => $tituloLargo,
                'usuarios' => $usuarios->pluck('id')->toArray(),
            ]);

        $response->assertSessionHasErrors(['titulo']);
    }
}