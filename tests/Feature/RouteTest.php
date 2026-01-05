<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Usuario;
use App\Models\Proyecto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class RouteTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function root_redirige_a_login()
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function rutas_protegidas_requieren_autenticacion()
    {
        $rutasProtegidas = [
            'dashboard',
            'proyectos.index',
            'usuarios.index',
            'tareas.index',
        ];

        foreach ($rutasProtegidas as $ruta) {
            $response = $this->get(route($ruta));
            $response->assertRedirect(route('login'));
        }
    }

    #[Test]
    public function usuario_autenticado_puede_acceder_rutas_protegidas()
    {
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario);

        $response = $this->get(route('dashboard'));
        $response->assertStatus(200);
    }

    #[Test]
    public function rutas_de_proyectos_funcionan_correctamente()
    {
        $admin = Usuario::factory()->create(['es_administrador' => true]);
        $proyecto = Proyecto::factory()->create();

        $this->actingAs($admin);

        // Index
        $response = $this->get(route('proyectos.index'));
        $response->assertStatus(200);

        // Create
        $response = $this->get(route('proyectos.create'));
        $response->assertStatus(200);

        // Show
        $response = $this->get(route('proyectos.show', $proyecto));
        $response->assertStatus(200);

        // Edit
        $response = $this->get(route('proyectos.edit', $proyecto));
        $response->assertStatus(200);
    }
}
