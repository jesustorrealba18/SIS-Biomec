<?php

namespace Tests\Smoke\Lesiones;

use GrupoProyecto\SisBiomec\modelo\Lesion;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;

class LesionesSmokeTest extends TestCase
{
    private static $idLesionCreada = null;
    private ?\PDO $pdo = null;
    private int $idAtletaTest = 0;
    private bool $atletaTemporalCreado = false;
    private bool $categoriaTemporalCreada = false;
    private int $idCategoriaTemp = 0;
    private array $datosPrueba = [];

    private function conectarBdTest(): \PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $db   = $_ENV['DB_NAME_NATACION'] ?? 'sis_natacion_test';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $pdo = new \PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        return $pdo;
    }

    protected function setUp(): void
    {
        self::$idLesionCreada = null;
        $this->pdo = $this->conectarBdTest();

        // Buscar un atleta activo en sis_natacion_test o crear uno temporal
        $idExistente = $this->pdo->query("SELECT id_atleta FROM atletas WHERE estado = 'Activo' LIMIT 1")->fetchColumn();

        if ($idExistente) {
            $this->idAtletaTest = (int)$idExistente;
        } else {
            $idCat = $this->pdo->query("SELECT id_categoria FROM categorias_feveda LIMIT 1")->fetchColumn();
            if (!$idCat) {
                $this->pdo->exec("INSERT INTO categorias_feveda (nombre, edad_minima, edad_maxima, activa) VALUES ('Cat Smoke Lesion', 8, 99, 1)");
                $this->idCategoriaTemp = (int)$this->pdo->lastInsertId();
                $this->categoriaTemporalCreada = true;
                $idCat = $this->idCategoriaTemp;
            }

            $ced = 'V-' . random_int(80000000, 99999999);
            $stmt = $this->pdo->prepare("
                INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
                VALUES (?, 'Atleta', 'Smoke Lesion', '2007-04-12', 'M', 'smoke.lesion@test.com', '04140000005', 'Piscina Bolivariana', 'Activo', ?)
            ");
            $stmt->execute([$ced, (int)$idCat]);
            $this->idAtletaTest = (int)$this->pdo->lastInsertId();
            $this->atletaTemporalCreado = true;
        }

        $this->datosPrueba = [
            'id_atleta'            => $this->idAtletaTest,
            'fecha_inicio'         => date('Y-m-d', strtotime('-3 days')),
            'fecha_estimada_recup' => date('Y-m-d', strtotime('+14 days')),
            'zona_anatomica'       => 'Hombro',
            'lado'                 => 'Izquierdo',
            'tipo'                 => 'Sobreuso',
            'nivel_molestia'       => '6',
            'gravedad_clinica'     => 'Moderada',
            'diagnostico'          => 'Tendinopatía del supraespinoso por sobrecarga de entrenamiento.',
            'tratamiento'          => 'Fisioterapia 3 veces por semana y ajuste de volumen.',
            'profesional'          => 'Dr. Juan Perez',
            'observaciones'        => 'Prueba de humo automatizada SGRD'
        ];
    }

    #[TestDox('CP-HUM-LES-01.01: Flujo CRUD completo del módulo de Lesiones')]
    public function test_CP_HUM_LES_01_01_flujo_crud_completo(): void
    {
        // 1. CREATE
        $lesion = new Lesion();
        $creado = $lesion->registrarLesion($this->datosPrueba);

        if ($creado === false) {
            $errores = $lesion->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertIsArray($creado, 'FALLO en CREATE: se esperaba array con id_lesion.');
        $this->assertTrue($creado['exito'] ?? false, 'FALLO en CREATE: exito=false.');
        self::$idLesionCreada = (int)$creado['id_lesion'];
        $this->assertGreaterThan(0, self::$idLesionCreada, 'FALLO: ID de lesión inválido.');

        // 2. READ
        $lesionLeida = new Lesion();
        $detalle = $lesionLeida->obtenerDetallePorId(self::$idLesionCreada);

        $this->assertNotNull($detalle, 'FALLO en READ: no se encontró la lesión recién creada.');
        $this->assertSame('Sobreuso',   $detalle['tipo'],             'FALLO en READ: tipo no coincide.');
        $this->assertSame('Hombro',     $detalle['zona_anatomica'],   'FALLO en READ: zona no coincide.');
        $this->assertEquals(6, (int)$detalle['nivel_molestia'],       'FALLO en READ: molestia no coincide.');
        $this->assertSame('Moderada',   $detalle['gravedad_clinica'], 'FALLO en READ: gravedad no coincide.');
        $this->assertSame('Activa',     $detalle['estado'],           'FALLO en READ: estado inicial no es Activa.');

        // 3. UPDATE
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_lesion']        = self::$idLesionCreada;
        $datosActualizacion['nivel_molestia']   = '3';
        $datosActualizacion['gravedad_clinica'] = 'Leve';
        $datosActualizacion['estado']           = 'EnRehabilitacion';
        $datosActualizacion['diagnostico']      = 'Tendinopatía del supraespinoso en fase de recuperación.';

        $lesionActualizar = new Lesion();
        $actualizado = $lesionActualizar->actualizarLesion($datosActualizacion, self::$idLesionCreada);

        if ($actualizado === false) {
            $errores = $lesionActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: no se pudo actualizar la lesión.');

        $lesionVerificar = new Lesion();
        $detalleActualizado = $lesionVerificar->obtenerDetallePorId(self::$idLesionCreada);
        $this->assertEquals(3, (int)$detalleActualizado['nivel_molestia'], 'FALLO en UPDATE: molestia no se modificó.');
        $this->assertSame('Leve', $detalleActualizado['gravedad_clinica'], 'FALLO en UPDATE: gravedad no se modificó.');
        $this->assertSame('EnRehabilitacion', $detalleActualizado['estado'], 'FALLO en UPDATE: estado no se modificó.');

        // 4. DELETE (Borrado lógico)
        $lesionEliminar = new Lesion();
        $eliminado = $lesionEliminar->eliminarLesionLogicamente(
            self::$idLesionCreada,
            'Prueba de humo: limpieza de datos'
        );
        $this->assertTrue($eliminado, 'FALLO en DELETE: no se pudo anular la lesión.');

        $lesionVerificarBorrado = new Lesion();
        $detalleBorrado = $lesionVerificarBorrado->obtenerDetallePorId(self::$idLesionCreada);
        $this->assertEquals(0, (int)$detalleBorrado['activo'], 'FALLO en DELETE: la lesión sigue activa.');
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            try {
                if (self::$idLesionCreada) {
                    $this->pdo->exec("DELETE FROM alertas_biologicas WHERE modulo_origen = 'LESIONES' AND id_registro_origen = " . (int)self::$idLesionCreada);
                    $this->pdo->exec("DELETE FROM lesiones WHERE id_lesion = " . (int)self::$idLesionCreada);
                }
                if ($this->atletaTemporalCreado && $this->idAtletaTest > 0) {
                    $this->pdo->exec("DELETE FROM atletas WHERE id_atleta = " . (int)$this->idAtletaTest);
                }
                if ($this->categoriaTemporalCreada && $this->idCategoriaTemp > 0) {
                    $this->pdo->exec("DELETE FROM categorias_feveda WHERE id_categoria = " . (int)$this->idCategoriaTemp);
                }
            } catch (\Throwable $e) {
                // Limpieza silenciosa
            }
        }
    }
}
/*
namespace Tests\Smoke\Lesiones;

use GrupoProyecto\SisBiomec\modelo\Lesion;
use PHPUnit\Framework\TestCase;

class LesionesSmokeTest extends TestCase
{
    private static $idLesionCreada = null;
    private $datosPrueba = [];

    protected function setUp(): void
    {
        // Fechas dinámicas: fecha_inicio debe ser <= hoy; fecha_estimada >= fecha_inicio.
        $this->datosPrueba = [
            'id_atleta'            => 9, // Ajustar si el atleta 9 no existe en la BD local
            'fecha_inicio'         => date('Y-m-d', strtotime('-3 days')),
            'fecha_estimada_recup' => date('Y-m-d', strtotime('+14 days')),
            'zona_anatomica'       => 'Hombro',
            'lado'                 => 'Izquierdo',
            'tipo'                 => 'Sobreuso',
            'nivel_molestia'       => '6',          // 4-7 → Moderada (biyección)
            'gravedad_clinica'     => 'Moderada',
            'diagnostico'          => 'Tendinopatía del supraespinoso por sobrecarga de entrenamiento.',
            'tratamiento'          => 'Fisioterapia 3 veces por semana y ajuste de volumen.',
            'profesional'          => 'Dr. Juan Perez',
            'observaciones'        => 'Prueba de humo automatizada SGRD'
        ];
    }

    public function test_CP_HUM_LES_01_01_flujo_crud_completo(): void
    {
        // ==========================================
        // 1. CREATE (Registrar)
        // ==========================================
        $lesion = new Lesion();
        $creado = $lesion->registrarLesion($this->datosPrueba);

        if ($creado === false) {
            $errores = $lesion->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertIsArray($creado, 'FALLO en CREATE: se esperaba array con id_lesion.');
        $this->assertTrue($creado['exito'] ?? false, 'FALLO en CREATE: exito=false.');
        self::$idLesionCreada = (int)$creado['id_lesion'];
        $this->assertGreaterThan(0, self::$idLesionCreada, 'FALLO: ID de lesión inválido.');

        // ==========================================
        // 2. READ (Leer / Consultar)
        // ==========================================
        $lesionLeida = new Lesion();
        $detalle = $lesionLeida->obtenerDetallePorId(self::$idLesionCreada);

        $this->assertNotNull($detalle, 'FALLO en READ: no se encontró la lesión recién creada.');
        $this->assertSame('Sobreuso',  $detalle['tipo'],            'FALLO en READ: tipo no coincide.');
        $this->assertSame('Hombro',    $detalle['zona_anatomica'],  'FALLO en READ: zona no coincide.');
        $this->assertEquals(6, (int)$detalle['nivel_molestia'],     'FALLO en READ: molestia no coincide.');
        $this->assertSame('Moderada',  $detalle['gravedad_clinica'],'FALLO en READ: gravedad no coincide.');
        $this->assertSame('Activa',    $detalle['estado'],          'FALLO en READ: estado inicial no es Activa.');

        // ==========================================
        // 3. UPDATE (Actualizar)
        // ==========================================
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_lesion']      = self::$idLesionCreada;
        $datosActualizacion['nivel_molestia'] = '3';                  // 1-3 → Leve (biyección)
        $datosActualizacion['gravedad_clinica']= 'Leve';
        $datosActualizacion['estado']         = 'EnRehabilitacion';
        $datosActualizacion['diagnostico']    = 'Tendinopatía del supraespinoso en fase de recuperación.';

        $lesionActualizar = new Lesion();
        $actualizado = $lesionActualizar->actualizarLesion($datosActualizacion, self::$idLesionCreada);

        if ($actualizado === false) {
            $errores = $lesionActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: no se pudo actualizar la lesión.');

        $lesionVerificar = new Lesion();
        $detalleActualizado = $lesionVerificar->obtenerDetallePorId(self::$idLesionCreada);
        $this->assertEquals(3, (int)$detalleActualizado['nivel_molestia'], 'FALLO en UPDATE: molestia no se modificó.');
        $this->assertSame('Leve', $detalleActualizado['gravedad_clinica'], 'FALLO en UPDATE: gravedad no se modificó.');
        $this->assertSame('EnRehabilitacion', $detalleActualizado['estado'], 'FALLO en UPDATE: estado no se modificó.');

        // ==========================================
        // 4. DELETE (Borrado lógico / Anulación)
        // ==========================================
        $lesionEliminar = new Lesion();
        $eliminado = $lesionEliminar->eliminarLesionLogicamente(
            self::$idLesionCreada,
            'Prueba de humo: limpieza de datos'
        );
        $this->assertTrue($eliminado, 'FALLO en DELETE: no se pudo anular la lesión.');

        $lesionVerificarBorrado = new Lesion();
        $detalleBorrado = $lesionVerificarBorrado->obtenerDetallePorId(self::$idLesionCreada);
        $this->assertEquals(0, (int)$detalleBorrado['activo'], 'FALLO en DELETE: la lesión sigue activa.');
    }

    protected function tearDown(): void
    {
        // Limpieza física por si el test falla a mitad de camino.
        if (self::$idLesionCreada) {
            try {
                $pdo = new \PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                $pdo->exec("DELETE FROM alertas_biologicas WHERE modulo_origen = 'LESIONES' AND id_registro_origen = " . (int)self::$idLesionCreada);
                $pdo->exec("DELETE FROM lesiones WHERE id_lesion = " . (int)self::$idLesionCreada);
            } catch (\Exception $e) {
                // Silencioso — solo limpieza
            }
        }
    }
}*/