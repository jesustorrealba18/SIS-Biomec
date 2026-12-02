<?php


namespace Tests\Integration\Lesiones;

use GrupoProyecto\SisBiomec\modelo\Conexion;
use GrupoProyecto\SisBiomec\modelo\Lesion;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas de Integración (BD) — Módulo Lesiones (RF-10)
 * Verifican efectos transaccionales reales: INSERT/UPDATE en alertas_biologicas,
 * integridad referencial (FK), y persistencia de fecha_alta_real.
 *
 * REQUISITO: base de datos MySQL activa (XAMPP) con sis_natacion_test cargada.
 */
class LesionIntegrationTest extends TestCase
{
    private static \PDO $pdo;
    private static int $idAtleta;
    private array $idsCreados = [];

    public static function setUpBeforeClass(): void
    {
        // Reutilizar la misma conexión PDO de Conexion (sis_natacion_test)
        $modeloBase = new Lesion();
        $ref = new \ReflectionClass(Conexion::class);
        $prop = $ref->getProperty('pdo');
        if (PHP_VERSION_ID < 80100) {
            $prop->setAccessible(true);
        }
        self::$pdo = $prop->getValue($modeloBase);

        // Obtener un atleta activo real existente en sis_natacion_test para cumplir la FK
        $stmt = self::$pdo->query(
            "SELECT id_atleta FROM atletas WHERE estado = 'Activo' ORDER BY id_atleta ASC LIMIT 1"
        );
        $idAtleta = (int)$stmt->fetchColumn();

        if ($idAtleta <= 0) {
            $stmt = self::$pdo->query("SELECT id_atleta FROM atletas ORDER BY id_atleta ASC LIMIT 1");
            $idAtleta = (int)$stmt->fetchColumn();
        }

        if ($idAtleta <= 0) {
            self::fail('No existen atletas en sis_natacion_test para ejecutar las pruebas de Lesiones.');
        }

        self::$idAtleta = $idAtleta;
    }

