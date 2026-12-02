<?php

namespace Tests\Integration\Representante;

use GrupoProyecto\SisBiomec\modelo\Representante;
use PHPUnit\Framework\TestCase;
use PDO;

class RepresentanteIntegrationTest extends TestCase
{
    private static $pdo;

    // Atletas de prueba (se crean en setUpBeforeClass)
    private static $idAtleta1;
    private static $idAtleta2;
    private static $idAtleta3;

    // Cédulas de prueba
    private static $cedulaTest  = 'V-99999901';
    private static $cedulaTest2 = 'V-99999902';

    // Constraints detectados en la BD
    private static $constraints = [];

    // ─────────────────────────────────────────────────────────────
    // SETUP GLOBAL
    // ─────────────────────────────────────────────────────────────
    public static function setUpBeforeClass(): void
    {
        $representanteBase = new Representante();
        $ref  = new \ReflectionClass(\GrupoProyecto\SisBiomec\modelo\Conexion::class);
        $prop = $ref->getProperty('pdo');
        $prop->setAccessible(true);
        self::$pdo = $prop->getValue($representanteBase);

        // 1) Limpieza de restos de corridas anteriores (idempotencia)
        self::limpiarTodo();

        // 2) Verificar constraints necesarios
        self::detectarConstraints();

        // 3) Crear 3 atletas menores de edad (10 años)
        $fechaNac = date('Y-m-d', strtotime('-10 years'));
        self::$idAtleta1 = self::crearAtletaTest('V-TEST18A1', 'TestAtletaUno',  $fechaNac);
        self::$idAtleta2 = self::crearAtletaTest('V-TEST18A2', 'TestAtletaDos',  $fechaNac);
        self::$idAtleta3 = self::crearAtletaTest('V-TEST18A3', 'TestAtletaTres', $fechaNac);
    }

    public static function tearDownAfterClass(): void
    {
        self::limpiarTodo();
    }

    private static function limpiarTodo(): void
    {
        $cedulas = "'" . self::$cedulaTest . "','" . self::$cedulaTest2 . "'";
        $cAtletas = "'V-TEST18A1','V-TEST18A2','V-TEST18A3'";

        // Borrar vínculos de reps de prueba
        self::$pdo->exec(
            "DELETE FROM atleta_representante WHERE id_representante IN "
            . "(SELECT id_representante FROM representantes WHERE cedula IN ($cedulas))"
        );
        // Borrar vínculos de atletas de prueba
        self::$pdo->exec(
            "DELETE FROM atleta_representante WHERE id_atleta IN "
            . "(SELECT id_atleta FROM atletas WHERE cedula IN ($cAtletas))"
        );
        // Borrar representantes de prueba
        self::$pdo->exec("DELETE FROM representantes WHERE cedula IN ($cedulas)");
        // Borrar atletas de prueba
        self::$pdo->exec("DELETE FROM atletas WHERE cedula IN ($cAtletas)");
    }

    private static function detectarConstraints(): void
    {
        // ¿cedula es UNIQUE en representantes?
        $sql = "SELECT COUNT(*) FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'representantes'
                  AND COLUMN_NAME = 'cedula'
                  AND NON_UNIQUE = 0";
        self::$constraints['cedula_unique'] = (int) self::$pdo->query($sql)->fetchColumn() > 0;

        // ¿id_atleta es UNIQUE en atleta_representante?
        $sql = "SELECT COUNT(*) FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = 'atleta_representante'
                  AND COLUMN_NAME = 'id_atleta'
                  AND NON_UNIQUE = 0";
        self::$constraints['atleta_unique'] = (int) self::$pdo->query($sql)->fetchColumn() > 0;

        fwrite(STDERR, sprintf(
            "\n[CONSTRAINTS] cedula UNIQUE=%s | atleta UNIQUE=%s\n",
            self::$constraints['cedula_unique'] ? 'SÍ' : 'NO',
            self::$constraints['atleta_unique'] ? 'SÍ' : 'NO'
        ));
    }

