<?php
/* 
namespace Tests\Integration\Marcas;

use GrupoProyecto\SisBiomec\modelo\Marca;
use PHPUnit\Framework\TestCase;
use PDO;

class MarcaIntegrationTest extends TestCase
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
        // 🔍 SOLUCIÓN: Consultamos la fecha real de la sesión 8 en la BD
        $stmt = self::$pdo->query("SELECT fecha FROM sesiones WHERE id_sesion = 8");
        $fechaRealSesion = $stmt->fetchColumn();

        // Si por alguna razón la tabla sesiones no devuelve nada, usamos la fecha por defecto
        if (!$fechaRealSesion) {
            $fechaRealSesion = '2026-11-09'; 
        }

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
            'fecha'               => $fechaRealSesion, // 👈 Inyectamos la fecha exacta de la sesión
            'splits'              => [25 => '15.00', 50 => '15.00', 75 => '15.00', 100 => '15.00'],
            'virajes'             => [],
            'brazadas_por_largo'  => 16,
            'observaciones'       => 'TestIntegracion'
        ], $overrides);
    }

    public function test_CP_INT_06_01_fraude_logistico_asistencia(): void
    {
        $payloadInvalido = $this->payloadBase(['id_atleta' => 17]); // Atleta 17 está Ausente
        $marca = new Marca();
        $marca->setAtributos($payloadInvalido);
        $resultado = $marca->getRegistrarMarca();

        $this->assertFalse($resultado, 'FALLO: El sistema permitió registrar una marca de un atleta Ausente.');
        $errores = $marca->obtenerErrores();
        $this->assertStringContainsString('Fraude Logístico', json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.02: Fraude Logístico (Evento - Inscripción)
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_02_fraude_logistico_evento(): void
    {
        // Atleta 13 NO está inscrito en el Evento 1 (REGIONAL)
        $payloadInvalido = $this->payloadBase([
            'id_sesion' => null,
            'id_evento' => 1,
            'id_atleta' => 13,
            'fecha'     => '2026-09-15' // Fecha dentro del rango del Evento 1
        ]);

        $marca = new Marca();
        $marca->setAtributos($payloadInvalido);
        $resultado = $marca->getRegistrarMarca();

        $this->assertFalse($resultado, 'FALLO: El sistema permitió registrar una marca de un atleta no inscrito.');
        $errores = $marca->obtenerErrores();
        $this->assertStringContainsString('Fraude Logístico', json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    public function test_CP_INT_06_03_recalcular_pb(): void
    {
        $marca = new Marca();
        $marca->setAtributos($this->payloadBase([
            'tiempo_final_seg' => '55.50',
            'splits' => [25 => '13.50', 50 => '14.00', 75 => '14.00', 100 => '14.00']
        ]));
        
        // 🚨 DIAGNÓSTICO: Si falla, imprimimos los errores exactos
        $creado = $marca->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA. Errores del modelo: ' . json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        
        self::$idMarcaCreada = $marca->getCampo('id_marca');

        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = " . (int)self::$idMarcaCreada);
        $this->assertEquals(1, $stmt->fetchColumn(), 'FALLO: La nueva marca no se marcó como PB.');

        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = 1");
        $this->assertEquals(0, $stmt->fetchColumn(), 'FALLO: La marca antigua no perdió el PB.');
    }

    public function test_CP_INT_06_04_anular_pb_y_autoreparacion(): void
    {
        $m = new Marca(); 
        $m->setAtributos($this->payloadBase([
            'tiempo_final_seg' => '54.00',
            'splits' => [25 => '13.00', 50 => '13.50', 75 => '13.50', 100 => '14.00']
        ])); 
        
        $creado = $m->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA (Para anular). Errores: ' . json_encode($m->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        $idNuevaPb = $m->getCampo('id_marca');

        $mEliminar = new Marca();
        $mEliminar->setAtributos(['id_marca' => $idNuevaPb, 'motivo_eliminacion' => 'Prueba de auto-reparacion']);
        
        $eliminado = $mEliminar->getEliminarMarca();
        if (!$eliminado) {
            $this->fail('FALLÓ AL ANULAR LA MARCA. Errores: ' . json_encode($mEliminar->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }

        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = 1");
        $this->assertEquals(1, $stmt->fetchColumn(), 'FALLO: La marca anterior no recuperó el PB tras la anulación.');

        self::$pdo->exec("DELETE FROM marcas_splits WHERE id_marca = " . (int)$idNuevaPb);
        self::$pdo->exec("DELETE FROM marcas WHERE id_marca = " . (int)$idNuevaPb);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.05: Reactivar Marca y recalcular PB
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_05_reactivar_marca_y_pb(): void
    {
        // 1. Creamos una marca rápida (52.00s) y la coronamos como PB
        $m = new Marca(); 
        $m->setAtributos($this->payloadBase([
            'tiempo_final_seg' => '52.00',
            'splits' => [25 => '12.50', 50 => '13.00', 75 => '13.00', 100 => '13.50']
        ])); 
        $creado = $m->getRegistrarMarca();
        if (!$creado) { $this->fail('FALLÓ AL CREAR LA MARCA.'); }
        self::$idMarcaCreada = $m->getCampo('id_marca');

        // 2. La anulamos
        $mEliminar = new Marca();
        $mEliminar->setAtributos(['id_marca' => self::$idMarcaCreada, 'motivo_eliminacion' => 'Prueba de reactivacion']);
        $mEliminar->getEliminarMarca();

        // 3. La reactivamos
        $mReactivar = new Marca();
        // Asumimos que el método se llama getReactivarMarca() o reactivarMarca()
        $mReactivar->setAtributos(['id_marca' => self::$idMarcaCreada]);
        
        // Nota: Ajusta el nombre del método si en tu modelo se llama diferente (ej. activarMarca())
        $reactivado = $mReactivar->getReactivarMarca(); 
        
        if (!$reactivado) {
            $this->fail('FALLÓ AL REACTIVAR LA MARCA. Errores: ' . json_encode($mReactivar->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }

        // 4. Verificamos que volvió a ser Activo y recuperó el PB
        $stmt = self::$pdo->query("SELECT estado, es_pb FROM marcas WHERE id_marca = " . (int)self::$idMarcaCreada);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals('Activo', $resultado['estado'], 'FALLO: La marca no volvió a estado Activo.');
        $this->assertEquals(1, $resultado['es_pb'], 'FALLO: La marca reactivada no recuperó el PB.');
    }
   
} */



