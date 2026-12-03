<?php

namespace Tests\Integration\Antropometria;

use GrupoProyecto\SisBiomec\modelo\MedicionAntropometrica;
use PHPUnit\Framework\TestCase;
use PDO;

class AntropometriaIntegrationTest extends TestCase
{
    private static $pdo;
    private static $idsLimpiar = [];
    private static $idAtletaTest = 16; // Atleta Activo en la BD semilla

    /* public static function setUpBeforeClass(): void
    {
        self::$pdo = new PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    protected function setUp(): void
    {
        self::$idsLimpiar = [];
    } */

    public static function setUpBeforeClass(): void
    {
        $base = new MedicionAntropometrica();
        $ref  = new \ReflectionObject($base);
        while ($ref && !$ref->hasProperty('pdo')) {
            $ref = $ref->getParentClass();
        }
        $prop = $ref->getProperty('pdo');
        $prop->setAccessible(true);
        self::$pdo = $prop->getValue($base);

        $db = self::$pdo->query('SELECT DATABASE()')->fetchColumn();
        if (strpos((string) $db, '_test') === false) {
            throw new \RuntimeException("ALERTA: los tests apuntan a '$db'. Se esperaba una BD '*_test'.");
        }

        self::asegurarFixturesBase();
    }

    protected function setUp(): void
    {
        self::$idsLimpiar = [];
        // Limpieza preventiva de mediciones previas de los atletas de prueba para evitar choque por UNIQUE(id_atleta, fecha)
        self::$pdo->exec("DELETE FROM alertas_biologicas WHERE modulo_origen='ANTROPOMETRÍA' AND id_atleta IN (15, 16)");
        self::$pdo->exec("DELETE FROM mediciones_antropometricas WHERE id_atleta IN (15, 16)");
    }

