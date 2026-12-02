<?php



/* 
namespace Tests\Integration\Marcas;

use GrupoProyecto\SisBiomec\modelo\Marca;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PDO;

class MarcaUnitWithDbTest extends TestCase
{
    private static $pdo;
    private static $idMarcaCreada = null;

   public static function setUpBeforeClass(): void
    {
        $marcaBase = new Marca();
        $ref = new \ReflectionClass(\GrupoProyecto\SisBiomec\modelo\Conexion::class);
        $prop = $ref->getProperty('pdo'); // Usa 'conex1' si tu propiedad en Conexion se llama conex1
        $prop->setAccessible(true);
        self::$pdo = $prop->getValue($marcaBase);
    }

    protected function setUp(): void
    {
        self::$idMarcaCreada = null;
    }

    protected function tearDown(): void
    {
        if (self::$idMarcaCreada) {
            self::$pdo->exec("DELETE FROM marcas_splits WHERE id_marca = " . (int)self::$idMarcaCreada);
            self::$pdo->exec("DELETE FROM marcas_swolf WHERE id_marca = " . (int)self::$idMarcaCreada);
            self::$pdo->exec("DELETE FROM marcas WHERE id_marca = " . (int)self::$idMarcaCreada);
            self::$idMarcaCreada = null;
        }
    }

    private function payloadBase(array $overrides = []): array
    {
        $stmt = self::$pdo->query("SELECT fecha FROM sesiones WHERE id_sesion = 8");
        $fechaRealSesion = $stmt->fetchColumn() ?: '2026-11-09';

        return array_merge([
            'id_atleta'           => 13,
            'id_sesion'           => 8,
            'id_evento'           => null,
            'estilo'              => 'Libre',
            'distancia_m'         => 100,
            'tipo_piscina'        => '50m',
            'tiempo_final_seg'    => '60.00',
            'tiempo_reaccion_seg' => '0.65',
            'nivel_evento'        => 'Control',
            'fecha'               => $fechaRealSesion,
            'splits'              => [25 => '15.00', 50 => '15.00', 75 => '15.00', 100 => '15.00'],
            'virajes'             => [],
            'brazadas_por_largo'  => 16,
            'observaciones'       => 'TestUnitWithDb'
        ], $overrides);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-07.01: Cálculo automático SWOLF
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-07.01: Cálculo automático SWOLF')]
    public function test_CP_UNI_07_01_swolf_calculo(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase([
            'tiempo_final_seg'   => '60.00',
            'brazadas_por_largo' => 16,
            'splits'             => [25 => '15.00', 50 => '15.00', 75 => '15.00', 100 => '15.00'],
        ]));

        $this->assertTrue($marca->getRegistrarMarca(), 'FALLO: No se pudo registrar la marca.');
        self::$idMarcaCreada = $marca->getCampo('id_marca');

        $stmt = self::$pdo->prepare("SELECT num_brazadas, swolf FROM marcas_swolf WHERE id_marca = :id");
        $stmt->execute([':id' => self::$idMarcaCreada]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($resultado, 'FALLO: No se generó fila en marcas_swolf.');
        $this->assertEquals(16, (int)$resultado['num_brazadas']);
        $this->assertEquals(46, (int)$resultado['swolf'], 'SWOLF esperado 46 = (60/2) + 16');
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-07.02: Sin brazadas → no genera SWOLF
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-07.02: Sin brazadas no genera SWOLF')]
    public function test_CP_UNI_07_02_sin_brazadas_no_swolf(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase(['brazadas_por_largo' => '']));

        $this->assertTrue($marca->getRegistrarMarca(), 'FALLO: No debería fallar por no tener brazadas.');
        self::$idMarcaCreada = $marca->getCampo('id_marca');

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas_swolf WHERE id_marca = :id");
        $stmt->execute([':id' => self::$idMarcaCreada]);
        $this->assertEquals(0, (int)$stmt->fetchColumn(), 'FALLO: Se generó SWOLF sin brazadas.');

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas WHERE id_marca = :id");
        $stmt->execute([':id' => self::$idMarcaCreada]);
        $this->assertEquals(1, (int)$stmt->fetchColumn(), 'FALLO: La marca no se guardó.');
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-06.19: Update de marca inexistente
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-06.19: Actualizar marca inexistente debe rechazarse')]
    public function test_CP_UNI_06_19_update_inexistente(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase(['id_marca' => 999999]));

        $resultado = $marca->getActualizarMarca();

        $this->assertFalse($resultado, 'FALLO: El sistema aceptó un UPDATE sobre un ID inexistente.');

        $errores = $marca->obtenerErrores();
        $this->assertArrayHasKey('id_marca', $errores);
        $this->assertStringContainsString('no existe', json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-06.25: Borrado de splits en actualización
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-06.25: Borrado de splits al actualizar sin enviarlos')]
    public function test_CP_UNI_06_25_borrar_splits_al_actualizar(): void
    {
        // 1. Crear marca con 4 splits
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase([
            'tiempo_final_seg' => '58.00',
            'splits'           => [25 => '14.50', 50 => '14.50', 75 => '14.50', 100 => '14.50'],
        ]));
        $this->assertTrue($marca->getRegistrarMarca(), 'FALLO: No se pudo crear la marca inicial.');
        $idMarca = $marca->getCampo('id_marca');
        self::$idMarcaCreada = $idMarca;

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas_splits WHERE id_marca = :id");
        $stmt->execute([':id' => $idMarca]);
        $this->assertEquals(4, (int)$stmt->fetchColumn(), 'FALLO: La marca inicial no tiene 4 splits.');

        // 2. Actualizar SIN splits
        $marcaUpdate = new Marca();
        $marcaUpdate->setAtributos($this->payloadBase([
            'id_marca'         => $idMarca,
            'tiempo_final_seg' => '57.00',
            'splits'           => [],
        ]));

        $this->assertTrue($marcaUpdate->getActualizarMarca(), 'FALLO: No se pudo actualizar la marca.');

        // 3. Verificar borrado de splits
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas_splits WHERE id_marca = :id");
        $stmt->execute([':id' => $idMarca]);
        $this->assertEquals(0, (int)$stmt->fetchColumn(), 'FALLO: Los splits huérfanos no se borraron.');

        // 4. Verificar actualización de tiempo
        $stmt = self::$pdo->prepare("SELECT tiempo_final_seg FROM marcas WHERE id_marca = :id");
        $stmt->execute([':id' => $idMarca]);
        $this->assertEquals(57.00, (float)$stmt->fetchColumn(), 'FALLO: El tiempo final no se actualizó.');
    }
}  */


