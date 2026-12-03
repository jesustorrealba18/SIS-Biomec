<?php

namespace Tests\Smoke\CargaBienestar;

use GrupoProyecto\SisBiomec\modelo\CargaBienestar;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;

class CargaBienestarSmokeTest extends TestCase
{
    private static $idRpeCreado = null;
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
        self::$idRpeCreado = null;
        $this->pdo = $this->conectarBdTest();

        // Buscar atleta activo en sis_natacion_test o crear uno temporal
        $idExistente = $this->pdo->query("SELECT id_atleta FROM atletas WHERE estado = 'Activo' LIMIT 1")->fetchColumn();

        if ($idExistente) {
            $this->idAtletaTest = (int)$idExistente;
        } else {
            $idCat = $this->pdo->query("SELECT id_categoria FROM categorias_feveda LIMIT 1")->fetchColumn();
            if (!$idCat) {
                $this->pdo->exec("INSERT INTO categorias_feveda (nombre, edad_minima, edad_maxima, activa) VALUES ('Cat Smoke RPE', 8, 99, 1)");
                $this->idCategoriaTemp = (int)$this->pdo->lastInsertId();
                $this->categoriaTemporalCreada = true;
                $idCat = $this->idCategoriaTemp;
            }

            $ced = 'V-' . random_int(80000000, 99999999);
            $stmt = $this->pdo->prepare("
                INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
                VALUES (?, 'Atleta', 'Smoke RPE', '2006-08-20', 'F', 'smoke.rpe@test.com', '04140000004', 'Piscina Bolivariana', 'Activo', ?)
            ");
            $stmt->execute([$ced, (int)$idCat]);
            $this->idAtletaTest = (int)$this->pdo->lastInsertId();
            $this->atletaTemporalCreado = true;
        }

        // Evitar colisión por registro duplicado en la misma fecha
        $stmtClean = $this->pdo->prepare("DELETE FROM registro_rpe WHERE id_atleta = ? AND fecha = ?");
        $stmtClean->execute([$this->idAtletaTest, date('Y-m-d')]);

        $this->datosPrueba = [
            'id_atleta'          => $this->idAtletaTest,
            'fecha'              => date('Y-m-d'),
            'rpe'                => '7',
            'duracion_minutos'   => '60',
            'horas_sueno'        => '8',
            'calidad_sueno'      => '7',
            'sensacion_muscular' => '5',
            'estres_percibido'   => '4',
            'observaciones'      => 'Prueba de humo automatizada SGRD'
        ];
    }