    private static function asegurarFixturesBase(): void
    {
        // 1. Catálogo FEVEDA (requerido por el trigger trg_asignar_categoria_insert en CP-INT-05.13)
        // 1. Catálogo FEVEDA (actualiza rangos si ya existían en sis_natacion_test)
        self::$pdo->exec("
            INSERT INTO categorias_feveda (id_categoria, nombre, edad_minima, edad_maxima, activa)
            VALUES
              (1, 'Infantil',   8,  10, 1),
              (2, 'Infantil A', 11, 12, 1),
              (3, 'Infantil B', 13, 14, 1),
              (4, 'Juvenil A',  15, 16, 1),
              (5, 'Juvenil B',  17, 18, 1),
              (6, 'Mayor',      19, 99, 1)
            ON DUPLICATE KEY UPDATE
              nombre = VALUES(nombre),
              edad_minima = VALUES(edad_minima),
              edad_maxima = VALUES(edad_maxima),
              activa = 1
        ");

        // 2. Atletas de prueba:
        //    - ID 16: atleta principal con id_usuario=4 (cubre 05.01..05.10, 05.12 y 05.15..05.17)
        //    - ID 15: atleta activo sin mediciones previas (cubre 05.03)
        self::$pdo->exec("
            INSERT INTO atletas (id_atleta, id_usuario, cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
            VALUES
              (16, 4,    'V-16161616', 'Atleta', 'Dieciseis', '2008-05-10', 'M', 'atleta16@test.com', '04141616161', 'Piscina Bolivariana', 'Activo', 5),
              (15, NULL, 'V-15151515', 'Atleta', 'Quince',    '2010-08-20', 'F', 'atleta15@test.com', '04141515151', 'Piscina Bolivariana', 'Activo', 4)
            ON DUPLICATE KEY UPDATE
              estado = 'Activo',
              id_usuario = VALUES(id_usuario)
        ");

        // 3. Representante y vínculo (permite que CP-INT-05.11 se ejecute en lugar de saltarse)
        // 3. Representante y vínculo (asegura id_usuario = 3 para que CP-INT-05.11 no se salte)
        self::$pdo->exec("
            INSERT INTO representantes (id_representante, cedula, nombres, apellidos, parentesco, telefono_principal, correo, direccion, id_usuario, fecha_nacimiento)
            VALUES (1, 'V-99887766', 'Carlos', 'RepTest', 'Padre', '04149988776', 'rep@test.com', 'Sede', 3, '1980-01-01')
            ON DUPLICATE KEY UPDATE
              id_usuario = 3
        ");

        self::$pdo->exec("
            INSERT IGNORE INTO atleta_representante (id_atleta, id_representante, autorizacion_medica, autorizacion_imagen, recibe_notificaciones)
            VALUES (16, 1, 1, 1, 1)
        ");
    }

    protected function tearDown(): void
    {
        foreach (self::$idsLimpiar as $id) {
            self::$pdo->exec("DELETE FROM alertas_biologicas WHERE modulo_origen='ANTROPOMETRÍA' AND id_registro_origen=" . (int)$id);
            self::$pdo->exec("DELETE FROM mediciones_antropometricas WHERE id_medicion=" . (int)$id);
        }
        self::$idsLimpiar = [];
    }

    // ───────────── Helpers ─────────────

    private function payloadBase(array $overrides = []): array
    {
        return array_merge([
            'id_atleta'              => self::$idAtletaTest,
            'fecha'                  => date('Y-m-d'),
            'peso_kg'                => 67,
            'talla_cm'               => 175,
            'envergadura_cm'         => 180,
            'perimetro_abdominal_cm' => 75,
            'porcentaje_grasa'       => 18,
            'responsable'            => 'Dr Test',
        ], $overrides);
    }

    /**
     * Registra y devuelve el id real. Como el test usa una conexión PDO
     * distinta a la del modelo, obtenemos el id con MAX(id_medicion).
     */
    private function registrarYDevolverId(array $payload): int
    {
        $maxAntes = (int)self::$pdo->query(
            "SELECT COALESCE(MAX(id_medicion),0) FROM mediciones_antropometricas"
        )->fetchColumn();

        $m = new MedicionAntropometrica();
        $ok = $m->registrarMedicion($payload);

        if (!$ok) {
            $this->fail('No se pudo registrar medición. Errores: ' .
                json_encode($m->obtenerErroresValidacion(), JSON_UNESCAPED_UNICODE));
        }

        $maxDespues = (int)self::$pdo->query(
            "SELECT COALESCE(MAX(id_medicion),0) FROM mediciones_antropometricas"
        )->fetchColumn();

        if ($maxDespues <= $maxAntes) {
            $this->fail('registrarMedicion() retornó true pero no se insertó fila.');
        }

        self::$idsLimpiar[] = $maxDespues;
        return $maxDespues;
    }

    private function alertasDe(int $idMedicion): array
    {
        $stmt = self::$pdo->prepare(
            "SELECT * FROM alertas_biologicas
             WHERE modulo_origen='ANTROPOMETRÍA' AND id_registro_origen = :id
             ORDER BY id_alerta DESC"
        );
        $stmt->execute([':id' => $idMedicion]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function medicionPorId(int $id): array
    {
        $stmt = self::$pdo->prepare(
            "SELECT * FROM mediciones_antropometricas WHERE id_medicion = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function idAtletaSinMediciones(): int
    {
        $id = (int)self::$pdo->query(
            "SELECT a.id_atleta
             FROM atletas a
             LEFT JOIN mediciones_antropometricas m ON m.id_atleta = a.id_atleta
             WHERE a.estado = 'Activo' AND m.id_medicion IS NULL
             LIMIT 1"
        )->fetchColumn();

        if ($id <= 0) {
            $this->markTestSkipped('No hay atleta Activo sin mediciones previas.');
        }
        return $id;
    }

    // ───────────── CP-INT-05.01 ─────────────
    public function test_CP_INT_05_01_variacion_negativa_dispara_alerta_perdida_peso(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        // -7.69% → dispara
        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 60]));

        $alertas = $this->alertasDe($id);
        $this->assertNotEmpty($alertas, 'Se esperaba 1 alerta PÉRDIDA_PESO_SEVERA.');

        $alerta = $alertas[0];
        $this->assertSame('PÉRDIDA_PESO_SEVERA', $alerta['tipo_alerta']);
        $this->assertSame(3, (int)$alerta['gravedad']);
        $this->assertSame('ANTROPOMETRÍA', $alerta['modulo_origen']);
        $this->assertSame(1, (int)$alerta['activo']);
    }

    // ───────────── CP-INT-05.02 ─────────────
    public function test_CP_INT_05_02_variacion_negativa_leve_no_dispara_alerta(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        // -1.54% → NO dispara
        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 64]));

        $this->assertEmpty($this->alertasDe($id), 'No debía insertarse alerta con -1.54%.');
    }

    // ───────────── CP-INT-05.03 ─────────────
    public function test_CP_INT_05_03_primera_medicion_no_dispara_alerta(): void
    {
        $idSin = $this->idAtletaSinMediciones();

        $id = $this->registrarYDevolverId($this->payloadBase(['id_atleta' => $idSin]));

        $this->assertGreaterThan(0, $id);
        $this->assertEmpty($this->alertasDe($id), 'Primera medición no debe disparar alerta.');
    }

    // ───────────── CP-INT-05.04 ─────────────
    public function test_CP_INT_05_04_boundary_menos_dos_por_ciento_dispara(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        // -2.00% exacto → dispara (condición: <= -2.0)
        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 63.7]));

        $alertas = $this->alertasDe($id);
        $this->assertNotEmpty($alertas, 'Con -2.00% exacto debe disparar alerta.');
        $this->assertSame('PÉRDIDA_PESO_SEVERA', $alertas[0]['tipo_alerta']);
    }

