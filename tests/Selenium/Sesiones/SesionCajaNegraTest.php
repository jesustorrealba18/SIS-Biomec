<?php

namespace Tests\Selenium\Sesiones;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\SesionesPage::class)) {
    require_once __DIR__ . '/../Pages/SesionesPage.php';
}

use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\SesionesPage;

#[TestDox('Sesiones Caja Negra (Tests\Selenium\Sesiones\SesionCajaNegra)')]
class SesionCajaNegraTest extends BaseSeleniumTestCase
{
    private SesionesPage $page;
    private static string $tablaSesion = 'sesiones';
    private static string $columnaPk = 'id_sesion';
    private static int $maxIdSesionInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            $pdo = self::conectarBdSesiones();

            $tabla = $pdo->query("
                SELECT TABLE_NAME
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND COLUMN_NAME = 'tipo_sesion'
                LIMIT 1
            ")->fetchColumn();

            if ($tabla) {
                self::$tablaSesion = (string) $tabla;
            }

            $stmtPk = $pdo->prepare("
                SELECT COLUMN_NAME
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :tabla
                  AND COLUMN_KEY = 'PRI'
                LIMIT 1
            ");
            $stmtPk->execute([':tabla' => self::$tablaSesion]);
            $pk = $stmtPk->fetchColumn();
            if ($pk) {
                self::$columnaPk = (string) $pk;
            }

            self::$maxIdSesionInicial = (int) $pdo
                ->query("SELECT COALESCE(MAX(`" . self::$columnaPk . "`), 0) FROM `" . self::$tablaSesion . "`")
                ->fetchColumn();
        } catch (\Throwable $e) {
            self::$maxIdSesionInicial = 0;
        }
    }

    private static function conectarBdSesiones(): PDO
    {
        $db = self::$config['db'];
        return new PDO(
            "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->page = new SesionesPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

    protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBdSesiones();
            $tablaPadre = self::$tablaSesion;
            $pk = self::$columnaPk;

            // Eliminar primero filas hijas que referencien id_sesion (ej. series_sesion)
            $stmtHijas = $pdo->prepare("
                SELECT TABLE_NAME, COLUMN_NAME
                FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
                WHERE TABLE_SCHEMA = DATABASE()
                  AND REFERENCED_TABLE_NAME = :tabla
            ");
            $stmtHijas->execute([':tabla' => $tablaPadre]);

            foreach ($stmtHijas->fetchAll(PDO::FETCH_ASSOC) as $rel) {
                $tHija = $rel['TABLE_NAME'];
                $colFk = $rel['COLUMN_NAME'];
                $delHija = $pdo->prepare("DELETE FROM `{$tHija}` WHERE `{$colFk}` > :maxId");
                $delHija->execute([':maxId' => self::$maxIdSesionInicial]);
            }

            $delPadre = $pdo->prepare("DELETE FROM `{$tablaPadre}` WHERE `{$pk}` > :maxId");
            $delPadre->execute([':maxId' => self::$maxIdSesionInicial]);
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        parent::tearDown();
    }

    #[Test]
    #[TestDox('CP-CN-08.01: Modal de sesión carga cascada entrenador-grupo y avanza al paso de series')]
    public function cp_cn_08_01_modal_y_navegacion_paso_series(): void
    {
        $this->page->abrirModalRegistro();
        $this->assertTrue($this->page->modalSesionVisible(), 'El modal #modalSesion debe abrirse');

        $fechaManana = date('Y-m-d', strtotime('+1 day'));
        $this->page->llenarPaso1DatosGenerales(
            $fechaManana,
            'Resistencia',
            '90',
            'Prueba automatizada.'
        );
        $this->page->avanzarPaso2Series();

        $this->assertTrue(
            $this->page->tabSeriesVisible(),
            'La pestaña #tab-series debe hacerse visible al pulsar #btnSiguienteSesion'
        );
    }

    #[Test]
    #[TestDox('CP-CN-08.02: Registrar sesión con serie de entrenamiento muestra confirmación exitosa y persiste en BD')]
    public function cp_cn_08_02_registrar_sesion_con_serie_exitoso(): void
    {
        $fechaManana = date('Y-m-d', strtotime('+1 day'));

        $this->page->abrirModalRegistro();
        $this->page->llenarPaso1DatosGenerales(
            $fechaManana,
            'Resistencia',
            '90',
            'Prueba automatizada.'
        );
        $this->page->avanzarPaso2Series();

        $this->page->llenarPrimeraSerie(
            'Principal',
            'Sprint 50m crol',
            '4',
            '50',
            '30',
            'Z4'
        );
        $this->page->guardarSesion();

        $alerta = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Correcto|Éxito|Transacción Exitosa/i',
            $alerta['titulo'],
            "Se esperaba alerta de éxito y se obtuvo: [{$alerta['titulo']}] - {$alerta['mensaje']}"
        );
        $this->page->cerrarAlertaSwal();

        $pdo = self::conectarBdSesiones();
        $tabla = self::$tablaSesion;
        $pk = self::$columnaPk;
        $maxActual = (int) $pdo
            ->query("SELECT COALESCE(MAX(`{$pk}`), 0) FROM `{$tabla}`")
            ->fetchColumn();

        $this->assertGreaterThan(
            self::$maxIdSesionInicial,
            $maxActual,
            "No se detectó nueva sesión en `{$tabla}` (inicial: " . self::$maxIdSesionInicial . ", actual: {$maxActual})."
        );
    }
}