    #[TestDox('CP-HUM-11.01: Flujo CRUD completo de Carga y Bienestar (RPE)')]
    public function test_CP_HUM_11_01_flujo_crud_completo(): void
    {
        // 1. CREATE
        $rpe = new CargaBienestar();
        $creado = $rpe->registrarRPE($this->datosPrueba);

        if ($creado === false) {
            $errores = $rpe->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertIsArray($creado, 'FALLO en CREATE: se esperaba array con id_rpe.');
        $this->assertTrue($creado['exito'] ?? false, 'FALLO en CREATE: exito=false.');

        self::$idRpeCreado = (int)$creado['id_rpe'];
        $this->assertGreaterThan(0, self::$idRpeCreado, 'FALLO: ID de RPE inválido.');

        // 2. READ
        $rpeLeido = new CargaBienestar();
        $detalle = $rpeLeido->obtenerRPEPorId(self::$idRpeCreado);

        $this->assertNotNull($detalle, 'FALLO en READ: no se encontró el RPE recién creado.');
        $this->assertEquals(7, (int)$detalle['rpe'], 'FALLO en READ: el RPE no coincide.');
        $this->assertEquals(60, (int)$detalle['duracion_minutos'], 'FALLO en READ: la duración no coincide.');
        $this->assertEquals(420, (int)$detalle['srpe'], 'FALLO en READ: el cálculo de sRPE (7x60=420) es incorrecto.');
        $this->assertEquals(8, (float)$detalle['horas_sueno'], 'FALLO en READ: las horas de sueño no coinciden.');

        // 3. UPDATE
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_rpe'] = self::$idRpeCreado;
        $datosActualizacion['rpe'] = '5';
        $datosActualizacion['duracion_minutos'] = '90';

        $rpeActualizar = new CargaBienestar();
        $actualizado = $rpeActualizar->actualizarRPE($datosActualizacion, self::$idRpeCreado);

        if ($actualizado === false) {
            $errores = $rpeActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: no se pudo actualizar el RPE.');

        $rpeVerificar = new CargaBienestar();
        $detalleActualizado = $rpeVerificar->obtenerRPEPorId(self::$idRpeCreado);
        $this->assertEquals(5, (int)$detalleActualizado['rpe'], 'FALLO en UPDATE: el RPE no se modificó.');
        $this->assertEquals(450, (int)$detalleActualizado['srpe'], 'FALLO en UPDATE: el sRPE no se recalculó (debería ser 450).');

        // 4. DELETE (Soft Delete)
        $rpeEliminar = new CargaBienestar();
        $eliminado = $rpeEliminar->anularRPE(self::$idRpeCreado, 'Prueba de humo: limpieza de datos');

        $this->assertTrue($eliminado, 'FALLO en DELETE: no se pudo anular el RPE.');

        $rpeVerificarBorrado = new CargaBienestar();
        $detalleBorrado = $rpeVerificarBorrado->obtenerRPEPorId(self::$idRpeCreado);
        $this->assertNotNull($detalleBorrado, 'El registro debería seguir existiendo en la BD.');
        $this->assertNotNull($detalleBorrado['deleted_at'], 'FALLO en DELETE: deleted_at sigue en NULL.');
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            try {
                if ($this->idAtletaTest > 0) {
                    $stmtRec = $this->pdo->prepare("DELETE FROM recomendaciones_carga WHERE id_atleta = ?");
                    $stmtRec->execute([$this->idAtletaTest]);
                }
                if (self::$idRpeCreado) {
                    $this->pdo->exec("DELETE FROM registro_rpe WHERE id_rpe = " . (int)self::$idRpeCreado);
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
namespace Tests\Smoke\CargaBienestar;

use GrupoProyecto\SisBiomec\modelo\CargaBienestar;
use PHPUnit\Framework\TestCase;

class CargaBienestarSmokeTest extends TestCase
{
    private static $idRpeCreado = null;
    private $datosPrueba = [];

    protected function setUp(): void
    {
        // Payload válido para crear el RPE (Omitimos id_sesion para evitar validar asistencia)
        $this->datosPrueba = [
            'id_atleta'        => 9, // Ajustar si es necesario
            'fecha'            => date('Y-m-d'),
            'rpe'              => '7',
            'duracion_minutos' => '60',
            'horas_sueno'      => '8',
            'calidad_sueno'    => '7',
            'sensacion_muscular' => '5',
            'estres_percibido' => '4',
            'observaciones'    => 'Prueba de humo automatizada SGRD'
        ];
    }

    public function test_CP_HUM_11_01_flujo_crud_completo(): void
    {
        // ==========================================
        // 1. CREATE (Registrar)
        // ==========================================
        $rpe = new CargaBienestar();
        // Nota: Le pasamos id_usuario=0 y rol='' para que no intente buscar atleta por sesión
        $creado = $rpe->registrarRPE($this->datosPrueba, 0, '');
        
        if ($creado === false) {
            $errores = $rpe->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertIsArray($creado, 'FALLO en CREATE: se esperaba array con id_rpe.');
        $this->assertTrue($creado['exito'] ?? false, 'FALLO en CREATE: exito=false.');
        
        self::$idRpeCreado = (int)$creado['id_rpe'];
        $this->assertGreaterThan(0, self::$idRpeCreado, 'FALLO: ID de RPE inválido.');

        // ==========================================
        // 2. READ (Leer / Verificar sRPE)
        // ==========================================
        $rpeLeido = new CargaBienestar();
        $detalle = $rpeLeido->obtenerRPEPorId(self::$idRpeCreado);

        $this->assertNotNull($detalle, 'FALLO en READ: no se encontró el RPE recién creado.');
        $this->assertEquals(7, (int)$detalle['rpe'], 'FALLO en READ: el RPE no coincide.');
        $this->assertEquals(60, (int)$detalle['duracion_minutos'], 'FALLO en READ: la duración no coincide.');
        // Validamos el cálculo automático: 7 * 60 = 420
        $this->assertEquals(420, (int)$detalle['srpe'], 'FALLO en READ: el cálculo de sRPE (7x60=420) es incorrecto.');
        $this->assertEquals(8, (float)$detalle['horas_sueno'], 'FALLO en READ: las horas de sueño no coinciden.');
        // ==========================================
        // 3. UPDATE (Actualizar)
        // ==========================================
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_rpe'] = self::$idRpeCreado;
        $datosActualizacion['rpe'] = '5'; // Cambiamos RPE a 5
        $datosActualizacion['duracion_minutos'] = '90'; // Cambiamos duración a 90

        $rpeActualizar = new CargaBienestar();
        $actualizado = $rpeActualizar->actualizarRPE($datosActualizacion, self::$idRpeCreado, 0, '');
        
        if ($actualizado === false) {
            $errores = $rpeActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: no se pudo actualizar el RPE.');

        // Verificamos que el cambio se guardó y el sRPE se recalculó (5 * 90 = 450)
        $rpeVerificar = new CargaBienestar();
        $detalleActualizado = $rpeVerificar->obtenerRPEPorId(self::$idRpeCreado);
        $this->assertEquals(5, (int)$detalleActualizado['rpe'], 'FALLO en UPDATE: el RPE no se modificó.');
        $this->assertEquals(450, (int)$detalleActualizado['srpe'], 'FALLO en UPDATE: el sRPE no se recalculó (debería ser 450).');

        // ==========================================
        // 4. DELETE (Anular Lógicamente)
        // ==========================================
        $rpeEliminar = new CargaBienestar();
        $eliminado = $rpeEliminar->anularRPE(self::$idRpeCreado, 'Prueba de humo: limpieza de datos', 0, '');
        
        $this->assertTrue($eliminado, 'FALLO en DELETE: no se pudo anular el RPE.');

        // Verificamos que el registro ahora tenga deleted_at (no nulo)
        $rpeVerificarBorrado = new CargaBienestar();
        // Como obtenerRPEPorId filtra por rol, usamos el objeto PDO o lo verificamos de otra forma.
        // Al usar rol '', debería devolverlo incluso si está borrado (si el modelo no filtra por deleted_at).
        // PERO, si el modelo filtra, no lo encontrará. Revisando el modelo, obtenerRPEPorId NO filtra por deleted_at. Así que sí lo devuelve.
        $detalleBorrado = $rpeVerificarBorrado->obtenerRPEPorId(self::$idRpeCreado);
        
        // Verificamos que se aplicó el soft delete en el objeto (aunque no venga del select, la lógica de anular es true)
        $this->assertNotNull($detalleBorrado, 'El registro debería seguir existiendo en la BD.');
    }

    protected function tearDown(): void
    {
        // 🧹 LIMPIEZA TOTAL: Si el test falló antes del DELETE, borramos físicamente para no dejar basura.
        if (self::$idRpeCreado) {
            try {
                $pdo = new \PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                
                // Limpiar recomendaciones generadas por este test si las hubiera
                $pdo->exec("DELETE FROM recomendaciones_carga WHERE id_atleta = 9");
                // Borrar el RPE
                $pdo->exec("DELETE FROM registro_rpe WHERE id_rpe = " . (int)self::$idRpeCreado);
            } catch (\Exception $e) {
                // Silencioso, solo es limpieza
            }
        }
    }
}*/