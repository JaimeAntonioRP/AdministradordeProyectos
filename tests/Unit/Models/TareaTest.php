namespace Tests\Unit\Models;

use Tests\TestCase;
use App\Models\Tarea;
use App\Models\Proyecto;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class TareaTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function puede_crear_tarea_con_datos_validos()
    {
        $proyecto = Proyecto::factory()->create();
        $usuario = Usuario::factory()->create();

        $tarea = Tarea::create([
            'titulo' => 'Tarea de Prueba',
            'descripcion' => 'Descripción de la tarea de prueba',
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-01-31',
            'estado' => 'por hacer',
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $usuario->id,
        ]);

        $this->assertInstanceOf(Tarea::class, $tarea);
        $this->assertEquals('Tarea de Prueba', $tarea->titulo);
        $this->assertEquals('por hacer', $tarea->estado);
    }

    #[Test]
    public function pertenece_a_un_proyecto()
    {
        $proyecto = Proyecto::factory()->create(['titulo' => 'Proyecto Test']);
        $usuario = Usuario::factory()->create();
        
        $tarea = Tarea::factory()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $usuario->id
        ]);

        $this->assertInstanceOf(Proyecto::class, $tarea->proyecto);
        $this->assertEquals($proyecto->id, $tarea->proyecto->id);
        $this->assertEquals('Proyecto Test', $tarea->proyecto->titulo);
    }

    #[Test]
    public function pertenece_a_un_usuario()
    {
        $proyecto = Proyecto::factory()->create();
        $usuario = Usuario::factory()->create(['nombre_completo' => 'Juan Pérez']);
        
        $tarea = Tarea::factory()->create([
            'proyecto_id' => $proyecto->id,
            'usuario_id' => $usuario->id
        ]);

        $this->assertInstanceOf(Usuario::class, $tarea->usuario);
        $this->assertEquals($usuario->id, $tarea->usuario->id);
        $this->assertEquals('Juan Pérez', $tarea->usuario->nombre_completo);
    }
}
