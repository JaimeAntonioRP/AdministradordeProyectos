<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use App\Models\Usuario;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Configuraciones adicionales para tests
        $this->withoutVite();
        
        // Deshabilitar verificación CSRF para tests
        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
        ]);
    }

    /**
     * Crear un usuario autenticado para tests
     */
    protected function createAuthenticatedUser($attributes = [])
    {
        $user = Usuario::factory()->create($attributes);
        $this->actingAs($user);
        return $user;
    }

    /**
     * Crear un administrador autenticado para tests
     */
    protected function createAuthenticatedAdmin($attributes = [])
    {
        return $this->createAuthenticatedUser(
            array_merge(['es_administrador' => true], $attributes)
        );
    }

    /**
     * Assert que un modelo fue creado en la base de datos
     */
    protected function assertModelExists($model)
    {
        $this->assertDatabaseHas($model->getTable(), [
            $model->getKeyName() => $model->getKey()
        ]);
    }

    /**
     * Assert que un modelo no existe en la base de datos
     */
    protected function assertModelMissing($model)
    {
        $this->assertDatabaseMissing($model->getTable(), [
            $model->getKeyName() => $model->getKey()
        ]);
    }

    /**
     * Crear datos de prueba básicos para tests
     */
    protected function seedBasicData()
    {
        // Crear roles básicos
        \App\Models\Rol::factory()->create(['nombre' => 'administrador']);
        \App\Models\Rol::factory()->create(['nombre' => 'editor']);
        \App\Models\Rol::factory()->create(['nombre' => 'visualizador']);
        
        // Crear usuarios básicos
        $admin = Usuario::factory()->create([
            'es_administrador' => true,
            'email' => 'admin@test.com'
        ]);
        
        $user = Usuario::factory()->create([
            'es_administrador' => false,
            'email' => 'user@test.com'
        ]);
        
        return compact('admin', 'user');
    }
}

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

        return $app;
    }
}