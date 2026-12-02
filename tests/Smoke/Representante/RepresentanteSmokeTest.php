<?php

namespace Tests\Smoke\Representante;

use GrupoProyecto\SisBiomec\modelo\Representante;
use GrupoProyecto\SisBiomec\modelo\Conexion;
use PHPUnit\Framework\TestCase;
use PDO;

class RepresentanteSmokeTest extends TestCase
{
    private static $idRepresentanteCreado = null;
    private static $idAtletaTest = null;
    private $pdo;
    private $datosPrueba = [];

    // ═════════════════════════════════════════════════════════════
    // SETUP GLOBAL: crear atleta propio (no depender del ID 10)
    // ═════════════════════════════════════════════════════════════
    public static function setUpBeforeClass(): void
    {
        $pdo = self::obtenerPdoDelModelo();

        // Limpieza idempotente
        $pdo->exec("DELETE FROM atleta_representante 
                    WHERE id_atleta IN (SELECT id_atleta FROM atletas WHERE cedula = 'V-SMK18A01')");
        $pdo->exec("DELETE FROM atletas WHERE cedula = 'V-SMK18A01'");

        // Creamos un atleta "menor" (10 años) para las pruebas
        $stmt = $pdo->prepare(
            "INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, id_categoria, estado)
             VALUES ('V-SMK18A01', 'SmokeAtleta', 'TestApellido', ?, 'M', 1, 'Activo')"
        );
        $stmt->execute([date('Y-m-d', strtotime('-10 years'))]);
        self::$idAtletaTest = (int) $pdo->lastInsertId();
    }

    public static function tearDownAfterClass(): void
    {
        $pdo = self::obtenerPdoDelModelo();
        if (self::$idAtletaTest) {
            $pdo->exec("DELETE FROM atleta_representante WHERE id_atleta = " . (int) self::$idAtletaTest);
            $pdo->exec("DELETE FROM atletas WHERE id_atleta = " . (int) self::$idAtletaTest);
        }
    }

    /**
     * Devuelve el PDO del modelo (usa .env / .env.testing según APP_ENV).
     * Así, el test y el modelo SIEMPRE apuntan a la misma BD.
     */
    private static function obtenerPdoDelModelo(): PDO
    {
        $instancia = new Representante();
        $ref  = new \ReflectionClass(Conexion::class);
        $prop = $ref->getProperty('pdo');
        $prop->setAccessible(true);
        return $prop->getValue($instancia);
    }

    protected function setUp(): void
    {
        $this->pdo = self::obtenerPdoDelModelo();

        // Limpieza previa por si una corrida anterior falló a mitad de camino
        $this->pdo->exec("DELETE FROM atleta_representante 
                          WHERE id_representante IN (SELECT id_representante FROM representantes WHERE cedula = 'V-99887766')");
        $this->pdo->exec("DELETE FROM representantes WHERE cedula = 'V-99887766'");
        $this->pdo->exec("DELETE FROM atleta_representante WHERE id_atleta = " . (int) self::$idAtletaTest);

        $idAtleta = self::$idAtletaTest;

        $this->datosPrueba = [
            'cedula'               => 'V-99887766',
            'nombres'              => 'Representante',
            'apellidos'            => 'De Prueba',
            'fecha_nacimiento'     => date('Y-m-d', strtotime('-35 years')),
            'parentesco'           => 'Padre',
            'telefono_principal'   => '04141112233',
            'correo'               => 'prueba@example.com',
            'direccion_residencia' => 'Calle de Pruebas, Casa 1',
            'atletas_ids'          => [$idAtleta],
            'aut_medica'           => [$idAtleta => '1'],
            'aut_imagen'           => [$idAtleta => '1'],
        ];
    }

    public function test_CP_HUM_18_01_flujo_crud_completo(): void
    {
        $idAtleta = self::$idAtletaTest;
        $representante = new Representante();

        // ==========================================
        // 1. CREATE
        // ==========================================
        $representante->setAtributos($this->datosPrueba);
        $creado = $representante->Registrar();

        if (!$creado) {
            $this->fail('FALLO en CREATE. Errores del modelo: '
                . json_encode($representante->obtenerErrores(), JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($creado, 'FALLO en CREATE: No se pudo registrar.');

        // Recuperar ID (⚠️ fetchColumn devuelve false, NO null → usar assertNotFalse)
        $stmt = $this->pdo->prepare("SELECT id_representante FROM representantes WHERE cedula = ?");
        $stmt->execute(['V-99887766']);
        self::$idRepresentanteCreado = $stmt->fetchColumn();

        $this->assertNotFalse(self::$idRepresentanteCreado, 'No se recuperó el ID del representante creado.');

        // Verificar vínculo
        $stmtVinculo = $this->pdo->prepare(
            "SELECT autorizacion_medica, autorizacion_imagen
             FROM atleta_representante
             WHERE id_representante = ? AND id_atleta = ?"
        );
        $stmtVinculo->execute([self::$idRepresentanteCreado, $idAtleta]);
        $vinculo = $stmtVinculo->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($vinculo, 'El atleta no fue vinculado en atleta_representante.');
        $this->assertEquals(1, $vinculo['autorizacion_medica']);
        $this->assertEquals(1, $vinculo['autorizacion_imagen']);

        // ==========================================
        // 2. READ
        // ==========================================
        $representanteLeido = new Representante();
        $detalle = $representanteLeido->obtenerPorId((int) self::$idRepresentanteCreado);

        $this->assertNotNull($detalle, 'FALLO en READ: no se encontró el representante.');
        $this->assertEquals('De Prueba', $detalle['apellidos']);

        // ==========================================
        // 3. UPDATE
        // ==========================================
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['cedula_original']   = self::$idRepresentanteCreado;
        $datosActualizacion['telefono_principal'] = '04249998877';
        $datosActualizacion['aut_imagen']        = [$idAtleta => '0']; // quitamos autorización de imagen

        $representanteActualizar = new Representante();
        $representanteActualizar->setAtributos($datosActualizacion);
        $actualizado = $representanteActualizar->Actualizar();

        $this->assertTrue($actualizado, 'FALLO en UPDATE.');

        $detalleActualizado = $representanteLeido->obtenerPorId((int) self::$idRepresentanteCreado);
        $this->assertEquals('04249998877', $detalleActualizado['telefono_principal']);

        $stmtVinculoUpdate = $this->pdo->prepare(
            "SELECT autorizacion_imagen
             FROM atleta_representante
             WHERE id_representante = ? AND id_atleta = ?"
        );
        $stmtVinculoUpdate->execute([self::$idRepresentanteCreado, $idAtleta]);
        $vinculoUpdate = $stmtVinculoUpdate->fetch(PDO::FETCH_ASSOC);

        $this->assertNotFalse($vinculoUpdate, 'Tras UPDATE el vínculo desapareció.');
        $this->assertEquals(0, $vinculoUpdate['autorizacion_imagen']);

        // ==========================================
        // 4. DELETE (inactivar + liberar atleta)
        // ==========================================
        $representanteEliminar = new Representante();
        $representanteEliminar->setAtributos(['id_representante' => self::$idRepresentanteCreado]);
        $inactivado = $representanteEliminar->Eliminar();

        $this->assertTrue($inactivado, 'FALLO en DELETE.');

        $detalleBorrado = $representanteLeido->obtenerPorId((int) self::$idRepresentanteCreado);
        $this->assertEquals('Inactivo', $detalleBorrado['estado']);

        $stmtVinculoDelete = $this->pdo->prepare(
            "SELECT COUNT(*) FROM atleta_representante
             WHERE id_representante = ? AND id_atleta = ?"
        );
        $stmtVinculoDelete->execute([self::$idRepresentanteCreado, $idAtleta]);
        $this->assertEquals(0, (int) $stmtVinculoDelete->fetchColumn());
    }

    protected function tearDown(): void
    {
        if ($this->pdo && self::$idRepresentanteCreado) {
            try {
                $this->pdo->exec("DELETE FROM atleta_representante WHERE id_representante = " . (int) self::$idRepresentanteCreado);
                $this->pdo->exec("DELETE FROM representantes WHERE id_representante = " . (int) self::$idRepresentanteCreado);
            } catch (\Exception $e) {}
        }
        self::$idRepresentanteCreado = null;
    }
}