<?php

namespace Tests\Integration\Asistencia;

use GrupoProyecto\SisBiomec\modelo\Asistencia;
use PHPUnit\Framework\TestCase;
use PDO;

class AsistenciaIntegrationTest extends TestCase
{
    private static $pdo;
    private static $idSesionTest = 9; // Ajusta según tu BD
    private static $idAtletaTest = 13; // Ajusta según tu BD

    public static function setUpBeforeClass(): void
    {
        $asistenciaBase = new Asistencia();
        $ref = new \ReflectionClass(\GrupoProyecto\SisBiomec\modelo\Conexion::class);
        $prop = $ref->getProperty('pdo');
        $prop->setAccessible(true);
        self::$pdo = $prop->getValue($asistenciaBase);
    }

    protected function setUp(): void
    {
        // Limpiamos la asistencia de prueba antes de cada test para evitar colisiones
        self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = " . self::$idSesionTest . " AND id_atleta = " . self::$idAtletaTest);
    }

    protected function tearDown(): void
    {
        // Limpieza post-test
        self::$pdo->exec("DELETE FROM asistencia WHERE id_sesion = " . self::$idSesionTest . " AND id_atleta = " . self::$idAtletaTest);
    }

    // Helpers para obtener datos reales de la BD
    private function obtenerTokenAtleta(int $id_atleta): string
    {
        $stmt = self::$pdo->query("SELECT token_asistencia FROM atletas WHERE id_atleta = $id_atleta");
        return $stmt->fetchColumn();
    }