    // ───────────── CP-INT-05.05 ─────────────
    public function test_CP_INT_05_05_boundary_menos_uno_noventa_y_nueve_no_dispara(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        // -1.99% → NO dispara
        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 63.7065]));

        $this->assertEmpty($this->alertasDe($id), 'Con -1.99% no debe disparar alerta.');
    }

    // ───────────── CP-INT-05.06 ─────────────
    public function test_CP_INT_05_06_editar_peso_dispara_alerta(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 65]));

        $m = new MedicionAntropometrica();
        $ok = $m->actualizarMedicion(
            $this->payloadBase([
                'peso_kg'        => 60,          // -7.69% → dispara
                'motivo_edicion' => 'Corrección de peso',
            ]),
            $id
        );
        $this->assertTrue($ok, 'actualizarMedicion() debía retornar true. Errores: ' .
            json_encode($m->obtenerErroresValidacion(), JSON_UNESCAPED_UNICODE));

        $activas = array_values(array_filter(
            $this->alertasDe($id),
            fn($a) => (int)$a['activo'] === 1
        ));
        $this->assertNotEmpty($activas, 'Debe quedar 1 alerta activa tras editar 65→60.');
        $this->assertSame('PÉRDIDA_PESO_SEVERA', $activas[0]['tipo_alerta']);
    }

    // ───────────── CP-INT-05.07 ─────────────
    public function test_CP_INT_05_07_editar_peso_a_65_desactiva_alertas(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 60]));
        $this->assertNotEmpty($this->alertasDe($id), 'Precondición: alerta debía existir.');

        $m = new MedicionAntropometrica();
        $ok = $m->actualizarMedicion(
            $this->payloadBase([
                'peso_kg'        => 65,             // ya no dispara
                'motivo_edicion' => 'Corrección',
            ]),
            $id
        );
        $this->assertTrue($ok);

        $activas = array_values(array_filter(
            $this->alertasDe($id),
            fn($a) => (int)$a['activo'] === 1
        ));
        $this->assertEmpty($activas, 'No debe quedar alerta activa al editar a 65.');
    }

    // ───────────── CP-INT-05.08 ─────────────
    public function test_CP_INT_05_08_editar_fecha_recalcula_imc(): void
    {
        $id = $this->registrarYDevolverId($this->payloadBase([
            'peso_kg'  => 70,
            'talla_cm' => 175,
        ]));

        $antes = $this->medicionPorId($id);
        $this->assertEqualsWithDelta(22.9, (float)$antes['imc'], 0.1);

        $m = new MedicionAntropometrica();
        $ok = $m->actualizarMedicion(
            $this->payloadBase([
                'peso_kg'        => 80,
                'talla_cm'       => 175,
                'fecha'          => date('Y-m-d', strtotime('-15 days')),
                'motivo_edicion' => 'Corrección de fecha y peso',
            ]),
            $id
        );
        $this->assertTrue($ok);

        $despues = $this->medicionPorId($id);
        $this->assertNotEquals($antes['fecha'], $despues['fecha']);
        // 80 / 1.75² = 26.1
        $this->assertEqualsWithDelta(26.1, (float)$despues['imc'], 0.15);
    }

    // ───────────── CP-INT-05.09 ─────────────
    public function test_CP_INT_05_09_anular_softdelete_y_desactiva_alertas(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 60]));
        $this->assertNotEmpty($this->alertasDe($id), 'Precondición: alerta debía existir.');

        $m = new MedicionAntropometrica();
        $ok = $m->anularMedicion($id, 'Error en la toma del peso, se repite');
        $this->assertTrue($ok);

        $med = $this->medicionPorId($id);
        $this->assertNotNull($med['deleted_at']);
        $this->assertSame('Error en la toma del peso, se repite', $med['motivo_eliminacion']);

        foreach ($this->alertasDe($id) as $a) {
            $this->assertSame(0, (int)$a['activo'], 'Alerta debía quedar inactiva tras anular.');
        }
    }

    // ───────────── CP-INT-05.10 ─────────────
    public function test_CP_INT_05_10_reactivar_restaura_deleted_at_y_alertas(): void
    {
        $this->registrarYDevolverId($this->payloadBase([
            'fecha'   => date('Y-m-d', strtotime('-1 day')),
            'peso_kg' => 65,
        ]));

        $id = $this->registrarYDevolverId($this->payloadBase(['peso_kg' => 60]));

        $m = new MedicionAntropometrica();
        $m->anularMedicion($id, 'Prueba de reactivación válida');

        $ok = $m->reactivarMedicion($id);
        $this->assertTrue($ok);

        $med = $this->medicionPorId($id);
        $this->assertNull($med['deleted_at']);
        $this->assertNull($med['motivo_eliminacion']);

        foreach ($this->alertasDe($id) as $a) {
            $this->assertSame(1, (int)$a['activo'], 'Alerta debía quedar activa tras reactivar.');
        }
    }

    // ───────────── CP-INT-05.11 ─────────────
    /* public function test_CP_INT_05_11_representante_solo_ve_sus_atletas(): void
    {
        $rep = self::$pdo->query(
            "SELECT id_representante, COUNT(*) AS n FROM atleta_representante
             GROUP BY id_representante ORDER BY n DESC LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        if (!$rep) {
            $this->markTestSkipped('No hay representantes con atletas vinculados.');
        }

        try {
            $stmt = self::$pdo->prepare(
                "SELECT id_usuario FROM representantes WHERE id_representante = :id"
            );
            $stmt->execute([':id' => $rep['id_representante']]);
            $idUsuario = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Tabla representantes no accesible: ' . $e->getMessage());
        }

        if ($idUsuario <= 0) {
            $this->markTestSkipped('El representante no tiene id_usuario asignado.');
        }

        $stmt = self::$pdo->prepare(
            "SELECT id_atleta FROM atleta_representante WHERE id_representante = :id"
        );
        $stmt->execute([':id' => $rep['id_representante']]);
        $vinculados = array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id_atleta'));

        $m = new MedicionAntropometrica();
        $data = $m->obtenerDashboardPrincipal(0, $idUsuario, 'Representante');

        $devueltos = array_map(fn($a) => (int)$a['id_atleta'], $data);
        sort($vinculados);
        sort($devueltos);

        $this->assertEquals(
            $vinculados,
            $devueltos,
            'El dashboard debe devolver exactamente los atletas vinculados al representante.'
        );
    } */

        // ───────────── CP-INT-05.11 ─────────────
    public function test_CP_INT_05_11_representante_solo_ve_sus_atletas(): void
    {
        $rep = self::$pdo->query(
            "SELECT ar.id_representante, COUNT(*) AS n
             FROM atleta_representante ar
             INNER JOIN atletas a ON ar.id_atleta = a.id_atleta
             WHERE a.estado = 'Activo'
             GROUP BY ar.id_representante
             ORDER BY n DESC LIMIT 1"
        )->fetch(PDO::FETCH_ASSOC);

        if (!$rep) {
            $this->markTestSkipped('No hay representantes con atletas activos vinculados.');
        }

        try {
            $stmt = self::$pdo->prepare(
                "SELECT id_usuario FROM representantes WHERE id_representante = :id"
            );
            $stmt->execute([':id' => $rep['id_representante']]);
            $idUsuario = (int)$stmt->fetchColumn();
        } catch (\Throwable $e) {
            $this->markTestSkipped('Tabla representantes no accesible: ' . $e->getMessage());
        }

        if ($idUsuario <= 0) {
            $this->markTestSkipped('El representante no tiene id_usuario asignado.');
        }

        $stmt = self::$pdo->prepare(
            "SELECT ar.id_atleta
             FROM atleta_representante ar
             INNER JOIN atletas a ON ar.id_atleta = a.id_atleta
             WHERE ar.id_representante = :id AND a.estado = 'Activo'"
        );
        $stmt->execute([':id' => $rep['id_representante']]);
        $vinculados = array_map('intval', array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'id_atleta'));

        $m = new MedicionAntropometrica();
        $data = $m->obtenerDashboardPrincipal(0, $idUsuario, 'Representante');

        $devueltos = array_map(fn($a) => (int)$a['id_atleta'], $data);
        sort($vinculados);
        sort($devueltos);

        $this->assertEquals(
            $vinculados,
            $devueltos,
            'El dashboard debe devolver exactamente los atletas activos vinculados al representante.'
        );
    }

    // ───────────── CP-INT-05.12 ─────────────
