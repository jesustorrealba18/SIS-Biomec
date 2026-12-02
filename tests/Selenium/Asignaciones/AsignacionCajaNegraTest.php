<?php

namespace Tests\Selenium\Asignaciones;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\AsignacionesPage::class)) {
    require_once __DIR__ . '/../Pages/AsignacionesPage.php';
}

use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\AsignacionesPage;

#[TestDox('Asignaciones Caja Negra (Tests\Selenium\Asignaciones\AsignacionCajaNegra)')]
class AsignacionCajaNegraTest extends BaseSeleniumTestCase
{
    private AsignacionesPage $page;
    private static int $maxIdAsignacionInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$maxIdAsignacionInicial = (int) self::conectarBdAsignaciones()
            ->query('SELECT COALESCE(MAX(id_asignacion), 0) FROM asignacion_carril')
            ->fetchColumn();
    }

    private static function conectarBdAsignaciones(): PDO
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
        $this->page = new AsignacionesPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

    protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBdAsignaciones();
            $stmt = $pdo->prepare('DELETE FROM asignacion_carril WHERE id_asignacion > :maxId');
            $stmt->execute([':maxId' => self::$maxIdAsignacionInicial]);
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        parent::tearDown();
    }

    #[Test]
    #[TestDox('CP-CN-04.01: Abrir modal de nueva asignación carga mapa interactivo de carriles disponibles')]
    public function cp_cn_04_01_modal_carga_mapa_carriles(): void
    {
        $this->page->abrirModalNuevaAsignacion();
        $this->assertTrue($this->page->modalAsignacionVisible(), 'El modal #modalAsignacion debe abrirse');

        $fechaHoy = date('Y-m-d');
        $fechaMes = date('Y-m-d', strtotime('+1 month'));

        $this->page->seleccionarPrimerGrupo();
        $this->page->seleccionarBloqueYCarrilLibre($fechaHoy, $fechaMes);

        $this->assertGreaterThan(
            0,
            $this->page->obtenerCantidadCarriles(),
            'El mapa de la piscina debe renderizar las tarjetas .carril-card'
        );
    }

    #[Test]
    #[TestDox('CP-CN-04.02: Registrar asignación de carril libre muestra confirmación exitosa y persiste en BD')]
    public function cp_cn_04_02_registrar_asignacion_carril_exitosa(): void
    {
        $this->page->abrirModalNuevaAsignacion();

        $fechaHoy = date('Y-m-d');
        $fechaMes = date('Y-m-d', strtotime('+1 month'));

        $this->page->seleccionarPrimerGrupo();
        $this->page->seleccionarBloqueYCarrilLibre($fechaHoy, $fechaMes);
        $this->page->guardarAsignacion();

        $alerta = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Transacción Exitosa|Correcto|Éxito/i',
            $alerta['titulo'],
            "Se esperaba alerta de éxito y se obtuvo: [{$alerta['titulo']}] - {$alerta['mensaje']}"
        );

        $this->page->cerrarAlertaSwal();

        $maxActual = (int) self::conectarBdAsignaciones()
            ->query('SELECT COALESCE(MAX(id_asignacion), 0) FROM asignacion_carril')
            ->fetchColumn();

        $this->assertGreaterThan(
            self::$maxIdAsignacionInicial,
            $maxActual,
            'La asignación debe quedar registrada en asignacion_carril antes de la limpieza en tearDown'
        );
    }
}