    private function insertarAsistenciaPrevia(string $estado, string $tipo): void
    {
        $sql = "INSERT INTO asistencia (id_sesion, id_atleta, estado, justificacion, tipo, id_usuario, fecha) 
                VALUES (?, ?, ?, 'Prueba', ?, 2, NOW())";
        $stmt = self::$pdo->prepare($sql);
        $stmt->execute([self::$idSesionTest, self::$idAtletaTest, $estado, $tipo]);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-03.01: QR de atleta que NO pertenece a la sesión
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_03_01_qr_atleta_no_pertenece(): void
    {
        $asistencia = new Asistencia();
        // Usamos un token válido, pero simulamos una sesión a la que no pertenece
        $tokenValido = $this->obtenerTokenAtleta(self::$idAtletaTest);
        
        $asistencia->setDatos([
            'id_sesion' => 9999, // Sesión inexistente/incorrecta
            'token_qr'  => $tokenValido
        ]);

        $resultado = $asistencia->RegistrarPorQR();
        
        $this->assertFalse($resultado['exito']);
        $this->assertStringContainsString('no pertenece al grupo', $resultado['mensaje']);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-03.02: QR de atleta Inactivo
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_03_02_qr_atleta_inactivo(): void
    {
        // Forzamos al atleta a estar Inactivo temporalmente
        self::$pdo->exec("UPDATE atletas SET estado = 'Inactivo' WHERE id_atleta = " . self::$idAtletaTest);
        $tokenValido = $this->obtenerTokenAtleta(self::$idAtletaTest);

        $asistencia = new Asistencia();
        $asistencia->setDatos(['id_sesion' => self::$idSesionTest, 'token_qr' => $tokenValido]);
        $resultado = $asistencia->RegistrarPorQR();

        // Restauramos el estado
        self::$pdo->exec("UPDATE atletas SET estado = 'Activo' WHERE id_atleta = " . self::$idAtletaTest);

        $this->assertFalse($resultado['exito']);
        $this->assertStringContainsString('no pertenece al grupo', $resultado['mensaje']);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-03.03: Escanear el mismo QR dos veces
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_03_03_qr_duplicado(): void
    {
        $tokenValido = $this->obtenerTokenAtleta(self::$idAtletaTest);
        
        // Primer escaneo
        $a1 = new Asistencia();
        $a1->setDatos(['id_sesion' => self::$idSesionTest, 'token_qr' => $tokenValido]);
        $res1 = $a1->RegistrarPorQR();
        $this->assertTrue($res1['exito']);

        // Segundo escaneo
        $a2 = new Asistencia();
        $a2->setDatos(['id_sesion' => self::$idSesionTest, 'token_qr' => $tokenValido]);
        $res2 = $a2->RegistrarPorQR();

        $this->assertFalse($res2['exito']);
        $this->assertEquals('info', $res2['status_http']);
        $this->assertStringContainsString('Ya estaba presente', $res2['mensaje']);
    }

    // ─────────────────────────────────────────────────────────────
    // CP-INT-03.04 y 03.05: Inmutabilidad QR (Intentar cambiar a Ausente/Justificado)
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_03_04_05_inmutabilidad_qr(): void
    {
        // Preparamos un estado QR Presente
        $this->insertarAsistenciaPrevia('Presente', 'QR');

        $asistencia = new Asistencia();
        
        // Intento 1: Cambiar a Ausente
        $asistencia->setDatos([
            'id_sesion' => self::$idSesionTest, 'id_atleta' => self::$idAtletaTest, 
            'estado_asistencia' => 'Ausente', 'tipo' => 'Manual', 'id_usuario' => 2
        ]);
        $this->assertFalse($asistencia->RegistrarManual());
        $errores = $asistencia->obtenerErrores();
        $this->assertStringContainsString('inmutable', json_encode($errores));

        // Intento 2: Cambiar a Justificado
        $a2 = new Asistencia();
        $a2->setDatos([
            'id_sesion' => self::$idSesionTest, 'id_atleta' => self::$idAtletaTest, 
            'estado_asistencia' => 'Justificado', 'justificacion' => 'Prueba', 'tipo' => 'Manual', 'id_usuario' => 2
        ]);
        $this->assertFalse($a2->RegistrarManual());
    }

  
      // ─────────────────────────────────────────────────────────────
    // CP-INT-03.06: Manual Ausente -> QR
    // ─────────────────────────────────────────────────────────────
    public function test_CP_INT_03_06_manual_ausente_a_qr(): void
    {
        $this->insertarAsistenciaPrevia('Ausente', 'Manual');
        $token = $this->obtenerTokenAtleta(self::$idAtletaTest);

        $asistencia = new Asistencia();
        $asistencia->setDatos(['id_sesion' => self::$idSesionTest, 'token_qr' => $token]);
        $res = $asistencia->RegistrarPorQR();

        $this->assertTrue($res['exito']);
        
        // 🔍 CORRECCIÓN: Filtramos también por id_atleta para no leer a otro alumno
        $stmt = self::$pdo->query("SELECT estado, tipo FROM asistencia WHERE id_sesion = " . self::$idSesionTest . " AND id_atleta = " . self::$idAtletaTest);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $this->assertEquals('Presente', $row['estado'], 'FALLO: El estado no cambió a Presente.');
        $this->assertEquals('QR', $row['tipo'], 'FALLO: El tipo no cambió a QR.');
    }

    public function test_CP_INT_03_07_manual_presente_a_qr(): void
    {
        $this->insertarAsistenciaPrevia('Presente', 'Manual');
        $token = $this->obtenerTokenAtleta(self::$idAtletaTest);

        $asistencia = new Asistencia();
        $asistencia->setDatos(['id_sesion' => self::$idSesionTest, 'token_qr' => $token]);
        $res = $asistencia->RegistrarPorQR();

        $this->assertFalse($res['exito']);
        $this->assertEquals('info', $res['status_http']);
        
        // Verificamos que el tipo se mantuvo en Manual (no se auto-blindó)
        $stmt = self::$pdo->query("SELECT tipo FROM asistencia WHERE id_sesion = " . self::$idSesionTest);
        $this->assertEquals('Manual', $stmt->fetchColumn());
    }

    public function test_CP_INT_03_08_manual_justificado_a_qr(): void
    {
        $this->insertarAsistenciaPrevia('Justificado', 'Manual');
        $token = $this->obtenerTokenAtleta(self::$idAtletaTest);

        $asistencia = new Asistencia();
        $asistencia->setDatos(['id_sesion' => self::$idSesionTest, 'token_qr' => $token]);
        $res = $asistencia->RegistrarPorQR();

        $this->assertTrue($res['exito']);
        
        // 🔍 CORRECCIÓN: Filtramos también por id_atleta
        $stmt = self::$pdo->query("SELECT estado, tipo FROM asistencia WHERE id_sesion = " . self::$idSesionTest . " AND id_atleta = " . self::$idAtletaTest);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $this->assertEquals('Presente', $row['estado'], 'FALLO: El estado no cambió a Presente.');
        $this->assertEquals('QR', $row['tipo'], 'FALLO: El tipo no cambió a QR.');
    }
}