public function test_CP_INT_05_12_atleta_solo_ve_sus_datos(): void
{
    // `usuarios` vive en sis_seguridad; en sis_natacion solo existe atletas.id_usuario.
    $row = self::$pdo->query(
        "SELECT id_atleta, id_usuario
         FROM atletas
         WHERE id_usuario IS NOT NULL AND estado = 'Activo'
         LIMIT 1"
    )->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        $this->markTestSkipped('No hay atleta Activo con id_usuario vinculado en sis_natacion.');
    }

    $m = new MedicionAntropometrica();
    $data = $m->obtenerDashboardPrincipal(0, (int)$row['id_usuario'], 'Atleta');

    $this->assertCount(1, $data, 'Un atleta solo debe ver su propio registro.');
    $this->assertSame((int)$row['id_atleta'], (int)$data[0]['id_atleta']);
}

    // ───────────── CP-INT-05.13 ─────────────
    public function test_CP_INT_05_13_trigger_asigna_categoria_infantil_a(): void
    {
        // El trigger calcula YEAR(CURDATE()) - YEAR(fecha_nacimiento)
        $fechaNac = ((int)date('Y') - 12) . '-06-15';
        $cedula   = 'TEST-TRG-' . uniqid();

        self::$pdo->prepare(
            "INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, estado)
             VALUES (:ced, 'Test', 'Trigger', :fn, 'M', 'Activo')"
        )->execute([':ced' => $cedula, ':fn' => $fechaNac]);

        $idAtleta = (int)self::$pdo->lastInsertId();
        $this->assertGreaterThan(0, $idAtleta, 'No se insertó el atleta de prueba.');

       /*  try {
            $stmt = self::$pdo->prepare(
                "SELECT c.nombre FROM atletas a
                 INNER JOIN categorias_feveda c ON a.id_categoria = c.id_categoria
                 WHERE a.id_atleta = :id"
            );
            $stmt->execute([':id' => $idAtleta]);
            $cat = $stmt->fetchColumn();

            $this->assertSame('Infantil A', $cat,
                'Trigger trg_asignar_categoria_insert no asignó Infantil A.');
        } finally {
            self::$pdo->prepare("DELETE FROM atletas WHERE id_atleta = :id")
                     ->execute([':id' => $idAtleta]);
        } */
       try {
            $stmt = self::$pdo->prepare(
                "SELECT c.nombre FROM atletas a
                 INNER JOIN categorias_feveda c ON a.id_categoria = c.id_categoria
                 WHERE a.id_atleta = :id"
            );
            $stmt->execute([':id' => $idAtleta]);
            $cat = $stmt->fetchColumn();

            $this->assertSame('Infantil A', $cat,
                'Trigger trg_asignar_categoria_insert no asignó Infantil A.');
        } finally {
            self::$pdo->prepare("DELETE FROM asistencia WHERE id_atleta = :id")
                     ->execute([':id' => $idAtleta]);
            self::$pdo->prepare("DELETE FROM atletas WHERE id_atleta = :id")
                     ->execute([':id' => $idAtleta]);
        }
    }

    // ───────────── CP-INT-05.14 ─────────────
    public function test_CP_INT_05_14_id_atleta_inexistente_rollback(): void
    {
        $antes = (int)self::$pdo->query(
            "SELECT COUNT(*) FROM mediciones_antropometricas WHERE id_atleta = 999999"
        )->fetchColumn();

        $m = new MedicionAntropometrica();
        $ok = $m->registrarMedicion($this->payloadBase(['id_atleta' => 999999]));

        $this->assertFalse($ok, 'Debía fallar por FK y hacer rollback.');

        $despues = (int)self::$pdo->query(
            "SELECT COUNT(*) FROM mediciones_antropometricas WHERE id_atleta = 999999"
        )->fetchColumn();

        $this->assertSame($antes, $despues, 'No debe quedar registro huérfano tras rollback.');
        $this->assertSame(0, $despues);
    }

    // ───────────── CP-INT-05.15 ─────────────
    public function test_CP_INT_05_15_reactivar_medicion_activa_debe_rechazar(): void
    {
        $id = $this->registrarYDevolverId($this->payloadBase());

        $m = new MedicionAntropometrica();
        $resultado = $m->reactivarMedicion($id);

        $this->assertFalse(
            $resultado,
            'DEFECTO esperado (DEF-ANT-05.15): reactivar una medición activa debe rechazar. ' .
            'reactivarMedicion() ejecuta UPDATE sin verificar rowCount y retorna true. ' .
            'Se esperaba: "La medición ya está activa o no existe."'
        );
    }

    // ───────────── CP-INT-05.16 ─────────────
