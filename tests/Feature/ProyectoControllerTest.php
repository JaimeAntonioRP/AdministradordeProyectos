<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\ArchivoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\Test;

class ProyectoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $archivoService;
    protected $usuario;
    protected $admin;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Mock del ArchivoService
        $this->archivoService = Mockery::mock(ArchivoService::class);
        $this->app->instance(ArchivoService::class, $this->archivoService);
        
        // Crear usuarios de prueba
        $this->usuario = Usuario::factory()->create([
            'es_administrador' => false,
            'estado' => true
        ]);
        
        $this->admin = Usuario::factory()->create([
            'es_administrador' => true,
            'estado' => true
        ]);
    }

    #[Test]
    public function index_muestra_todos_los_proyectos_para_administrador()
    {
        $proyecto1 = Proyecto::factory()->create(['titulo' => 'Proyecto 1']);
        $proyecto2 = Proyecto::factory()->create(['titulo' => 'Proyecto 2']);

        $response = $this->actingAs($this->admin)
            ->get(route('proyectos.index'));

        $response->assertStatus(200);
        $response->assertViewIs('proyectos.index');
        $response->assertViewHas('proyectos');
        
        $proyectos = $response->viewData('proyectos');
        $this->assertCount(2, $proyectos);
    }

    #[Test]
    public function index_muestra_solo_proyectos_asignados_para_usuario_normal()
    {
        $proyecto1 = Proyecto::factory()->create(['titulo' => 'Proyecto 1']);
        $proyecto2 = Proyecto::factory()->create(['titulo' => 'Proyecto 2']);
        
        // Asignar solo el proyecto 1 al usuario
        $this->usuario->proyectos()->attach($proyecto1);

        $response = $this->actingAs($this->usuario)
            ->get(route('proyectos.index'));

        $response->assertStatus(200);
        $response->assertViewIs('proyectos.index');
        
        $proyectos = $response->viewData('proyectos');
        $this->assertCount(1, $proyectos);
        $this->assertTrue($proyectos->contains($proyecto1));
        $this->assertFalse($proyectos->contains($proyecto2));
    }

    #[Test]
    public function create_muestra_formulario_para_usuario_autorizado()
    {
        $response = $this->actingAs($this->admin)
            ->get(route('proyectos.create'));

        $response->assertStatus(200);
        $response->assertViewIs('proyectos.create');
        $response->assertViewHas('usuarios');
    }

    #[Test]
    public function store_crea_proyecto_con_datos_validos()
    {
        $usuarios = Usuario::factory()->count(2)->create(['estado' => true]);

        $datosProyecto = [
            'titulo' => 'Nuevo Proyecto',
            'descripcion' => 'Descripción del nuevo proyecto',
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
            'usuarios' => $usuarios->pluck('id')->toArray(),
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('proyectos.store'), $datosProyecto);

        $response->assertRedirect(route('proyectos.index'));
        $response->assertSessionHas('success', 'Proyecto creado exitosamente');

        $this->assertDatabaseHas('proyectos', [
            'titulo' => 'Nuevo Proyecto',
            'descripcion' => 'Descripción del nuevo proyecto',
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
        ]);

        // Verificar que los usuarios están asociados
        $proyecto = Proyecto::where('titulo', 'Nuevo Proyecto')->first();
        $this->assertCount(2, $proyecto->usuarios);
    }

    #[Test]
    public function store_falla_con_datos_invalidos()
    {
        $datosInvalidos = [
            'titulo' => '', // Requerido
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2024-12-31', // Anterior a fecha_inicio
            'usuarios' => [], // Requerido
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('proyectos.store'), $datosInvalidos);

        $response->assertSessionHasErrors(['titulo', 'fecha_fin', 'usuarios']);
        $this->assertDatabaseCount('proyectos', 0);
    }

    #[Test]
    public function show_muestra_proyecto_para_usuario_autorizado()
    {
        $proyecto = Proyecto::factory()->create();
        $this->usuario->proyectos()->attach($proyecto);

        $response = $this->actingAs($this->usuario)
            ->get(route('proyectos.show', $proyecto));

        $response->assertStatus(200);
        $response->assertViewIs('proyectos.show');
        $response->assertViewHas(['proyecto', 'tareas', 'archivos']);
    }

    #[Test]
    public function update_actualiza_proyecto_con_datos_validos()
    {
        $proyecto = Proyecto::factory()->create([
            'titulo' => 'Título Original'
        ]);
        
        $usuarios = Usuario::factory()->count(2)->create(['estado' => true]);

        $datosActualizacion = [
            'titulo' => 'Título Actualizado',
            'descripcion' => 'Nueva descripción',
            'fecha_inicio' => '2025-02-01',
            'fecha_fin' => '2025-11-30',
            'usuarios' => $usuarios->pluck('id')->toArray(),
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('proyectos.update', $proyecto), $datosActualizacion);

        $response->assertRedirect(route('proyectos.show', $proyecto));
        $response->assertSessionHas('success', 'Proyecto actualizado exitosamente');

        $proyecto->refresh();
        $this->assertEquals('Título Actualizado', $proyecto->titulo);
        $this->assertEquals('Nueva descripción', $proyecto->descripcion);
        $this->assertEquals('2025-02-01', $proyecto->fecha_inicio);
        $this->assertEquals('2025-11-30', $proyecto->fecha_fin);
    }

    #[Test]
    public function destroy_elimina_proyecto()
    {
        $proyecto = Proyecto::factory()->create([
            'titulo' => 'Proyecto a Eliminar'
        ]);

        $response = $this->actingAs($this->admin)
            ->delete(route('proyectos.destroy', $proyecto));

        $response->assertRedirect(route('proyectos.index'));
        $response->assertSessionHas('success', 'Proyecto eliminado exitosamente');

        $this->assertDatabaseMissing('proyectos', [
            'id' => $proyecto->id
        ]);
    }

    #[Test]
    public function usuario_no_autenticado_es_redirigido_al_login()
    {
        $response = $this->get(route('proyectos.index'));
        $response->assertRedirect(route('login'));
    }

    #[Test]
    public function store_con_archivos_funciona_correctamente()
    {
        $usuarios = Usuario::factory()->count(1)->create(['estado' => true]);
        
        Storage::fake('local');
        $archivo = UploadedFile::fake()->create('documento.pdf', 1000, 'application/pdf');

        $this->archivoService
            ->shouldReceive('guardarArchivo')
            ->once()
            ->andReturn(true);

        $datosProyecto = [
            'titulo' => 'Proyecto con Archivos',
            'descripcion' => 'Proyecto que incluye archivos',
            'usuarios' => $usuarios->pluck('id')->toArray(),
            'archivos' => [$archivo],
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('proyectos.store'), $datosProyecto);

        $response->assertRedirect(route('proyectos.index'));
        $response->assertSessionHas('success', 'Proyecto creado exitosamente');
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}