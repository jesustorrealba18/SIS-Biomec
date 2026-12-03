<?php

namespace Tests\Selenium\Drills;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\DrillsPage::class)) {
    require_once __DIR__ . '/../Pages/DrillsPage.php';
}

use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\DrillsPage;

#[TestDox('Drills Caja Negra (Tests\Selenium\Drills\DrillCajaNegra)')]
class DrillCajaNegraTest extends BaseSeleniumTestCase
{
    private DrillsPage $page;
    private static int $maxIdDrillInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            self::$maxIdDrillInicial = (int) self::conectarBdDrills()
                ->query('SELECT COALESCE(MAX(id_drill), 0) FROM drills')
                ->fetchColumn();
        } catch (\Throwable $e) {
            self::$maxIdDrillInicial = 0;
        }
    }

    private static function conectarBdDrills(): PDO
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
        $this->page = new DrillsPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

   /*  protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBdDrills();
            if (self::$maxIdDrillInicial > 0) {
                $stmt = $pdo->prepare('DELETE FROM drills WHERE id_drill > :maxId');
                $stmt->execute([':maxId' => self::$maxIdDrillInicial]);
            }
            $stmtNombre = $pdo->prepare("DELETE FROM drills WHERE nombre LIKE 'Ejercicio Test Auto%'");
            $stmtNombre->execute();
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        parent::tearDown();
    } */
   protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBdDrills();
            $stmt = $pdo->prepare('DELETE FROM drills WHERE id_drill > :maxId');
            $stmt->execute([':maxId' => self::$maxIdDrillInicial]);

            $stmtNombre = $pdo->prepare("DELETE FROM drills WHERE nombre LIKE 'Ejercicio Test%'");
            $stmtNombre->execute();
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        parent::tearDown();
    }

    #[Test]
    #[TestDox('CP-CN-07.01: Modal de registro de drills navega correctamente por los 3 pasos del asistente')]
    public function cp_cn_07_01_navegacion_wizard_3_pasos(): void
    {
        $this->page->abrirModalRegistro();
        $this->assertTrue($this->page->modalDrillsVisible(), 'El modal #modalDrills debe abrirse');

        $this->page->llenarPaso1Basico(
            'Ejercicio Test Auto',
            'Mejora de la tecnica de brazada',
            'Esta es una descripcion de prueba automatica con Selenium.'
        );
        $this->page->avanzarSiguientePaso();

        $this->assertTrue($this->page->paso2Visible(), 'El Paso 2 (Detalles) debe hacerse visible al avanzar');

        $this->page->llenarPaso2Detalles(
            'Realizar 4 series de 50 metros alternando ritmo fuerte y suave.',
            '4x50m'
        );
        $this->page->avanzarSiguientePaso();

        $this->assertTrue($this->page->paso3Visible(), 'El Paso 3 debe mostrar el botón #btnGuardar');
    }

   #[Test]
    #[TestDox('CP-CN-07.02: Registrar drill completo muestra confirmación exitosa y persiste en BD')]
    public function cp_cn_07_02_registrar_drill_exitoso(): void
    {
        $sufijo = chr(random_int(65, 90)) . chr(random_int(65, 90)) . chr(random_int(65, 90));
        $nombrePrueba = 'Ejercicio Test ' . $sufijo;

        $this->page->abrirModalRegistro();
        $this->page->llenarPaso1Basico(
            $nombrePrueba,
            'Mejora de la tecnica de brazada',
            'Esta es una descripcion de prueba automatica con Selenium.'
        );
        $this->page->avanzarSiguientePaso();

        $this->page->llenarPaso2Detalles(
            'Realizar 4 series de 50 metros alternando ritmo fuerte y suave.',
            '4x50m'
        );
        $this->page->avanzarSiguientePaso();
        $this->page->guardarDrill();

        $alerta = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Transacción Exitosa|Correcto|Éxito/i',
            $alerta['titulo'],
            "Se esperaba alerta de éxito y se obtuvo: [{$alerta['titulo']}] - {$alerta['mensaje']}"
        );

        $this->page->cerrarAlertaSwal();

        $pdo = self::conectarBdDrills();
        $bdActual = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $maxActual = (int) $pdo->query('SELECT COALESCE(MAX(id_drill), 0) FROM drills')->fetchColumn();

        $this->assertGreaterThan(
            self::$maxIdDrillInicial,
            $maxActual,
            "No se detectó nuevo id_drill en la BD '{$bdActual}' (inicial: " . self::$maxIdDrillInicial . ", actual: {$maxActual}). Verifica que tests/Selenium/config.php apunte a la misma BD que Apache."
        );
    }
}