    protected function setUp(): void
    {
        $this->idsCreados = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->idsCreados as $id) {
            try {
                self::$pdo->exec("DELETE FROM alertas_biologicas WHERE modulo_origen='LESIONES' AND id_registro_origen=" . (int)$id);
                self::$pdo->exec("DELETE FROM lesiones WHERE id_lesion=" . (int)$id);
            } catch (\Throwable $e) {
                // Limpieza silenciosa
            }
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------
    private function payloadValido(array $overrides = []): array
    {
        return array_merge([
            'id_atleta'            => self::$idAtleta,
            'fecha_inicio'         => date('Y-m-d', strtotime('-3 days')),
            'fecha_estimada_recup' => date('Y-m-d', strtotime('+14 days')),
            'zona_anatomica'       => 'Hombro',
            'lado'                 => 'Izquierdo',
            'tipo'                 => 'Sobreuso',
            'nivel_molestia'       => '5',
            'gravedad_clinica'     => 'Moderada',
            'diagnostico'          => 'Tendinopatía del supraespinoso por sobrecarga.',
            'tratamiento'          => 'Fisioterapia.',
            'profesional'          => 'Dr. Juan Perez',
            'observaciones'        => 'Test integración SGRD'
        ], $overrides);
    }

    private function registrarLesionValida(array $overrides = []): int
    {
        $modelo = new Lesion();
        $resultado = $modelo->registrarLesion($this->payloadValido($overrides));
        $this->assertIsArray(
            $resultado,
            'Fallo registrar lesión base: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );
        $id = (int)$resultado['id_lesion'];
        $this->idsCreados[] = $id;
        return $id;
    }

    private function contarAlertas(int $idLesion, string $tipoAlerta, int $activo = 1): int
    {
        $stmt = self::$pdo->prepare(
            "SELECT COUNT(*) FROM alertas_biologicas
             WHERE modulo_origen='LESIONES' AND id_registro_origen=:id
               AND tipo_alerta=:tipo AND activo=:activo"
        );
        $stmt->execute([':id' => $idLesion, ':tipo' => $tipoAlerta, ':activo' => $activo]);
        return (int)$stmt->fetchColumn();
    }

    private function obtenerGravedadAlerta(int $idLesion, string $tipoAlerta): ?int
    {
        $stmt = self::$pdo->prepare(
            "SELECT gravedad FROM alertas_biologicas
             WHERE modulo_origen='LESIONES' AND id_registro_origen=:id
               AND tipo_alerta=:tipo LIMIT 1"
        );
        $stmt->execute([':id' => $idLesion, ':tipo' => $tipoAlerta]);
        $v = $stmt->fetchColumn();
        return $v !== false ? (int)$v : null;
    }

    private function obtenerEstado(int $idLesion): ?string
    {
        $stmt = self::$pdo->prepare("SELECT estado FROM lesiones WHERE id_lesion=:id");
        $stmt->execute([':id' => $idLesion]);
        $v = $stmt->fetchColumn();
        return $v !== false ? (string)$v : null;
    }

    private function obtenerActivo(int $idLesion): ?int
    {
        $stmt = self::$pdo->prepare("SELECT activo FROM lesiones WHERE id_lesion=:id");
        $stmt->execute([':id' => $idLesion]);
        $v = $stmt->fetchColumn();
        return $v !== false ? (int)$v : null;
    }

    private function obtenerFechaAltaReal(int $idLesion): ?string
    {
        $stmt = self::$pdo->prepare("SELECT fecha_alta_real FROM lesiones WHERE id_lesion=:id");
        $stmt->execute([':id' => $idLesion]);
        $v = $stmt->fetchColumn();
        return ($v !== false && $v !== null) ? (string)$v : null;
    }

    // ==================================================================
    // CP-INT-10.01 — Molestia >= 8 genera alerta DOLOR_AGUDO (gravedad 3)
    // ==================================================================
    public function testRegistrarMolestiaAltaGeneraAlertaDolorAgudo_CP_INT_10_01(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);

        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'DOLOR_AGUDO'),
            'Debe insertarse exactamente 1 alerta DOLOR_AGUDO activa.'
        );
        $this->assertEquals(
            3,
            $this->obtenerGravedadAlerta($id, 'DOLOR_AGUDO'),
            'Molestia >= 9 debe producir gravedad 3 (Alta).'
        );
    }

    // ==================================================================
    // CP-INT-10.02 — Tipo Recidiva genera alerta ALERTA_RECIDIVA (gravedad 3)
    // ==================================================================
    public function testRegistrarRecidivaGeneraAlertaRecidiva_CP_INT_10_02(): void
    {
        $id = $this->registrarLesionValida([
            'tipo'             => 'Recidiva',
            'nivel_molestia'   => '5',
            'gravedad_clinica' => 'Moderada'
        ]);

        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'ALERTA_RECIDIVA'),
            'Debe insertarse 1 alerta ALERTA_RECIDIVA activa.'
        );
        $this->assertEquals(
            3,
            $this->obtenerGravedadAlerta($id, 'ALERTA_RECIDIVA'),
            'Tipo Recidiva siempre produce gravedad 3.'
        );
    }

    // ==================================================================
    // CP-INT-10.03 — Update alta→baja desactiva alerta DOLOR_AGUDO
    // ==================================================================
    public function testActualizarMolestiaAltaABajaDesactivaAlertaDolor_CP_INT_10_03(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);
        $this->assertEquals(1, $this->contarAlertas($id, 'DOLOR_AGUDO', 1));

        $modelo = new Lesion();
        $payload = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'EnRehabilitacion'
        ]);
        $ok = $modelo->actualizarLesion($payload, $id);
        $this->assertTrue(
            $ok,
            'Update falló: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );

        $this->assertEquals(
            0,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 1),
            'La alerta DOLOR_AGUDO debe quedar inactiva (activo=0).'
        );
        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 0),
            'La alerta DOLOR_AGUDO debe seguir existiendo en histórico inactivo.'
        );
    }

    // ==================================================================
    // CP-INT-10.04 — Transición a Recuperada genera ALTA_MEDICA y desactiva dolor
    // ==================================================================
    public function testActualizarARecuperadaGeneraAlertaAltaMedica_CP_INT_10_04(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);
        $this->assertEquals(1, $this->contarAlertas($id, 'DOLOR_AGUDO', 1));

        $modelo = new Lesion();
        $payload = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'Recuperada'
        ]);
        $ok = $modelo->actualizarLesion($payload, $id);
        $this->assertTrue(
            $ok,
            'Update a Recuperada falló: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );

        $this->assertSame('Recuperada', $this->obtenerEstado($id));
        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'ALTA_MEDICA'),
            'Debe insertarse 1 alerta ALTA_MEDICA.'
        );
        $this->assertEquals(
            0,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 1),
            'La alerta de dolor debe quedar inactiva tras el alta.'
        );
    }

    // ==================================================================
    // CP-INT-10.05 — FK rota (id_atleta inexistente) → error de integridad
    // ==================================================================
    public function testRegistrarConAtletaInexistenteRetornaErrorIntegridad_CP_INT_10_05(): void
    {
        $modelo = new Lesion();
        $resultado = $modelo->registrarLesion($this->payloadValido(['id_atleta' => 999999]));

        $this->assertFalse(
            $resultado,
            'Debe rechazarse por FK (id_atleta=999999 no existe en atletas).'
        );
        $errores = $modelo->obtenerErrores();
        $this->assertArrayHasKey(
            'integridad',
            $errores,
            'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE)
        );
    }

    // ==================================================================
    // CP-INT-10.06 — Anular desactiva TODAS las alertas del registro
    // ==================================================================
    public function testAnularLesionDesactivaTodasLasAlertas_CP_INT_10_06(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);
        $this->assertEquals(1, $this->contarAlertas($id, 'DOLOR_AGUDO', 1));

        $modelo = new Lesion();
        $ok = $modelo->eliminarLesionLogicamente($id, 'Test: anulación para verificar alertas');
        $this->assertTrue($ok, 'DELETE falló: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE));

        $this->assertEquals(0, $this->obtenerActivo($id), 'lesion.activo debe ser 0.');

        $stmt = self::$pdo->prepare(
            "SELECT COUNT(*) FROM alertas_biologicas
             WHERE modulo_origen='LESIONES' AND id_registro_origen=:id AND activo=1"
        );
        $stmt->execute([':id' => $id]);
        $this->assertEquals(
            0,
            (int)$stmt->fetchColumn(),
            'Todas las alertas asociadas deben quedar inactivas tras la anulación.'
        );
    }

    // ==================================================================
    // CP-INT-10.07 — Reactivar reactiva las alertas del registro
    // ==================================================================
    public function testReactivarLesionReactivaAlertas_CP_INT_10_07(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);

        $modelo = new Lesion();
        $this->assertTrue($modelo->eliminarLesionLogicamente($id, 'Test: anular para reactivar'));

        $modeloR = new Lesion();
        $ok = $modeloR->reactivarLesion($id);
        $this->assertTrue(
            $ok,
            'Reactivación falló: ' . json_encode($modeloR->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );

        $this->assertEquals(1, $this->obtenerActivo($id), 'lesion.activo debe volver a 1.');
        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 1),
            'La alerta DOLOR_AGUDO debe volver a estar activa.'
        );
    }

    // ==================================================================
    // CP-INT-10.08 — fecha_alta_real se preserva en updates posteriores
    // ==================================================================
    public function testFechaAltaRealSePreservaEnUpdatesPosteriores_CP_INT_10_08(): void
    {
        // 1) Crear lesión en estado Activa
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve'
        ]);

        // 2) Primera transición a Recuperada: debe setear fecha_alta_real = hoy
        $modelo = new Lesion();
        $payload1 = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'Recuperada'
        ]);
        $this->assertTrue($modelo->actualizarLesion($payload1, $id));

        $fechaAltaOriginal = $this->obtenerFechaAltaReal($id);
        $this->assertNotNull(
            $fechaAltaOriginal,
            'fecha_alta_real debe setearse al pasar a Recuperada.'
        );

        // Forzamos una fecha pasada en BD para verificar preservación real
        self::$pdo->exec(
            "UPDATE lesiones SET fecha_alta_real = '2026-01-15' WHERE id_lesion = " . (int)$id
        );

        // 3) Segundo update sin cambiar estado: debe PRESERVAR la fecha histórica
        $modelo2 = new Lesion();
        $payload2 = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'Recuperada',
            'observaciones'    => 'Update sin cambio de estado'
        ]);
        $this->assertTrue($modelo2->actualizarLesion($payload2, $id));

        $this->assertSame(
            '2026-01-15',
            $this->obtenerFechaAltaReal($id),
            'fecha_alta_real debe preservarse (no sobreescribirse con hoy).'
        );
    }
}

