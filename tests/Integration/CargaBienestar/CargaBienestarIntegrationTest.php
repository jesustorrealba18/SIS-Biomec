<?php

namespace Tests\Integration\CargaBienestar;

use GrupoProyecto\SisBiomec\modelo\CargaBienestar;
use GrupoProyecto\SisBiomec\modelo\Conexion;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas de Integración (BD) — Módulo Carga y Bienestar (RPE) (RF-11)
 * Verifican efectos transaccionales, recomendaciones automáticas y reglas de BD.
 */
class CargaBienestarIntegrationTest extends TestCase
{
    private static \PDO $pdo;
    private static int $idAtleta;
    private array $idsRpeCreados = [];

    public static function setUpBeforeClass(): void
    {
        // Reutilizar la misma conexión PDO de Conexion (sis_natacion_test)
        $modeloBase = new CargaBienestar();
        $ref = new \ReflectionClass(Conexion::class);
        $prop = $ref->getProperty('pdo');
        if (PHP_VERSION_ID < 80100) {
            $prop->setAccessible(true);
        }
        self::$pdo = $prop->getValue($modeloBase);

        // Obtener un atleta activo real existente en sis_natacion_test para cumplir fk_rpe_atleta
        $stmt = self::$pdo->query(
            "SELECT id_atleta FROM atletas WHERE estado = 'Activo' ORDER BY id_atleta ASC LIMIT 1"
        );
        $idAtleta = (int)$stmt->fetchColumn();

        if ($idAtleta <= 0) {
            $stmt = self::$pdo->query("SELECT id_atleta FROM atletas ORDER BY id_atleta ASC LIMIT 1");
            $idAtleta = (int)$stmt->fetchColumn();
        }

        if ($idAtleta <= 0) {
            self::fail('No existen atletas en sis_natacion_test para ejecutar las pruebas de Carga y Bienestar.');
        }

        self::$idAtleta = $idAtleta;
    }

    protected function setUp(): void
    {
        $this->idsRpeCreados = [];
        $idAtleta = self::$idAtleta;

        // Limpieza preventiva para que los tests no interfieran entre sí
        self::$pdo->exec("DELETE FROM recomendaciones_carga WHERE id_atleta = {$idAtleta}");
        self::$pdo->exec("DELETE FROM registro_rpe WHERE id_atleta = {$idAtleta}");
    }

    protected function tearDown(): void
    {
        $idAtleta = self::$idAtleta;
        try {
            self::$pdo->exec("DELETE FROM recomendaciones_carga WHERE id_atleta = {$idAtleta}");
            foreach ($this->idsRpeCreados as $id) {
                self::$pdo->exec("DELETE FROM registro_rpe WHERE id_rpe = " . (int)$id);
            }
        } catch (\Throwable $e) {
            // Limpieza silenciosa
        }
    }

    private function payloadValido(array $overrides = []): array
    {
        return array_merge([
            'id_atleta'          => self::$idAtleta,
            'fecha'              => date('Y-m-d'),
            'rpe'                => '5',
            'duracion_minutos'   => '60',
            'horas_sueno'        => '8',
            'calidad_sueno'      => '7',
            'sensacion_muscular' => '5',
            'estres_percibido'   => '4',
            'observaciones'      => 'Test integración SGRD'
        ], $overrides);
    }

