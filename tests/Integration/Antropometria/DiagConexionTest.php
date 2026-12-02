<?php
namespace Tests\Integration\Antropometria;

use GrupoProyecto\SisBiomec\modelo\Marca;
use GrupoProyecto\SisBiomec\modelo\MedicionAntropometrica;
use PHPUnit\Framework\TestCase;

class DiagConexionTest extends TestCase
{
    private function extraerPdo($obj): ?\PDO
    {
        $ref = new \ReflectionObject($obj);
        while ($ref && !$ref->hasProperty('pdo')) {
            $ref = $ref->getParentClass();
        }
        if (!$ref) return null;

        $p = $ref->getProperty('pdo');
        $p->setAccessible(true);
        $v = $p->getValue($obj);
        return $v instanceof \PDO ? $v : null;
    }

    public function test_env_cargado(): void
    {
        $this->assertArrayHasKey('DB_HOST', $_ENV, 'FALLA: $_ENV[DB_HOST] no está definido');
        $this->assertArrayHasKey('DB_NAME_NATACION', $_ENV, 'FALLA: $_ENV[DB_NAME_NATACION] no está definido');
        $this->assertArrayHasKey('DB_NAME_SEGURIDAD', $_ENV, 'FALLA: $_ENV[DB_NAME_SEGURIDAD] no está definido');
        $this->assertNotEmpty($_ENV['DB_HOST'], 'FALLA: $_ENV[DB_HOST] está vacío');
    }

    public function test_marca_tiene_pdo(): void
    {
        $pdo = $this->extraerPdo(new Marca());
        $this->assertInstanceOf(\PDO::class, $pdo, 'FALLA: Marca::$pdo es NULL');
    }

    public function test_medicion_tiene_pdo(): void
    {
        $pdo = $this->extraerPdo(new MedicionAntropometrica());
        $this->assertInstanceOf(
            \PDO::class,
            $pdo,
            'FALLA: MedicionAntropometrica::$pdo es NULL — causa del beginTransaction() on null'
        );
    }
}