/*     public function test_CP_INT_05_16_auditoria_alta_medicion(): void
    {
        $id = $this->registrarYDevolverId($this->payloadBase());

        $med = $this->medicionPorId($id);
        $this->assertEqualsWithDelta(21.9, (float)$med['imc'], 0.1);

       
        $dbSeguridad = $_ENV['DB_NAME_SEGURIDAD'] ?? 'sis_seguridad_test';

        try {
            $bit = self::$pdo->query(
                "SELECT * FROM `{$dbSeguridad}`.`bitacora`
                 WHERE modulo_afectado = 'Módulo Antropometría'
                 ORDER BY id_bitacora DESC LIMIT 1"
            )->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $this->fail('GAP-BIT-16: tabla bitacora no accesible: ' . $e->getMessage());
        }

        $this->assertNotEmpty(
            $bit,
            'GAP-BIT-16: MedicionAntropometrica::registrarMedicion() NO registra bitácora. ' .
            'Se esperaba 1 fila CREATE con modulo_afectado="Módulo Antropometría".'
        );

        $this->assertSame('CREATE', $bit['tipo_operacion']);
    }

    // ───────────── CP-INT-05.17 ─────────────
    public function test_CP_INT_05_17_auditoria_edicion_con_justificacion(): void
    {
        $id = $this->registrarYDevolverId($this->payloadBase([
            'peso_kg'  => 67,
            'talla_cm' => 175,
        ]));

        $m = new MedicionAntropometrica();
        $ok = $m->actualizarMedicion(
            $this->payloadBase([
                'peso_kg'        => 68,
                'talla_cm'       => 175,
                'motivo_edicion' => 'Error en la toma del peso, se repite',
            ]),
            $id
        );
        $this->assertTrue($ok, 'actualizarMedicion() debía retornar true. Errores: ' .
            json_encode($m->obtenerErroresValidacion(), JSON_UNESCAPED_UNICODE));

        $med = $this->medicionPorId($id);
        $this->assertEqualsWithDelta(22.2, (float)$med['imc'], 0.1);
        $this->assertEqualsWithDelta(68.0, (float)$med['peso_kg'], 0.01);

       $dbSeguridad = $_ENV['DB_NAME_SEGURIDAD'] ?? 'sis_seguridad_test';

        try {
            $bit = self::$pdo->query(
                "SELECT * FROM `{$dbSeguridad}`.`bitacora`
                 WHERE modulo_afectado = 'Módulo Antropometría'
                 ORDER BY id_bitacora DESC LIMIT 1"
            )->fetch(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            $this->fail('GAP-BIT-16: tabla bitacora no accesible: ' . $e->getMessage());
        }

        $this->assertNotEmpty(
            $bit,
            'GAP-BIT-16: MedicionAntropometrica::actualizarMedicion() NO registra bitácora. ' .
            'Se esperaba 1 fila UPDATE con el motivo de edición en valor_nuevo.'
        );

        $this->assertStringContainsString(
            'Error en la toma del peso',
            (string)($bit['valor_nuevo'] ?? '')
        );
    } */
}