<?php

namespace Tests\Selenium\Entrenadores;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\EntrenadoresPage::class)) {
    require_once __DIR__ . '/../Pages/EntrenadoresPage.php';
}

use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\EntrenadoresPage;

#[TestDox('Entrenadores Caja Negra (Tests\Selenium\Entrenadores\EntrenadorCajaNegra)')]
class EntrenadorCajaNegraTest extends BaseSeleniumTestCase
{
    private EntrenadoresPage $page;
    private static string $tablaEntrenador = 'entrenador';
    private static int $maxIdEntrenadorInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            $pdo = self::conectarBd();
            $tabla = $pdo->query("
                SELECT TABLE_NAME
                FROM INFORMATION_SCHEMA.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME IN ('entrenador', 'entrenadores')
                LIMIT 1
            ")->fetchColumn();

            if ($tabla) {
                self::$tablaEntrenador = (string) $tabla;
            }

            self::$maxIdEntrenadorInicial = (int) $pdo
                ->query("SELECT COALESCE(MAX(id_entrenador), 0) FROM `" . self::$tablaEntrenador . "`")
                ->fetchColumn();
        } catch (\Throwable $e) {
            self::$maxIdEntrenadorInicial = 0;
        }
    }

    private static function conectarBd(?string $bdOverride = null): PDO
    {
        $db = self::$config['db'];
        $nombreBd = $bdOverride ?? $db['name'];
        return new PDO(
            "mysql:host={$db['host']};dbname={$nombreBd};charset=utf8mb4",
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->page = new EntrenadoresPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

    protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBd();
            $tabla = self::$tablaEntrenador;
            if (self::$maxIdEntrenadorInicial > 0) {
                $stmt = $pdo->prepare("DELETE FROM `{$tabla}` WHERE id_entrenador > :maxId");
                $stmt->execute([':maxId' => self::$maxIdEntrenadorInicial]);
            }
            $stmtCorreo = $pdo->prepare("DELETE FROM `{$tabla}` WHERE correo LIKE 'carlos.test%@sgrd.com'");
            $stmtCorreo->execute();
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        try {
            $pdoSeg = self::conectarBd('sis_seguridad');
            $stmtUsr = $pdoSeg->prepare("DELETE FROM usuarios WHERE correo LIKE 'carlos.test%@sgrd.com'");
            $stmtUsr->execute();
        } catch (\Throwable $e) {
            // Ignorar si no aplica en el entorno
        }

        parent::tearDown();
    }

    #[Test]
    #[TestDox('CP-CN-02.01: Abrir modal de registro despliega todos los campos del entrenador')]
    public function cp_cn_02_01_modal_registro_despliega_campos(): void
    {
        $this->page->abrirModalRegistro();

        $this->assertTrue($this->page->modalEntrenadorVisible(), 'El modal #modalEntrenador debe abrirse');

        $noVisibles = $this->page->obtenerCamposNoVisibles();
        $this->assertSame(
            [],
            $noVisibles,
            'Los siguientes campos no están visibles en el modal: ' . implode(', ', $noVisibles)
        );
    }

    #[Test]
    #[TestDox('CP-CN-02.02: Registrar entrenador con datos válidos muestra confirmación exitosa y persiste en BD')]
    public function cp_cn_02_02_registrar_entrenador_exitoso(): void
    {
        $cedulaNumero = (string) random_int(1000000, 9999999);
        $correoPrueba = 'carlos.test' . $cedulaNumero . '@sgrd.com';

        $this->page->abrirModalRegistro();
        $this->page->llenarFormularioEntrenador([
            'prefijo'          => 'V',
            'cedula'           => $cedulaNumero,
            'nombres'          => 'Carlos Alberto',
            'apellidos'        => 'Mendoza Perez',
            'fecha_nacimiento' => '1985-05-20',
            'genero'           => 'M',
            'telefono'         => '04121234567',
            'correo'           => $correoPrueba,
            'direccion'        => 'Calle Principal, Residencias El Sol',
        ]);
        $this->page->guardarEntrenador();

        $alerta = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Transacción Exitosa|Correcto|Éxito/i',
            $alerta['titulo'],
            "Se esperaba alerta de éxito y se obtuvo: [{$alerta['titulo']}] - {$alerta['mensaje']}"
        );

        $this->page->cerrarAlertaSwal();

        $pdo = self::conectarBd();
        $tabla = self::$tablaEntrenador;
        $maxActual = (int) $pdo
            ->query("SELECT COALESCE(MAX(id_entrenador), 0) FROM `{$tabla}`")
            ->fetchColumn();

        $this->assertGreaterThan(
            self::$maxIdEntrenadorInicial,
            $maxActual,
            "No se detectó nuevo id_entrenador en `{$tabla}` (inicial: " . self::$maxIdEntrenadorInicial . ", actual: {$maxActual})."
        );
    }
}