namespace Tests\Integration\Marcas;

use GrupoProyecto\SisBiomec\modelo\Marca;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;
use PDO;

/**
 * Tests marcados como "UNI" en la matriz pero que requieren conexión a BD
 * porque realizan INSERT/SELECT/DELETE sobre marcas, marcas_splits y marcas_swolf.
 * Se ubican en Integration para mantener la coherencia con la infraestructura.
 */
class MarcaUnitWithDbTest extends TestCase
{
    private static $pdo;
    private static $idMarcaCreada = null;

    /** Contexto fijo de pruebas de PB (mismo que MarcaIntegrationTest). */
    private const CTX_PB = [
        'id_atleta'     => 13,
        'estilo'        => 'Libre',
        'distancia_m'   => 100,
        'tipo_piscina'  => '50m',
    ];

    public static function setUpBeforeClass(): void
    {
        $marcaBase = new Marca();
        $ref  = new \ReflectionClass(\GrupoProyecto\SisBiomec\modelo\Conexion::class);
        $prop = $ref->getProperty('pdo');
        $prop->setAccessible(true);
        self::$pdo = $prop->getValue($marcaBase);

        if (!self::$pdo instanceof PDO) {
            throw new \RuntimeException(
                'No se pudo obtener la conexión PDO por reflexión. ' .
                'Verifica que la propiedad "pdo" de Conexion sea accesible.'
            );
        }

        // Sanity check: nunca correr contra producción
        $db = self::$pdo->query('SELECT DATABASE()')->fetchColumn();
        if (strpos($db, '_test') === false) {
            throw new \RuntimeException(
                "ALERTA: los tests apuntan a '$db'. Se esperaba una BD '*_test'."
            );
        }

        // Auto-reparar PB por si una corrida previa dejó basura
        self::asegurarFixturesBase();
        self::recalcularPBContexto(self::CTX_PB);
    }

