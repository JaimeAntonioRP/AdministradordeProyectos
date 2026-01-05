<?php

namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Usuario;
use App\Models\Rol;
use App\Models\Proyecto;
use App\Models\Tarea;
use App\Models\LogActividad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class UsuarioTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function puede_crear_usuario_con_datos_validos()
    {
        $usuario = Usuario::create([
            'nombre_completo' => 'Juan Pérez',
            'email' => 'juan@example.com',
            'contraseña' => bcrypt('password123'),
            'telefono' => '987654321',
            'estado' => true,
            'es_administrador' => false,
        ]);

        $this->assertInstanceOf(Usuario::class, $usuario);
        $this->assertEquals('Juan Pérez', $usuario->nombre_completo);
        $this->assertEquals('juan@example.com', $usuario->email);
        $this->assertTrue($usuario->estado);
        $this->assertFalse($usuario->es_administrador);
    }

    #[Test]
    public function usa_tabla_personalizada_usuarios()
    {
        $usuario = new Usuario();
        $this->assertEquals('usuarios', $usuario->getTable());
    }

    #[Test]
    public function usa_timestamps_personalizados()
    {
        $this->assertEquals('fecha_creacion', Usuario::CREATED_AT);
        $this->assertEquals('fecha_actualizacion', Usuario::UPDATED_AT);
    }

    #[Test]
    public function oculta_campo_contraseña()
    {
        $usuario = Usuario::factory()->create([
            'contraseña' => bcrypt('password123'),
        ]);

        $array = $usuario->toArray();
        $this->assertArrayNotHasKey('contraseña', $array);
    }

    #[Test]
    public function metodo_get_auth_password_retorna_contraseña()
    {
        $password = bcrypt('password123');
        $usuario = Usuario::factory()->create([
            'contraseña' => $password,
        ]);

        $this->assertEquals($password, $usuario->getAuthPassword());
    }

    #[Test]
    public function puede_asociarse_con_roles()
    {
        $usuario = Usuario::factory()->create();
        $rol = Rol::factory()->create(['nombre' => 'editor']);

        $usuario->roles()->attach($rol);

        $this->assertTrue($usuario->roles->contains($rol));
        $this->assertCount(1, $usuario->roles);
    }

    #[Test]
    public function metodo_tiene_rol_funciona_correctamente()
    {
        $usuario = Usuario::factory()->create();
        $rol = Rol::factory()->create(['nombre' => 'editor']);

        // Sin rol
        $this->assertFalse($usuario->tieneRol('editor'));

        // Con rol
        $usuario->roles()->attach($rol);
        $this->assertTrue($usuario->tieneRol('editor'));
        $this->assertFalse($usuario->tieneRol('admin'));
    }

    #[Test]
    public function metodo_es_administrador_funciona_correctamente()
    {
        $usuarioNormal = Usuario::factory()->create(['es_administrador' => false]);
        $usuarioAdmin = Usuario::factory()->create(['es_administrador' => true]);

        $this->assertFalse($usuarioNormal->esAdministrador());
        $this->assertTrue($usuarioAdmin->esAdministrador());
    }

    #[Test]
    public function puede_asociarse_con_proyectos()
    {
        $usuario = Usuario::factory()->create();
        $proyecto = Proyecto::factory()->create();

        $usuario->proyectos()->attach($proyecto);

        $this->assertTrue($usuario->proyectos->contains($proyecto));
        $this->assertCount(1, $usuario->proyectos);
    }

    #[Test]
    public function puede_tener_tareas_asignadas()
    {
        $usuario = Usuario::factory()->create();
        $proyecto = Proyecto::factory()->create();
        $tarea = Tarea::factory()->create([
            'usuario_id' => $usuario->id,
            'proyecto_id' => $proyecto->id
        ]);

        $this->assertTrue($usuario->tareas->contains($tarea));
        $this->assertCount(1, $usuario->tareas);
    }

    #[Test]
    public function validacion_campos_fillable()
    {
        $usuario = new Usuario();
        $fillable = $usuario->getFillable();

        $expectedFillable = [
            'nombre_completo',
            'email',
            'contraseña',
            'telefono',
            'estado',
            'es_administrador',
        ];

        $this->assertEquals($expectedFillable, $fillable);
    }

    #[Test]
    public function validacion_campos_hidden()
    {
        $usuario = new Usuario();
        $hidden = $usuario->getHidden();

        $this->assertContains('contraseña', $hidden);
    }
}