    private function registrarRPE(array $overrides = []): int
    {
        $modelo = new CargaBienestar();
        $resultado = $modelo->registrarRPE($this->payloadValido($overrides), 0, '');
        $this->assertIsArray(
            $resultado,
            'Fallo registrar RPE base: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );
        $id = (int)$resultado['id_rpe'];
        $this->idsRpeCreados[] = $id;
        return $id;
    }

    // ==================================================================
    // CP-INT-11.01 — Generación de recomendación por sobrecarga (>600 sRPE)
    // ==================================================================
    public function testRegistrarCargaAltaGeneraRecomendacion_CP_INT_11_01(): void
    {
        // RPE=10 y 70 min = 700 sRPE (supera el umbral de 600)
        $this->registrarRPE(['rpe' => '10', 'duracion_minutos' => '70']);

        $stmt = self::$pdo->prepare(
            "SELECT COUNT(*) FROM recomendaciones_carga 
             WHERE id_atleta = :id_atleta AND tipo = 'SOBRECARGA'"
        );
        $stmt->execute([':id_atleta' => self::$idAtleta]);
        $this->assertEquals(1, (int)$stmt->fetchColumn(), 'Debe haberse generado 1 recomendación de SOBRECARGA.');
    }

    // ==================================================================
    // CP-INT-11.02 — Inconsistencia biológica (RPE=1 el mismo día de un PB)
    // ==================================================================
    /* public function testInconsistenciaBiologicaSeDetecta_CP_INT_11_02(): void
    {
        $idAtleta = self::$idAtleta;

        // 1. Insertamos una marca "PB" para el atleta en la fecha de hoy
        self::$pdo->exec(
            "INSERT INTO marcas (id_atleta, fecha, es_pb, estilo, distancia_m, tiempo_final_seg) 
             VALUES ({$idAtleta}, CURDATE(), 1, 'Libre', 100, 55.00)"
        );
        $idMarca = (int)self::$pdo->lastInsertId();

        try {
            // 2. Registramos un RPE de 1 (reposo) para el mismo día
            $this->registrarRPE(['rpe' => '1', 'fecha' => date('Y-m-d')]);

            // 3. Verificamos que el modelo lo detecte como inconsistencia
            $modelo = new CargaBienestar();
            $inconsistencias = $modelo->listarInconsistencias();

            $this->assertNotEmpty($inconsistencias, 'Debería detectarse al menos una inconsistencia.');
            $this->assertEquals(1, (int)$inconsistencias[0]['rpe'], 'El RPE del registro inconsistente debe ser 1.');
            $this->assertArrayHasKey('nombre_atleta', $inconsistencias[0], 'La inconsistencia debe incluir el nombre del atleta.');
        } finally {
            // Limpiamos la marca creada
            self::$pdo->exec("DELETE FROM marcas WHERE id_marca = {$idMarca}");
        }
    } */

        // ==================================================================
    // CP-INT-11.02 — Inconsistencia biológica (RPE=1 el mismo día de un PB)
    // ==================================================================
    public function testInconsistenciaBiologicaSeDetecta_CP_INT_11_02(): void
    {
        $idAtleta = self::$idAtleta;
        $hoy = date('Y-m-d');

        // 1. Insertamos una marca "PB" para el atleta en la fecha de hoy
        $stmtMarca = self::$pdo->prepare(
            "INSERT INTO marcas (id_atleta, fecha, es_pb, estilo, distancia_m, tiempo_final_seg, estado) 
             VALUES (:id_atleta, :fecha, 1, 'Libre', 100, 55.00, 'Activo')"
        );
        $stmtMarca->execute([':id_atleta' => $idAtleta, ':fecha' => $hoy]);
        $idMarca = (int)self::$pdo->lastInsertId();

        try {
            // 2. Registramos un RPE de 1 (reposo) para el mismo día
            $this->registrarRPE(['rpe' => '1', 'fecha' => $hoy]);

            // 3. Verificamos que el modelo lo detecte como inconsistencia
            $modelo = new CargaBienestar();
            $inconsistencias = $modelo->listarInconsistencias();

            $this->assertNotEmpty($inconsistencias, 'Debería detectarse al menos una inconsistencia.');
            $this->assertEquals(1, (int)$inconsistencias[0]['rpe'], 'El RPE del registro inconsistente debe ser 1.');
            $this->assertArrayHasKey('nombre_atleta', $inconsistencias[0], 'La inconsistencia debe incluir el nombre del atleta.');
        } finally {
            // Limpiamos la marca creada
            self::$pdo->exec("DELETE FROM marcas WHERE id_marca = {$idMarca}");
        }
    }

    // ==================================================================
    // CP-INT-11.03 — RPE duplicado en la misma sesión
    // ==================================================================
    public function testRegistrarRpeDuplicadoPorSesionDebeFallar_CP_INT_11_03(): void
    {
        $idAtleta = self::$idAtleta;

        // 1. Buscar cualquier sesión existente en sis_natacion_test
        $stmtSes = self::$pdo->query("SELECT id_sesion, estado, fecha FROM sesiones ORDER BY id_sesion DESC LIMIT 1");
        $sesion = $stmtSes->fetch(\PDO::FETCH_ASSOC);

        if (!$sesion) {
            $this->markTestSkipped('No hay ninguna sesión en sis_natacion_test para preparar el escenario.');
        }

        $idSesion = (int)$sesion['id_sesion'];
        $estadoOriginal = $sesion['estado'];
        $fechaOriginal = $sesion['fecha'];

        // 2. PREPARACIÓN: Forzamos la sesión a "Completada" y fecha de hoy para que pase la validación del modelo
        self::$pdo->exec("UPDATE sesiones SET estado = 'Completada', fecha = CURDATE() WHERE id_sesion = {$idSesion}");

        // 3. PREPARACIÓN: Asegurar que el atleta tiene asistencia 'Presente'
        self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = {$idSesion} AND id_atleta = {$idAtleta}");
        self::$pdo->exec(
            "INSERT INTO asistencia (id_atleta, id_sesion, fecha, tipo, estado) 
             VALUES ({$idAtleta}, {$idSesion}, CURDATE(), 'Manual', 'Presente')"
        );

        try {
            // 4. Primer registro: debe funcionar
            $this->registrarRPE(['id_sesion' => $idSesion]);

            // 5. Intento duplicado: el modelo debe rechazarlo
            $modelo = new CargaBienestar();
            $resultado = $modelo->registrarRPE($this->payloadValido(['id_sesion' => $idSesion]), 0, '');

            $this->assertFalse($resultado, 'El modelo debió rechazar el RPE duplicado para la misma sesión.');
            $errores = $modelo->obtenerErrores();
            $this->assertArrayHasKey('id_sesion', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
            $this->assertStringContainsString('Ya registraste', $errores['id_sesion']);
        } finally {
            // 6. LIMPIEZA: Restaurar la sesión a su estado original y borrar la asistencia/RPE inyectados
            self::$pdo->exec("UPDATE sesiones SET estado = '{$estadoOriginal}', fecha = '{$fechaOriginal}' WHERE id_sesion = {$idSesion}");
            self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = {$idSesion} AND id_atleta = {$idAtleta}");
            self::$pdo->exec("DELETE FROM registro_rpe WHERE id_atleta = {$idAtleta} AND id_sesion = {$idSesion}");
        }
    }

    // ==================================================================
    // CP-INT-11.04 — Recálculo de sRPE en UPDATE
    // ==================================================================
    public function testActualizarRpeRecalculaSrpe_CP_INT_11_04(): void
    {
        $id = $this->registrarRPE(['rpe' => '5', 'duracion_minutos' => '60']); // sRPE = 300

        // Update: 6 * 100 = 600
        $modelo = new CargaBienestar();
        $payload = $this->payloadValido(['id_rpe' => $id, 'rpe' => '6', 'duracion_minutos' => '100']);
        $this->assertTrue($modelo->actualizarRPE($payload, $id, 0, ''));

        // Verificar en BD
        $stmt = self::$pdo->prepare("SELECT srpe FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertEquals(600, (int)$stmt->fetchColumn(), 'El sRPE debió recalcularse a 600.');
    }

    // ==================================================================
    // CP-INT-11.05 — Anulación Lógica
    // ==================================================================
    public function testAnularRpeDejaSoftDelete_CP_INT_11_05(): void
    {
        $id = $this->registrarRPE();

        $modelo = new CargaBienestar();
        $ok = $modelo->anularRPE($id, 'Test: anulación lógica', 0, '');
        $this->assertTrue($ok, 'Fallo al anular: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE));

        $stmt = self::$pdo->prepare("SELECT deleted_at FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertNotNull($stmt->fetchColumn(), 'El campo deleted_at debe tener una fecha.');
    }

    // ==================================================================
    // CP-INT-11.06 — Reactivación
    // ==================================================================
    public function testReactivarRpeQuitaSoftDelete_CP_INT_11_06(): void
    {
        $id = $this->registrarRPE();

        $modelo = new CargaBienestar();
        $this->assertTrue($modelo->anularRPE($id, 'Test: anulación previa a reactivar', 0, ''));
        $this->assertTrue($modelo->reactivarRPE($id, 0, ''), 'Fallo al reactivar.');

        $stmt = self::$pdo->prepare("SELECT deleted_at FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertNull($stmt->fetchColumn(), 'El campo deleted_at debe ser NULL tras reactivar.');
    }

    // ==================================================================
    // CP-INT-11.07 — Cálculo de sRPE Semanal
    // ==================================================================
    public function testCalcularSrpeUltimosDias_CP_INT_11_07(): void
    {
        // Insertamos dos registros: (5x60=300) y (3x40=120) -> Total = 420
        $this->registrarRPE(['rpe' => '5', 'duracion_minutos' => '60']);
        $this->registrarRPE(['rpe' => '3', 'duracion_minutos' => '40']);

        $modelo = new CargaBienestar();
        $totalSemanal = $modelo->calcularSRPEUltimosDias(self::$idAtleta, 7);

        $this->assertEquals(420, $totalSemanal, 'El sRPE semanal debe sumar correctamente (420).');
    }

    // ==================================================================
    // CP-INT-11.08 — Eliminación Física (solo desde papelera)
    // ==================================================================
    public function testEliminarFisicoSoloDesdePapelera_CP_INT_11_08(): void
    {
        $id = $this->registrarRPE();
        $modelo = new CargaBienestar();

        // 1. Intentar eliminar sin estar en papelera → debe fallar
        $fallido = $modelo->eliminarFisicoRPE($id, 0, '');
        $this->assertFalse($fallido, 'No debería permitir eliminar un registro activo.');

        // 2. Anular (mover a papelera) y luego eliminar
        $this->assertTrue($modelo->anularRPE($id, 'Test: a la papelera para borrar', 0, ''));
        $eliminado = $modelo->eliminarFisicoRPE($id, 0, '');
        $this->assertTrue($eliminado, 'Debería permitir eliminar un registro en papelera.');

        // 3. Verificar que ya no existe en BD
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertEquals(0, (int)$stmt->fetchColumn(), 'El registro debió ser borrado físicamente.');
    }
}

/* 

namespace Tests\Integration\CargaBienestar;

use GrupoProyecto\SisBiomec\modelo\CargaBienestar;
use PHPUnit\Framework\TestCase;


class CargaBienestarIntegrationTest extends TestCase
{
    private static $pdo;
    private array $idsRpeCreados = [];

    public static function setUpBeforeClass(): void
    {
        self::$pdo = new \PDO(
            'mysql:host=localhost;dbname=sis_natacion;charset=utf8',
            'root',
            ''
        );
        self::$pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
    }

    protected function setUp(): void
    {
        $this->idsRpeCreados = [];
        // Limpieza preventiva de registros de atleta 9 para que los tests no interfieran entre sí
        self::$pdo->exec("DELETE FROM recomendaciones_carga WHERE id_atleta = 9");
        self::$pdo->exec("DELETE FROM registro_rpe WHERE id_atleta = 9");
    }

    protected function tearDown(): void
    {
        foreach ($this->idsRpeCreados as $id) {
            try {
                self::$pdo->exec("DELETE FROM recomendaciones_carga WHERE id_atleta = 9");
                self::$pdo->exec("DELETE FROM registro_rpe WHERE id_rpe = " . (int)$id);
            } catch (\Exception $e) {
                // Limpieza silenciosa
            }
        }
    }

    private function payloadValido(array $overrides = []): array
    {
        return array_merge([
            'id_atleta'            => 9,
            'fecha'                => date('Y-m-d'),
            'rpe'                  => '5',
            'duracion_minutos'     => '60',
            'horas_sueno'          => '8',
            'calidad_sueno'        => '7',
            'sensacion_muscular'   => '5',
            'estres_percibido'     => '4',
            'observaciones'        => 'Test integración SGRD'
        ], $overrides);
    }

    private function registrarRPE(array $overrides = []): int
    {
        $modelo = new CargaBienestar();
        $resultado = $modelo->registrarRPE($this->payloadValido($overrides), 0, '');
        $this->assertIsArray(
            $resultado,
            'Fallo registrar RPE base: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );
        $id = (int)$resultado['id_rpe'];
        $this->idsRpeCreados[] = $id;
        return $id;
    }

    // ==================================================================
    // CP-INT-11.01 — Generación de recomendación por sobrecarga (>600 sRPE)
    // ==================================================================
    public function testRegistrarCargaAltaGeneraRecomendacion_CP_INT_11_01(): void
    {
        // RPE=10 y 70 min = 700 sRPE (supera el umbral de 600)
        $this->registrarRPE(['rpe' => '10', 'duracion_minutos' => '70']);

        $stmt = self::$pdo->prepare(
            "SELECT COUNT(*) FROM recomendaciones_carga 
             WHERE id_atleta = 9 AND tipo = 'SOBRECARGA'"
        );
        $stmt->execute();
        $this->assertEquals(1, (int)$stmt->fetchColumn(), 'Debe haberse generado 1 recomendación de SOBRECARGA.');
    }

    // ==================================================================
    // CP-INT-11.02 — Inconsistencia biológica (RPE=1 el mismo día de un PB)
    // ==================================================================
       public function testInconsistenciaBiologicaSeDetecta_CP_INT_11_02(): void
    {
        // 1. Insertamos una marca "PB" para el atleta 9 en la fecha de hoy
        self::$pdo->exec("INSERT INTO marcas (id_atleta, fecha, es_pb, estilo, distancia_m, tiempo_final_seg) 
                          VALUES (9, CURDATE(), 1, 'Libre', 100, 55.00)");
        $idMarca = self::$pdo->lastInsertId();

        // 2. Registramos un RPE de 1 (reposo) para el mismo día
        $this->registrarRPE(['rpe' => '1', 'fecha' => date('Y-m-d')]);

        // 3. Verificamos que el modelo lo detecte como inconsistencia
        $modelo = new CargaBienestar();
        $inconsistencias = $modelo->listarInconsistencias();
        
        $this->assertNotEmpty($inconsistencias, 'Debería detectarse al menos una inconsistencia.');
        $this->assertEquals(1, (int)$inconsistencias[0]['rpe'], 'El RPE del registro inconsistente debe ser 1.');
        $this->assertArrayHasKey('nombre_atleta', $inconsistencias[0], 'La inconsistencia debe incluir el nombre del atleta.');

        // Limpiamos la marca creada
        self::$pdo->exec("DELETE FROM marcas WHERE id_marca = " . (int)$idMarca);
    }

    // ==================================================================
    // CP-INT-11.03 — RPE duplicado en la misma sesión
    // ==================================================================
           public function testRegistrarRpeDuplicadoPorSesionDebeFallar_CP_INT_11_03(): void
    {
        // 1. Buscar cualquier sesión existente en el sistema
        $stmtSes = self::$pdo->query("SELECT id_sesion, estado, fecha FROM sesiones ORDER BY id_sesion DESC LIMIT 1");
        $sesion = $stmtSes->fetch(\PDO::FETCH_ASSOC);

        if (!$sesion) {
            $this->markTestSkipped('No hay ninguna sesión en el sistema para preparar el escenario.');
        }

        $idSesion = (int)$sesion['id_sesion'];
        $estadoOriginal = $sesion['estado'];
        $fechaOriginal = $sesion['fecha'];

        // 2. PREPARACIÓN: Forzamos la sesión a "Completada" y fecha de hoy para que pase la validación del modelo
        self::$pdo->exec("UPDATE sesiones SET estado = 'Completada', fecha = CURDATE() WHERE id_sesion = {$idSesion}");

        // 3. PREPARACIÓN: Asegurar que el atleta 9 tiene asistencia 'Presente'
        self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = {$idSesion} AND id_atleta = 9");
        self::$pdo->exec("INSERT INTO asistencia (id_atleta, id_sesion, fecha, tipo, estado) 
                          VALUES (9, {$idSesion}, CURDATE(), 'Manual', 'Presente')");

        try {
            // 4. Primer registro: debe funcionar
            $this->registrarRPE(['id_sesion' => $idSesion]);

            // 5. Intento duplicado: el modelo debe rechazarlo
            $modelo = new CargaBienestar();
            $resultado = $modelo->registrarRPE($this->payloadValido(['id_sesion' => $idSesion]), 0, '');

            $this->assertFalse($resultado, 'El modelo debió rechazar el RPE duplicado para la misma sesión.');
            $errores = $modelo->obtenerErrores();
            $this->assertArrayHasKey('id_sesion', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
            $this->assertStringContainsString('Ya registraste', $errores['id_sesion']);
        } finally {
            // 6. LIMPIEZA: Restaurar la sesión a su estado original y borrar la asistencia inyectada
            self::$pdo->exec("UPDATE sesiones SET estado = '{$estadoOriginal}', fecha = '{$fechaOriginal}' WHERE id_sesion = {$idSesion}");
            self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = {$idSesion} AND id_atleta = 9");
            self::$pdo->exec("DELETE FROM registro_rpe WHERE id_atleta = 9 AND id_sesion = {$idSesion}");
        }
    }
    
    // ==================================================================
    // CP-INT-11.04 — Recálculo de sRPE en UPDATE
    // ==================================================================
    public function testActualizarRpeRecalculaSrpe_CP_INT_11_04(): void
    {
        $id = $this->registrarRPE(['rpe' => '5', 'duracion_minutos' => '60']); // sRPE = 300

        // Update: 6 * 100 = 600
        $modelo = new CargaBienestar();
        $payload = $this->payloadValido(['id_rpe' => $id, 'rpe' => '6', 'duracion_minutos' => '100']);
        $this->assertTrue($modelo->actualizarRPE($payload, $id, 0, ''));

        // Verificar en BD
        $stmt = self::$pdo->prepare("SELECT srpe FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertEquals(600, (int)$stmt->fetchColumn(), 'El sRPE debió recalcularse a 600.');
    }

    // ==================================================================
    // CP-INT-11.05 — Anulación Lógica
    // ==================================================================
    public function testAnularRpeDejaSoftDelete_CP_INT_11_05(): void
    {
        $id = $this->registrarRPE();

        $modelo = new CargaBienestar();
        $ok = $modelo->anularRPE($id, 'Test: anulación lógica', 0, '');
        $this->assertTrue($ok, 'Fallo al anular: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE));

        $stmt = self::$pdo->prepare("SELECT deleted_at FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertNotNull($stmt->fetchColumn(), 'El campo deleted_at debe tener una fecha.');
    }

    // ==================================================================
    // CP-INT-11.06 — Reactivación
    // ==================================================================
    public function testReactivarRpeQuitaSoftDelete_CP_INT_11_06(): void
    {
        $id = $this->registrarRPE();
        
        $modelo = new CargaBienestar();
        $this->assertTrue($modelo->anularRPE($id, 'Test: anulación previa a reactivar', 0, ''));
        $this->assertTrue($modelo->reactivarRPE($id, 0, ''), 'Fallo al reactivar.');

        $stmt = self::$pdo->prepare("SELECT deleted_at FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertNull($stmt->fetchColumn(), 'El campo deleted_at debe ser NULL tras reactivar.');
    }

    // ==================================================================
    // CP-INT-11.07 — Cálculo de sRPE Semanal
    // ==================================================================
    public function testCalcularSrpeUltimosDias_CP_INT_11_07(): void
    {
        // Insertamos dos registros: (5x60=300) y (3x40=120) -> Total = 420
        $this->registrarRPE(['rpe' => '5', 'duracion_minutos' => '60']);
        $this->registrarRPE(['rpe' => '3', 'duracion_minutos' => '40']);

        $modelo = new CargaBienestar();
        $totalSemanal = $modelo->calcularSRPEUltimosDias(9, 7);

        $this->assertEquals(420, $totalSemanal, 'El sRPE semanal debe sumar correctamente (420).');
    }

    // ==================================================================
    // CP-INT-11.08 — Eliminación Física (solo desde papelera)
    // ==================================================================
    public function testEliminarFisicoSoloDesdePapelera_CP_INT_11_08(): void
    {
        $id = $this->registrarRPE();
        $modelo = new CargaBienestar();

        // 1. Intentar eliminar sin estar en papelera → debe fallar
        $fallido = $modelo->eliminarFisicoRPE($id, 0, '');
        $this->assertFalse($fallido, 'No debería permitir eliminar un registro activo.');

        // 2. Anular (mover a papelera) y luego eliminar
        $this->assertTrue($modelo->anularRPE($id, 'Test: a la papelera para borrar', 0, ''));
        $eliminado = $modelo->eliminarFisicoRPE($id, 0, '');
        $this->assertTrue($eliminado, 'Debería permitir eliminar un registro en papelera.');

        // 3. Verificar que ya no existe en BD
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM registro_rpe WHERE id_rpe = :id");
        $stmt->execute([':id' => $id]);
        $this->assertEquals(0, (int)$stmt->fetchColumn(), 'El registro debió ser borrado físicamente.');
    }
} */