    public static function tearDownAfterClass(): void
    {
        // Dejar el PB en su estado canónico al terminar
        self::recalcularPBContexto(self::CTX_PB);
    }

    protected function setUp(): void
    {
        self::$idMarcaCreada = null;
    }

    protected function tearDown(): void
    {
        if (self::$idMarcaCreada) {
            self::$pdo->exec("DELETE FROM marcas_splits WHERE id_marca = " . (int) self::$idMarcaCreada);
            self::$pdo->exec("DELETE FROM marcas_swolf  WHERE id_marca = " . (int) self::$idMarcaCreada);
            self::$pdo->exec("DELETE FROM marcas        WHERE id_marca = " . (int) self::$idMarcaCreada);
            self::$idMarcaCreada = null;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers de estado de PB (compartidos con MarcaIntegrationTest)
    // ─────────────────────────────────────────────────────────────

    private function queryPB(array $ctx = self::CTX_PB): ?array
    {
        $stmt = self::$pdo->prepare("
            SELECT id_marca, tiempo_final_seg
            FROM marcas
            WHERE id_atleta = :id_atleta
              AND estilo = :estilo
              AND distancia_m = :distancia
              AND tipo_piscina = :piscina
              AND estado = 'Activo'
              AND es_pb = 1
            LIMIT 1
        ");
        $stmt->execute([
            ':id_atleta'    => $ctx['id_atleta'],
            ':estilo'       => $ctx['estilo'],
            ':distancia'    => $ctx['distancia_m'],
            ':piscina'      => $ctx['tipo_piscina'],
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private function obtenerPBActual(array $ctx = self::CTX_PB): array
    {
        $pb = $this->queryPB($ctx);
        if (!$pb) {
            self::recalcularPBContexto($ctx);
            $pb = $this->queryPB($ctx);
        }
        if (!$pb) {
            throw new \RuntimeException(
                'No hay PB de referencia en el contexto ' . json_encode($ctx) . '.'
            );
        }
        return $pb;
    }

    private static function recalcularPBContexto(array $ctx): void
    {
        self::$pdo->prepare("
            UPDATE marcas SET es_pb = 0
            WHERE id_atleta = :id_atleta
              AND estilo = :estilo
              AND distancia_m = :distancia
              AND tipo_piscina = :piscina
        ")->execute([
            ':id_atleta'    => $ctx['id_atleta'],
            ':estilo'       => $ctx['estilo'],
            ':distancia'    => $ctx['distancia_m'],
            ':piscina'      => $ctx['tipo_piscina'],
        ]);

        self::$pdo->prepare("
            UPDATE marcas SET es_pb = 1
            WHERE id_marca = (
                SELECT id_marca FROM (
                    SELECT id_marca FROM marcas
                    WHERE id_atleta = :id_atleta
                      AND estilo = :estilo
                      AND distancia_m = :distancia
                      AND tipo_piscina = :piscina
                      AND estado = 'Activo'
                    ORDER BY tiempo_final_seg ASC
                    LIMIT 1
                ) AS t
            )
        ")->execute([
            ':id_atleta'    => $ctx['id_atleta'],
            ':estilo'       => $ctx['estilo'],
            ':distancia'    => $ctx['distancia_m'],
            ':piscina'      => $ctx['tipo_piscina'],
        ]);
    }

    /**
     * Garantiza que en la BD de pruebas exista la sesión 8 y que el atleta 13
     * figure como 'Presente' (precondición de payloadBase).
     */
   /*  private static function asegurarAsistenciaContexto(): void
    {
        $stmt = self::$pdo->query("SELECT fecha FROM sesiones WHERE id_sesion = 8");
        $fecha = $stmt->fetchColumn();

        if (!$fecha) {
            throw new \RuntimeException(
                'Falta el fixture base: no existe id_sesion = 8 en la tabla sesiones de la BD *_test.'
            );
        }

        self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = 8 AND id_atleta = 13");

        $ins = self::$pdo->prepare("
            INSERT INTO asistencia (id_atleta, id_sesion, fecha, tipo, estado, justificacion)
            VALUES (13, 8, :fecha, 'Manual', 'Presente', 'Fixture PHPUnit')
        ");
        $ins->execute([':fecha' => $fecha]);
    } */

        /**
     * Garantiza de forma idempotente que existan todos los registros padre
     * necesarios en *_test (incluso si otras suites hicieron TRUNCATE previo).
     */
    private static function asegurarFixturesBase(): void
    {
        // 1. Catálogo y personal base (edad 9 en 2026 cumple el trigger trg_asignar_categoria_insert)
        self::$pdo->exec("
            INSERT IGNORE INTO categorias_feveda (id_categoria, nombre, edad_minima, edad_maxima, activa)
            VALUES (1, 'Infantil', 8, 10, 1)
        ");

        self::$pdo->exec("
            INSERT IGNORE INTO entrenador (id_entrenador, cedula, nombres, apellidos, fecha_nacimiento, genero, correo, telefono, direccion, estado)
            VALUES (1, 'V-12345678', 'Ana', 'Pérez', '1990-01-01', 'F', 'ana@test.com', '04141234567', 'Calle Falsa 123', 'Activo')
        ");

        self::$pdo->exec("
            INSERT IGNORE INTO grupos_entrenamiento (id_grupo, nombre, descripcion, id_entrenador, activo)
            VALUES (1, 'Grupo Base Test', 'Grupo fixture', 1, 1)
        ");

        // 2. Atletas de prueba: 13 (Presente) y 17 (Ausente)
        self::$pdo->exec("
            INSERT IGNORE INTO atletas (id_atleta, cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
            VALUES
              (13, 'V-13131313', 'Atleta', 'Trece', '2017-05-10', 'M', 'atleta13@test.com', '04141313131', 'Piscina Bolivariana', 'Activo', 1),
              (17, 'V-17171717', 'Atleta', 'Diecisiete', '2017-06-15', 'M', 'atleta17@test.com', '04141717171', 'Piscina Bolivariana', 'Activo', 1)
        ");

        // 3. Sesión 8 y lista de asistencia exacta esperada por CP-INT-06.01..05
        self::$pdo->exec("
            INSERT IGNORE INTO sesiones (id_sesion, id_grupo, fecha, tipo_sesion, duracion_minutos, estado, id_entrenador)
            VALUES (8, 1, '2026-11-09', 'Velocidad', 90, 'Planificada', 1)
        ");

        $fecha = self::$pdo->query("SELECT fecha FROM sesiones WHERE id_sesion = 8")->fetchColumn();

        self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = 8 AND id_atleta IN (13, 17)");
        $insAsis = self::$pdo->prepare("
            INSERT INTO asistencia (id_atleta, id_sesion, fecha, tipo, estado, justificacion)
            VALUES
              (13, 8, :f1, 'Manual', 'Presente', 'Fixture PHPUnit'),
              (17, 8, :f2, 'Manual', 'Ausente', 'Fixture PHPUnit')
        ");
        $insAsis->execute([':f1' => $fecha, ':f2' => $fecha]);

        // 4. Evento 1 sin inscripción del atleta 13 (precondición de CP-INT-06.02)
        self::$pdo->exec("
            INSERT IGNORE INTO eventos (id_evento, nombre, fecha_inicio, fecha_fin, sede, tipo, nivel, organizador, estado)
            VALUES (1, 'REGIONAL', '2026-09-09', '2026-09-30', 'COMPLEJO PISCINAS BOLIVARIANAS', 'Control', 'B', 'FEVEDA', 'En Progreso')
        ");
        self::$pdo->exec("DELETE FROM evento_inscripcion WHERE id_evento = 1 AND id_atleta = 13");

        // 5. Marca base de referencia para cálculo relativo de PB
        self::$pdo->exec("
            INSERT IGNORE INTO marcas (id_marca, id_atleta, id_sesion, id_evento, estilo, distancia_m, tipo_piscina, tiempo_final_seg, nivel_evento, es_pb, fecha, estado)
            VALUES (1, 13, 8, NULL, 'Libre', 100, '50m', 58.00, 'Control', 1, '{$fecha}', 'Activo')
        ");
    }

    /**
     * Construye 4 splits (25, 50, 75, 100) cuya suma sea EXACTAMENTE $tiempoFinal.
     * Ajusta el último split para que no haya desfase por redondeo.
     */
    private function construirSplitsCuartos(float $tiempoFinal): array
    {
        $base  = round($tiempoFinal / 4, 2);
        $resto = round($tiempoFinal - ($base * 3), 2);
        return [
            25  => (string) $base,
            50  => (string) $base,
            75  => (string) $base,
            100 => (string) $resto,
        ];
    }

    private function payloadBase(array $overrides = []): array
    {
        $stmt = self::$pdo->query("SELECT fecha FROM sesiones WHERE id_sesion = 8");
        $fechaRealSesion = $stmt->fetchColumn() ?: '2026-11-09';

        return array_merge([
            'id_atleta'           => 13,
            'id_sesion'           => 8,
            'id_evento'           => null,
            'estilo'              => 'Libre',
            'distancia_m'         => 100,
            'tipo_piscina'        => '50m',
            'tiempo_final_seg'    => '60.00',
            'tiempo_reaccion_seg' => '0.65',
            'nivel_evento'        => 'Control',
            'fecha'               => $fechaRealSesion,
            'splits'              => [25 => '15.00', 50 => '15.00', 75 => '15.00', 100 => '15.00'],
            'virajes'             => [],
            'brazadas_por_largo'  => 16,
            'observaciones'       => 'TestUnitWithDb',
        ], $overrides);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-07.01: Cálculo automático SWOLF
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-07.01: Cálculo automático SWOLF')]
    public function test_CP_UNI_07_01_swolf_calculo(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase([
            'tiempo_final_seg'   => '60.00',
            'brazadas_por_largo' => 16,
            'splits'             => $this->construirSplitsCuartos(60.00),
        ]));

        $creado = $marca->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA. Errores: ' . json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        self::$idMarcaCreada = $marca->getCampo('id_marca');

        $stmt = self::$pdo->prepare("SELECT num_brazadas, swolf FROM marcas_swolf WHERE id_marca = :id");
        $stmt->execute([':id' => self::$idMarcaCreada]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($resultado, 'FALLO: No se generó fila en marcas_swolf.');
        $this->assertEquals(16, (int) $resultado['num_brazadas']);
        $this->assertEquals(46, (int) $resultado['swolf'], 'SWOLF esperado 46 = (60/2) + 16');
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-07.02: Sin brazadas → no genera SWOLF
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-07.02: Sin brazadas no genera SWOLF')]
    public function test_CP_UNI_07_02_sin_brazadas_no_swolf(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase(['brazadas_por_largo' => '']));

        $creado = $marca->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA. Errores: ' . json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        self::$idMarcaCreada = $marca->getCampo('id_marca');

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas_swolf WHERE id_marca = :id");
        $stmt->execute([':id' => self::$idMarcaCreada]);
        $this->assertEquals(0, (int) $stmt->fetchColumn(), 'FALLO: Se generó SWOLF sin brazadas.');

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas WHERE id_marca = :id");
        $stmt->execute([':id' => self::$idMarcaCreada]);
        $this->assertEquals(1, (int) $stmt->fetchColumn(), 'FALLO: La marca no se guardó.');
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-06.19: Update de marca inexistente
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-06.19: Actualizar marca inexistente debe rechazarse')]
    public function test_CP_UNI_06_19_update_inexistente(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase(['id_marca' => 999999]));

        $resultado = $marca->getActualizarMarca();

        // NOTA: este test verifica un GAP documentado en la matriz CP-UNI-06.19.
        // Si el modelo NO valida existencia previa, este test falla intencionalmente.
        // Para la demo: o se corrige el modelo, o se marca como skipDocumentado.
        $this->assertFalse($resultado, 'FALLO: El sistema aceptó un UPDATE sobre un ID inexistente.');

        $errores = $marca->obtenerErrores();
        $this->assertArrayHasKey('id_marca', $errores);
        $this->assertStringContainsString('no existe', json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    // ─────────────────────────────────────────────────────────────
    // CP-UNI-06.25: Borrado de splits en actualización
    // ─────────────────────────────────────────────────────────────
    #[TestDox('CP-UNI-06.25: Borrado de splits al actualizar sin enviarlos')]
    public function test_CP_UNI_06_25_borrar_splits_al_actualizar(): void
    {
        // ✅ Tiempos DINÁMICOS: ambos más lentos que el PB actual → nunca disparan recálculo.
        //    Esto hace el test independiente del estado de la BD.
        $pbActual     = $this->obtenerPBActual();
        $pbSeg        = (float) $pbActual['tiempo_final_seg'];
        $tiempoInicial = round($pbSeg + 3.00, 2); // más lento que PB
        $tiempoUpdate  = round($pbSeg + 2.00, 2); // más rápido que el inicial, pero aún más lento que PB

        // 1. Crear marca con 4 splits
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase([
            'tiempo_final_seg' => (string) $tiempoInicial,
            'splits'           => $this->construirSplitsCuartos($tiempoInicial),
        ]));

        $creado = $marca->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA INICIAL. Errores: ' . json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        $idMarca = $marca->getCampo('id_marca');
        self::$idMarcaCreada = $idMarca;

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas_splits WHERE id_marca = :id");
        $stmt->execute([':id' => $idMarca]);
        $this->assertEquals(4, (int) $stmt->fetchColumn(), 'FALLO: La marca inicial no tiene 4 splits.');

        // 2. Actualizar SIN splits
        $marcaUpdate = new Marca();
        $marcaUpdate->setAtributos($this->payloadBase([
            'id_marca'         => $idMarca,
            'tiempo_final_seg' => (string) $tiempoUpdate,
            'splits'           => [],
        ]));

        $actualizado = $marcaUpdate->getActualizarMarca();
        if (!$actualizado) {
            $this->fail('FALLÓ AL ACTUALIZAR LA MARCA. Errores: ' . json_encode($marcaUpdate->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }

        // 3. Verificar borrado de splits
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM marcas_splits WHERE id_marca = :id");
        $stmt->execute([':id' => $idMarca]);
        $this->assertEquals(0, (int) $stmt->fetchColumn(), 'FALLO: Los splits huérfanos no se borraron.');

        // 4. Verificar actualización de tiempo (dinámico)
        $stmt = self::$pdo->prepare("SELECT tiempo_final_seg FROM marcas WHERE id_marca = :id");
        $stmt->execute([':id' => $idMarca]);
        $this->assertEquals($tiempoUpdate, (float) $stmt->fetchColumn(), 'FALLO: El tiempo final no se actualizó.');
    }
}