/* namespace Tests\Integration\Lesiones;

use GrupoProyecto\SisBiomec\modelo\Lesion;
use PHPUnit\Framework\TestCase;

class LesionIntegrationTest extends TestCase
{
    private static $pdo;
    private array $idsCreados = [];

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
        $this->idsCreados = [];
    }

    protected function tearDown(): void
    {
        foreach ($this->idsCreados as $id) {
            try {
                self::$pdo->exec("DELETE FROM alertas_biologicas WHERE modulo_origen='LESIONES' AND id_registro_origen=" . (int)$id);
                self::$pdo->exec("DELETE FROM lesiones WHERE id_lesion=" . (int)$id);
            } catch (\Exception $e) {
                // Limpieza silenciosa
            }
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------
    private function payloadValido(array $overrides = []): array
    {
        return array_merge([
            'id_atleta'            => 9,
            'fecha_inicio'         => date('Y-m-d', strtotime('-3 days')),
            'fecha_estimada_recup' => date('Y-m-d', strtotime('+14 days')),
            'zona_anatomica'       => 'Hombro',
            'lado'                 => 'Izquierdo',
            'tipo'                 => 'Sobreuso',
            'nivel_molestia'       => '5',
            'gravedad_clinica'     => 'Moderada',
            'diagnostico'          => 'Tendinopatía del supraespinoso por sobrecarga.',
            'tratamiento'          => 'Fisioterapia.',
            'profesional'          => 'Dr. Juan Perez',
            'observaciones'        => 'Test integración SGRD'
        ], $overrides);
    }

    private function registrarLesionValida(array $overrides = []): int
    {
        $modelo = new Lesion();
        $resultado = $modelo->registrarLesion($this->payloadValido($overrides));
        $this->assertIsArray(
            $resultado,
            'Fallo registrar lesión base: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );
        $id = (int)$resultado['id_lesion'];
        $this->idsCreados[] = $id;
        return $id;
    }

    private function contarAlertas(int $idLesion, string $tipoAlerta, int $activo = 1): int
    {
        $stmt = self::$pdo->prepare(
            "SELECT COUNT(*) FROM alertas_biologicas
             WHERE modulo_origen='LESIONES' AND id_registro_origen=:id
               AND tipo_alerta=:tipo AND activo=:activo"
        );
        $stmt->execute([':id' => $idLesion, ':tipo' => $tipoAlerta, ':activo' => $activo]);
        return (int)$stmt->fetchColumn();
    }

    private function obtenerGravedadAlerta(int $idLesion, string $tipoAlerta): ?int
    {
        $stmt = self::$pdo->prepare(
            "SELECT gravedad FROM alertas_biologicas
             WHERE modulo_origen='LESIONES' AND id_registro_origen=:id
               AND tipo_alerta=:tipo LIMIT 1"
        );
        $stmt->execute([':id' => $idLesion, ':tipo' => $tipoAlerta]);
        $v = $stmt->fetchColumn();
        return $v !== false ? (int)$v : null;
    }

    private function obtenerEstado(int $idLesion): ?string
    {
        $stmt = self::$pdo->prepare("SELECT estado FROM lesiones WHERE id_lesion=:id");
        $stmt->execute([':id' => $idLesion]);
        $v = $stmt->fetchColumn();
        return $v !== false ? (string)$v : null;
    }

    private function obtenerActivo(int $idLesion): ?int
    {
        $stmt = self::$pdo->prepare("SELECT activo FROM lesiones WHERE id_lesion=:id");
        $stmt->execute([':id' => $idLesion]);
        $v = $stmt->fetchColumn();
        return $v !== false ? (int)$v : null;
    }

    private function obtenerFechaAltaReal(int $idLesion): ?string
    {
        $stmt = self::$pdo->prepare("SELECT fecha_alta_real FROM lesiones WHERE id_lesion=:id");
        $stmt->execute([':id' => $idLesion]);
        $v = $stmt->fetchColumn();
        return ($v !== false && $v !== null) ? (string)$v : null;
    }

    // ==================================================================
    // CP-INT-10.01 — Molestia >= 8 genera alerta DOLOR_AGUDO (gravedad 3)
    // ==================================================================
    public function testRegistrarMolestiaAltaGeneraAlertaDolorAgudo_CP_INT_10_01(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);

        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'DOLOR_AGUDO'),
            'Debe insertarse exactamente 1 alerta DOLOR_AGUDO activa.'
        );
        $this->assertEquals(
            3,
            $this->obtenerGravedadAlerta($id, 'DOLOR_AGUDO'),
            'Molestia >= 9 debe producir gravedad 3 (Alta).'
        );
    }

    // ==================================================================
    // CP-INT-10.02 — Tipo Recidiva genera alerta ALERTA_RECIDIVA (gravedad 3)
    // ==================================================================
    public function testRegistrarRecidivaGeneraAlertaRecidiva_CP_INT_10_02(): void
    {
        $id = $this->registrarLesionValida([
            'tipo'             => 'Recidiva',
            'nivel_molestia'   => '5',
            'gravedad_clinica' => 'Moderada'
        ]);

        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'ALERTA_RECIDIVA'),
            'Debe insertarse 1 alerta ALERTA_RECIDIVA activa.'
        );
        $this->assertEquals(
            3,
            $this->obtenerGravedadAlerta($id, 'ALERTA_RECIDIVA'),
            'Tipo Recidiva siempre produce gravedad 3.'
        );
    }

    // ==================================================================
    // CP-INT-10.03 — Update alta→baja desactiva alerta DOLOR_AGUDO
    // ==================================================================
    public function testActualizarMolestiaAltaABajaDesactivaAlertaDolor_CP_INT_10_03(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);
        $this->assertEquals(1, $this->contarAlertas($id, 'DOLOR_AGUDO', 1));

        $modelo = new Lesion();
        $payload = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'EnRehabilitacion'
        ]);
        $ok = $modelo->actualizarLesion($payload, $id);
        $this->assertTrue(
            $ok,
            'Update falló: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );

        $this->assertEquals(
            0,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 1),
            'La alerta DOLOR_AGUDO debe quedar inactiva (activo=0).'
        );
        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 0),
            'La alerta DOLOR_AGUDO debe seguir existiendo en histórico inactivo.'
        );
    }

    // ==================================================================
    // CP-INT-10.04 — Transición a Recuperada genera ALTA_MEDICA y desactiva dolor
    // ==================================================================
    public function testActualizarARecuperadaGeneraAlertaAltaMedica_CP_INT_10_04(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);
        $this->assertEquals(1, $this->contarAlertas($id, 'DOLOR_AGUDO', 1));

        $modelo = new Lesion();
        $payload = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'Recuperada'
        ]);
        $ok = $modelo->actualizarLesion($payload, $id);
        $this->assertTrue(
            $ok,
            'Update a Recuperada falló: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );

        $this->assertSame('Recuperada', $this->obtenerEstado($id));
        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'ALTA_MEDICA'),
            'Debe insertarse 1 alerta ALTA_MEDICA.'
        );
        $this->assertEquals(
            0,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 1),
            'La alerta de dolor debe quedar inactiva tras el alta.'
        );
    }

    // ==================================================================
    // CP-INT-10.05 — FK rota (id_atleta inexistente) → error de integridad
    // ==================================================================
    public function testRegistrarConAtletaInexistenteRetornaErrorIntegridad_CP_INT_10_05(): void
    {
        $modelo = new Lesion();
        $resultado = $modelo->registrarLesion($this->payloadValido(['id_atleta' => 999999]));

        $this->assertFalse(
            $resultado,
            'Debe rechazarse por FK (id_atleta=999999 no existe en atletas).'
        );
        $errores = $modelo->obtenerErrores();
        $this->assertArrayHasKey(
            'integridad',
            $errores,
            'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE)
        );
    }

    // ==================================================================
    // CP-INT-10.06 — Anular desactiva TODAS las alertas del registro
    // ==================================================================
    public function testAnularLesionDesactivaTodasLasAlertas_CP_INT_10_06(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);
        $this->assertEquals(1, $this->contarAlertas($id, 'DOLOR_AGUDO', 1));

        $modelo = new Lesion();
        $ok = $modelo->eliminarLesionLogicamente($id, 'Test: anulación para verificar alertas');
        $this->assertTrue($ok, 'DELETE falló: ' . json_encode($modelo->obtenerErrores(), JSON_UNESCAPED_UNICODE));

        $this->assertEquals(0, $this->obtenerActivo($id), 'lesion.activo debe ser 0.');

        $stmt = self::$pdo->prepare(
            "SELECT COUNT(*) FROM alertas_biologicas
             WHERE modulo_origen='LESIONES' AND id_registro_origen=:id AND activo=1"
        );
        $stmt->execute([':id' => $id]);
        $this->assertEquals(
            0,
            (int)$stmt->fetchColumn(),
            'Todas las alertas asociadas deben quedar inactivas tras la anulación.'
        );
    }

    // ==================================================================
    // CP-INT-10.07 — Reactivar reactiva las alertas del registro
    // ==================================================================
    public function testReactivarLesionReactivaAlertas_CP_INT_10_07(): void
    {
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '9',
            'gravedad_clinica' => 'Grave'
        ]);

        $modelo = new Lesion();
        $this->assertTrue($modelo->eliminarLesionLogicamente($id, 'Test: anular para reactivar'));

        $modeloR = new Lesion();
        $ok = $modeloR->reactivarLesion($id);
        $this->assertTrue(
            $ok,
            'Reactivación falló: ' . json_encode($modeloR->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );

        $this->assertEquals(1, $this->obtenerActivo($id), 'lesion.activo debe volver a 1.');
        $this->assertEquals(
            1,
            $this->contarAlertas($id, 'DOLOR_AGUDO', 1),
            'La alerta DOLOR_AGUDO debe volver a estar activa.'
        );
    }

    // ==================================================================
    // CP-INT-10.08 — fecha_alta_real se preserva en updates posteriores
    // ==================================================================
    public function testFechaAltaRealSePreservaEnUpdatesPosteriores_CP_INT_10_08(): void
    {
        // 1) Crear lesión en estado Activa
        $id = $this->registrarLesionValida([
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve'
        ]);

        // 2) Primera transición a Recuperada: debe setear fecha_alta_real = hoy
        $modelo = new Lesion();
        $payload1 = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'Recuperada'
        ]);
        $this->assertTrue($modelo->actualizarLesion($payload1, $id));

        $fechaAltaOriginal = $this->obtenerFechaAltaReal($id);
        $this->assertNotNull(
            $fechaAltaOriginal,
            'fecha_alta_real debe setearse al pasar a Recuperada.'
        );

        // Forzamos una fecha pasada en BD para verificar preservación real
        self::$pdo->exec(
            "UPDATE lesiones SET fecha_alta_real = '2026-01-15' WHERE id_lesion = " . (int)$id
        );

        // 3) Segundo update sin cambiar estado: debe PRESERVAR la fecha histórica
        $modelo2 = new Lesion();
        $payload2 = $this->payloadValido([
            'id_lesion'        => $id,
            'nivel_molestia'   => '3',
            'gravedad_clinica' => 'Leve',
            'estado'           => 'Recuperada',
            'observaciones'    => 'Update sin cambio de estado'
        ]);
        $this->assertTrue($modelo2->actualizarLesion($payload2, $id));

        $this->assertSame(
            '2026-01-15',
            $this->obtenerFechaAltaReal($id),
            'fecha_alta_real debe preservarse (no sobreescribirse con hoy).'
        );
    }
} */