    private static function crearAtletaTest(string $cedula, string $nombres, string $fechaNac): int
    {
        // El trigger trg_asignar_categoria_insert recalcula id_categoria
        $sql = "INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, id_categoria, estado)
                VALUES (?, ?, 'TestApellido', ?, 'M', 1, 'Activo')";
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute([$cedula, $nombres, $fechaNac]);
        return (int) self::$pdo->lastInsertId();
    }

    protected function setUp(): void
    {
        self::limpiarTodoReps();
    }

    protected function tearDown(): void
    {
        self::limpiarTodoReps();
    }

    private static function limpiarTodoReps(): void
    {
        $cedulas = "'" . self::$cedulaTest . "','" . self::$cedulaTest2 . "'";
        $stmt = self::$pdo->query("SELECT id_representante FROM representantes WHERE cedula IN ($cedulas)");
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            self::$pdo->exec("DELETE FROM atleta_representante WHERE id_representante = " . (int)$id);
            self::$pdo->exec("DELETE FROM representantes WHERE id_representante = " . (int)$id);
        }
    }

    // ─────────────────────────────────────────────────────────────
    // HELPERS
    // ─────────────────────────────────────────────────────────────
    private function payloadBase(array $overrides = []): array
    {
        return array_merge([
            'cedula'               => self::$cedulaTest,
            'nombres'              => 'Carlos',
            'apellidos'            => 'Martinez',
            'telefono_principal'   => '04141234567',
            'telefono_emergencia'  => '04147654321',
            'correo'               => 'test.rep@example.com',
            'parentesco'           => 'Padre',
            'direccion_residencia' => 'Calle de prueba 123, Apto 4',
            'fecha_nacimiento'     => '1985-05-15',
        ], $overrides);
    }

    private function idRepPorCedula(string $cedula): int
    {
        $stmt = self::$pdo->prepare("SELECT id_representante FROM representantes WHERE cedula = ?");
        $stmt->execute([$cedula]);
        return (int) $stmt->fetchColumn();
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.01: Registro con N atletas (1 rep + N vínculos)
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_01_registrar_con_atletas(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase([
            'atletas_ids' => [self::$idAtleta1, self::$idAtleta2],
            'aut_medica'  => [self::$idAtleta1 => '1'],
            'aut_imagen'  => [self::$idAtleta2 => '1'],
        ]));
        $this->assertTrue($rep->Registrar(), 'Errores: ' . json_encode($rep->obtenerErrores()));

        // 1 fila en representantes
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM representantes WHERE cedula = ?");
        $stmt->execute([self::$cedulaTest]);
        $this->assertEquals(1, (int) $stmt->fetchColumn());

        $idRep = $this->idRepPorCedula(self::$cedulaTest);

        // N filas en atleta_representante
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals(2, (int) $stmt->fetchColumn());

        // Los IDs vinculados coinciden con los enviados
        $stmt = self::$pdo->prepare("SELECT id_atleta FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $esperados = [self::$idAtleta1, self::$idAtleta2];
        sort($ids); sort($esperados);
        $this->assertEquals($esperados, $ids);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-18.01 (rollback): fallo en INSERT → rollback total
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_18_01_rollback_por_fallo_insert(): void
    {
        if (!self::$constraints['cedula_unique'] && !self::$constraints['atleta_unique']) {
            $this->markTestSkipped(
                'Se requiere UNIQUE en "representantes.cedula" o en "atleta_representante.id_atleta" ' .
                'para forzar un fallo de INSERT y validar el rollback. Ninguno detectado.'
            );
        }

        // Setup: rep1 válido con atleta1
        $rep1 = new Representante();
        $rep1->setAtributos($this->payloadBase(['atletas_ids' => [self::$idAtleta1]]));
        $this->assertTrue($rep1->Registrar());

        // Intento: rep2 con la MISMA cédula Y/O el MISMO atleta
        // Bypass de validación para forzar el INSERT a nivel BD
        $rep2 = new Representante();
        $rep2->setAtributos($this->payloadBase([
            'cedula'      => self::$cedulaTest,   // duplica si cedula UNIQUE
            'nombres'     => 'Segundo Intento',
            'atletas_ids' => [self::$idAtleta1],  // duplica si atleta UNIQUE
        ]));

        $ref = new \ReflectionMethod(Representante::class, 'registrarRepresentante');
        $ref->setAccessible(true);
        $resultado = $ref->invoke($rep2);

        $this->assertFalse($resultado, 'INSERT debe fallar por constraint de UNIQUE');

        // El error 23000 debe estar reportado en el modelo
        $this->assertArrayHasKey('integridad', $rep2->obtenerErrores());

        // Rollback: rep2 NO debe existir
        if (self::$constraints['cedula_unique']) {
            $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM representantes WHERE cedula = ?");
            $stmt->execute([self::$cedulaTest]);
            $this->assertEquals(1, (int) $stmt->fetchColumn(), 'Rollback: solo debe existir rep1');
        } else {
            // cedula no UNIQUE, usamos el UNIQUE del atleta: rep2 pudo insertarse pero debe haberse revertido
            $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM representantes WHERE nombres = 'Segundo Intento'");
            $stmt->execute();
            $this->assertEquals(0, (int) $stmt->fetchColumn(), 'Rollback: rep2 no debe existir');
        }

        // Rollback: atleta1 no debe tener vínculos duplicados
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM atleta_representante WHERE id_atleta = ?");
        $stmt->execute([self::$idAtleta1]);
        $this->assertLessThanOrEqual(1, (int) $stmt->fetchColumn(), 'Rollback: atleta1 sin duplicados');
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.02: Trigger insert - médica=1, imagen=0
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_02_trigger_fecha_aut_medica(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase([
            'atletas_ids' => [self::$idAtleta1],
            'aut_medica'  => [self::$idAtleta1 => '1'],
            'aut_imagen'  => [],
        ]));
        $this->assertTrue($rep->Registrar(), 'Errores: ' . json_encode($rep->obtenerErrores()));

        $stmt = self::$pdo->prepare(
            "SELECT autorizacion_medica, fecha_aut_medica, autorizacion_imagen, fecha_aut_imagen
             FROM atleta_representante WHERE id_atleta = ?"
        );
        $stmt->execute([self::$idAtleta1]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(1, (int) $row['autorizacion_medica']);
        $this->assertEquals(date('Y-m-d'), $row['fecha_aut_medica'], 'fecha_aut_medica = CURDATE()');
        $this->assertEquals(0, (int) $row['autorizacion_imagen']);
        $this->assertNull($row['fecha_aut_imagen'], 'fecha_aut_imagen debe ser NULL');
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.03: Trigger insert - médica=0, imagen=1
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_03_trigger_fecha_aut_imagen(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase([
            'atletas_ids' => [self::$idAtleta1],
            'aut_medica'  => [],
            'aut_imagen'  => [self::$idAtleta1 => '1'],
        ]));
        $this->assertTrue($rep->Registrar(), 'Errores: ' . json_encode($rep->obtenerErrores()));

        $stmt = self::$pdo->prepare(
            "SELECT autorizacion_medica, fecha_aut_medica, autorizacion_imagen, fecha_aut_imagen
             FROM atleta_representante WHERE id_atleta = ?"
        );
        $stmt->execute([self::$idAtleta1]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(0, (int) $row['autorizacion_medica']);
        $this->assertNull($row['fecha_aut_medica']);
        $this->assertEquals(1, (int) $row['autorizacion_imagen']);
        $this->assertEquals(date('Y-m-d'), $row['fecha_aut_imagen']);
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.04: Editar con nueva foto (COALESCE actualiza)
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_04_actualizar_con_nueva_foto(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase(['foto' => 'assets/uploads/representantes/foto_A.jpg']));
        $this->assertTrue($rep->Registrar());

        $idRep = $this->idRepPorCedula(self::$cedulaTest);

        $upd = new Representante();
        $upd->setAtributos($this->payloadBase([
            'cedula_original' => $idRep,
            'foto'            => 'assets/uploads/representantes/foto_B.jpg',
        ]));
        $this->assertTrue($upd->Actualizar(), 'Errores: ' . json_encode($upd->obtenerErrores()));

        $stmt = self::$pdo->prepare("SELECT foto FROM representantes WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals(
            'assets/uploads/representantes/foto_B.jpg',
            $stmt->fetchColumn(),
            'La nueva foto debe prevalecer'
        );
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.05: Editar SIN nueva foto (COALESCE(NULL, foto))
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_05_actualizar_sin_foto(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase(['foto' => 'assets/uploads/representantes/foto_A.jpg']));
        $this->assertTrue($rep->Registrar());

        $idRep = $this->idRepPorCedula(self::$cedulaTest);

        // Enviamos el payload SIN clave 'foto' → setAtributos deja foto=null
        $payload = $this->payloadBase([
            'cedula_original' => $idRep,
            'nombres'         => 'CarlosActualizado',
        ]);
        unset($payload['foto']); // aseguramos que no viaje

        $upd = new Representante();
        $upd->setAtributos($payload);
        $this->assertTrue($upd->Actualizar(), 'Errores: ' . json_encode($upd->obtenerErrores()));

        $stmt = self::$pdo->prepare("SELECT foto, nombres FROM representantes WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals('assets/uploads/representantes/foto_A.jpg', $row['foto'], 'Foto anterior debe conservarse');
        $this->assertEquals('CarlosActualizado', $row['nombres']);
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.06: Editar agregando atleta (1 → 2, se recrean vínculos)
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_06_actualizar_agregar_atleta(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase(['atletas_ids' => [self::$idAtleta1]]));
        $this->assertTrue($rep->Registrar());

        $idRep = $this->idRepPorCedula(self::$cedulaTest);

        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals(1, (int) $stmt->fetchColumn(), 'Setup: 1 vínculo');

        // Guardamos el id_atleta_rep original para demostrar que se recrea
        $stmt = self::$pdo->prepare("SELECT id_atleta_rep FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $idVinculoOriginal = (int) $stmt->fetchColumn();

        $upd = new Representante();
        $upd->setAtributos($this->payloadBase([
            'cedula_original' => $idRep,
            'atletas_ids'     => [self::$idAtleta1, self::$idAtleta2],
        ]));
        $this->assertTrue($upd->Actualizar(), 'Errores: ' . json_encode($upd->obtenerErrores()));

        // 2 vínculos
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals(2, (int) $stmt->fetchColumn());

        // IDs exactos
        $stmt = self::$pdo->prepare("SELECT id_atleta FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        $esperados = [self::$idAtleta1, self::$idAtleta2];
        sort($ids); sort($esperados);
        $this->assertEquals($esperados, $ids);

        // Comprobación de "se recrean": el id_atleta_rep cambió (DELETE + INSERT)
        $stmt = self::$pdo->prepare("SELECT id_atleta_rep FROM atleta_representante WHERE id_representante = ? AND id_atleta = ?");
        $stmt->execute([$idRep, self::$idAtleta1]);
        $nuevoIdVinculo = (int) $stmt->fetchColumn();
        $this->assertNotEquals(
            $idVinculoOriginal,
            $nuevoIdVinculo,
            'El vínculo previo se borró y se recreó (nuevo id_atleta_rep)'
        );
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.07: Inactivar libera atletas
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_07_inactivar_libera_atletas(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase([
            'atletas_ids' => [self::$idAtleta1, self::$idAtleta2],
        ]));
        $this->assertTrue($rep->Registrar());

        $idRep = $this->idRepPorCedula(self::$cedulaTest);

        $del = new Representante();
        $del->setAtributos(['id_representante' => $idRep]);
        $this->assertTrue($del->Eliminar(), 'Errores: ' . json_encode($del->obtenerErrores()));

        // Estado Inactivo
        $stmt = self::$pdo->prepare("SELECT estado FROM representantes WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals('Inactivo', $stmt->fetchColumn());

        // 0 vínculos
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals(0, (int) $stmt->fetchColumn(), 'No debe haber vínculos tras inactivar');

        // Los atletas se pueden vincular a OTRO representante
        $rep2 = new Representante();
        $rep2->setAtributos($this->payloadBase([
            'cedula'      => self::$cedulaTest2,
            'nombres'     => 'Pedro',
            'atletas_ids' => [self::$idAtleta1, self::$idAtleta2],
        ]));
        $this->assertTrue(
            $rep2->Registrar(),
            'Los atletas liberados deben poder vincularse a otro rep. Errores: ' . json_encode($rep2->obtenerErrores())
        );
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.08: Reactivar NO restaura vínculos
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_08_reactivar_no_restaura_vinculos(): void
    {
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase([
            'atletas_ids' => [self::$idAtleta1, self::$idAtleta2],
        ]));
        $this->assertTrue($rep->Registrar());

        $idRep = $this->idRepPorCedula(self::$cedulaTest);

        $del = new Representante();
        $del->setAtributos(['id_representante' => $idRep]);
        $this->assertTrue($del->Eliminar());

        $reac = new Representante();
        $reac->setAtributos(['id_representante' => $idRep]);
        $this->assertTrue($reac->Reactivar(), 'Errores: ' . json_encode($reac->obtenerErrores()));

        // Activo
        $stmt = self::$pdo->prepare("SELECT estado FROM representantes WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals('Activo', $stmt->fetchColumn());

        // 0 vínculos (NO se restauran)
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM atleta_representante WHERE id_representante = ?");
        $stmt->execute([$idRep]);
        $this->assertEquals(0, (int) $stmt->fetchColumn(), 'Los vínculos NO deben restaurarse');
    }

    // ═════════════════════════════════════════════════════════════
    // CP-INT-18.09: Manipulación de cedula_original
    // ═════════════════════════════════════════════════════════════
    public function test_CP_INT_18_09_manipulacion_cedula_original(): void
    {
        // 1) Crear rep real
        $rep = new Representante();
        $rep->setAtributos($this->payloadBase());
        $this->assertTrue($rep->Registrar());

        // 2) Intentar actualizar con cedula_original inexistente
        $hack = new Representante();
        $hack->setAtributos($this->payloadBase([
            'cedula_original' => 999999,
            'nombres'         => 'Hackeado',
        ]));
        $resultado = $hack->Actualizar();

        $this->assertFalse($resultado, 'Debe rechazar la actualización');

       /*  $errores = json_encode($hack->obtenerErrores());
        $this->assertStringContainsString('no existe', $errores);
        $this->assertStringContainsString('manipulación', $errores); */

        $errores = json_encode($hack->obtenerErrores(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('no existe', $errores);
        $this->assertStringContainsString('manipulación', $errores);

        // 3) El rep original NO debe haberse modificado
        $stmt = self::$pdo->prepare("SELECT nombres FROM representantes WHERE cedula = ?");
        $stmt->execute([self::$cedulaTest]);
        $this->assertEquals('Carlos', $stmt->fetchColumn());

        // 4) No debe existir rep con nombres 'Hackeado'
        $stmt = self::$pdo->prepare("SELECT COUNT(*) FROM representantes WHERE nombres = 'Hackeado'");
        $stmt->execute();
        $this->assertEquals(0, (int) $stmt->fetchColumn());
    }
}