namespace Tests\Integration\Marcas;

use GrupoProyecto\SisBiomec\modelo\Marca;
use PHPUnit\Framework\TestCase;
use PDO;

class MarcaIntegrationTest extends TestCase
{
    private static $pdo;
    private static $idMarcaCreada = null;

    /**
     * Contexto fijo de las pruebas de PB (100m Libre, piscina 50m, atleta 13).
     * Si algún test necesita otro contexto, se sobreescribe por método.
     */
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

        // Sanity check: evitar correr contra la BD equivocada
        $db = self::$pdo->query('SELECT DATABASE()')->fetchColumn();
        if (strpos($db, '_test') === false) {
            throw new \RuntimeException(
                "ALERTA: los tests apuntan a '$db'. Se esperaba una BD '*_test'."
            );
        }

        // Auto-reparar PB por si una corrida previa dejó basura
        self::recalcularPBContexto(self::CTX_PB);
    }

    public static function tearDownAfterClass(): void
    {
        // Al terminar la clase, dejamos el PB en su estado canónico
        self::recalcularPBContexto(self::CTX_PB);
    }

    protected function setUp(): void
    {
        self::$idMarcaCreada = null;
    }

    protected function tearDown(): void
    {
        if (self::$idMarcaCreada) {
            self::$pdo->exec("DELETE FROM marcas_splits WHERE id_marca = " . (int)self::$idMarcaCreada);
            self::$pdo->exec("DELETE FROM marcas_swolf  WHERE id_marca = " . (int)self::$idMarcaCreada);
            self::$pdo->exec("DELETE FROM marcas        WHERE id_marca = " . (int)self::$idMarcaCreada);
            self::$idMarcaCreada = null;
        }
    }

    // ─────────────────────────────────────────────────────────────
    // Helpers de estado de PB
    // ─────────────────────────────────────────────────────────────

    /**
     * Devuelve la marca con es_pb=1 del contexto. Si no existe,
     * primero recalcula y luego reintenta. Es el "auto-healing".
     */
    private function obtenerPBActual(array $ctx = self::CTX_PB): array
    {
        $pb = $this->queryPB($ctx);
        if (!$pb) {
            self::recalcularPBContexto($ctx);
            $pb = $this->queryPB($ctx);
        }
        if (!$pb) {
            throw new \RuntimeException(
                'No hay PB de referencia en el contexto ' . json_encode($ctx) .
                '. La BD no tiene marcas activas para auto-reparar.'
            );
        }
        return $pb;
    }

    private function queryPB(array $ctx): ?array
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

    /**
     * Recalcula el PB del contexto: marca todas como es_pb=0 y corona
     * la más rápida de las Activas. Idempotente y seguro de llamar siempre.
     */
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

    private function construirSplitsCuartos(float $tiempoFinal): array
    {
        $c = round($tiempoFinal / 4, 2);
        return [
            25  => (string) $c,
            50  => (string) $c,
            75  => (string) $c,
            100 => (string) $c,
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
            'observaciones'       => 'TestIntegracion',
        ], $overrides);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.01: Fraude logístico (Asistencia)
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_01_fraude_logistico_asistencia(): void
    {
        $payloadInvalido = $this->payloadBase(['id_atleta' => 17]); // Atleta 17 Ausente en sesión 8
        $marca = new Marca();
        $marca->setAtributos($payloadInvalido);
        $resultado = $marca->getRegistrarMarca();

        $this->assertFalse($resultado, 'FALLO: El sistema permitió registrar una marca de un atleta Ausente.');
        $this->assertStringContainsString(
            'Fraude Logístico',
            json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.02: Fraude logístico (Evento - Inscripción)
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_02_fraude_logistico_evento(): void
    {
        $payloadInvalido = $this->payloadBase([
            'id_sesion' => null,
            'id_evento' => 1,
            'id_atleta' => 13,
            'fecha'     => '2026-09-15',
        ]);

        $marca = new Marca();
        $marca->setAtributos($payloadInvalido);
        $resultado = $marca->getRegistrarMarca();

        $this->assertFalse($resultado, 'FALLO: El sistema permitió registrar una marca de un atleta no inscrito.');
        $this->assertStringContainsString(
            'Fraude Logístico',
            json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE)
        );
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.03: Recalcular PB al crear una marca más rápida
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_03_recalcular_pb(): void
    {
        $pbActual    = $this->obtenerPBActual();
        $tiempoNuevo = (float) $pbActual['tiempo_final_seg'] - 2.0; // 2s mejor → PB garantizado

        $marca = new Marca();
        $marca->setAtributos($this->payloadBase([
            'tiempo_final_seg' => (string) $tiempoNuevo,
            'splits'           => $this->construirSplitsCuartos($tiempoNuevo),
        ]));

        $creado = $marca->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA. Errores: ' . json_encode($marca->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        self::$idMarcaCreada = $marca->getCampo('id_marca');

        // La nueva debe ser PB=1
        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = " . (int) self::$idMarcaCreada);
        $this->assertEquals(1, $stmt->fetchColumn(), 'FALLO: La nueva marca no se marcó como PB.');

        // La anterior debe perder el título
        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = " . (int) $pbActual['id_marca']);
        $this->assertEquals(0, $stmt->fetchColumn(), 'FALLO: El PB anterior no perdió el título.');
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.04: Anular PB y auto-reparación
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_04_anular_pb_y_autoreparacion(): void
    {
        $pbActual    = $this->obtenerPBActual();
        $tiempoNuevo = (float) $pbActual['tiempo_final_seg'] - 2.0;

        $m = new Marca();
        $m->setAtributos($this->payloadBase([
            'tiempo_final_seg' => (string) $tiempoNuevo,
            'splits'           => $this->construirSplitsCuartos($tiempoNuevo),
        ]));

        $creado = $m->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA. Errores: ' . json_encode($m->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        // ✅ CRÍTICO: registrar en la propiedad estática para que tearDown la borre
        self::$idMarcaCreada = $m->getCampo('id_marca');

        $mEliminar = new Marca();
        $mEliminar->setAtributos([
            'id_marca'            => self::$idMarcaCreada,
            'motivo_eliminacion'  => 'Prueba de auto-reparacion',
        ]);
        $eliminado = $mEliminar->getEliminarMarca();
        if (!$eliminado) {
            $this->fail('FALLÓ AL ANULAR LA MARCA. Errores: ' . json_encode($mEliminar->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }

        // El PB anterior debe recuperar el título
        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = " . (int) $pbActual['id_marca']);
        $this->assertEquals(1, $stmt->fetchColumn(), 'FALLO: La marca anterior no recuperó el PB tras la anulación.');

        // La marca anulada debe quedar en Inactivo con su motivo
        $stmt = self::$pdo->query("
            SELECT estado, motivo_eliminacion FROM marcas WHERE id_marca = " . (int) self::$idMarcaCreada
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('Inactivo', $row['estado'], 'FALLO: La marca no quedó en Inactivo.');
        $this->assertEquals('Prueba de auto-reparacion', $row['motivo_eliminacion'],
            'FALLO: No se guardó el motivo de eliminación.');

        // tearDown hará el DELETE físico
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-06.05: Reactivar marca y recalcular PB
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_06_05_reactivar_marca_y_pb(): void
    {
        $pbActual    = $this->obtenerPBActual();
        $tiempoNuevo = (float) $pbActual['tiempo_final_seg'] - 2.0;

        // 1. Crear la marca rápida
        $m = new Marca();
        $m->setAtributos($this->payloadBase([
            'tiempo_final_seg' => (string) $tiempoNuevo,
            'splits'           => $this->construirSplitsCuartos($tiempoNuevo),
        ]));
        $creado = $m->getRegistrarMarca();
        if (!$creado) {
            $this->fail('FALLÓ AL CREAR LA MARCA. Errores: ' . json_encode($m->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        self::$idMarcaCreada = $m->getCampo('id_marca');

        // 2. Anular (el PB original vuelve)
        $mEliminar = new Marca();
        $mEliminar->setAtributos([
            'id_marca'           => self::$idMarcaCreada,
            'motivo_eliminacion' => 'Prueba de reactivacion',
        ]);
        if (!$mEliminar->getEliminarMarca()) {
            $this->fail('FALLÓ AL ANULAR. Errores: ' . json_encode($mEliminar->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }

        // 3. Reactivar
        $mReactivar = new Marca();
        $mReactivar->setAtributos(['id_marca' => self::$idMarcaCreada]);
        if (!$mReactivar->getReactivarMarca()) {
            $this->fail('FALLÓ AL REACTIVAR. Errores: ' . json_encode($mReactivar->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }

        // 4. Debe estar Activo y ser PB=1
        $stmt = self::$pdo->query("
            SELECT estado, es_pb FROM marcas WHERE id_marca = " . (int) self::$idMarcaCreada
        );
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('Activo', $row['estado'], 'FALLO: No volvió a Activo.');
        $this->assertEquals(1, $row['es_pb'], 'FALLO: No recuperó el PB.');

        // 5. Y el PB anterior perdió el título
        $stmt = self::$pdo->query("SELECT es_pb FROM marcas WHERE id_marca = " . (int) $pbActual['id_marca']);
        $this->assertEquals(0, $stmt->fetchColumn(), 'FALLO: El PB anterior no fue destronado.');
    }

    
}