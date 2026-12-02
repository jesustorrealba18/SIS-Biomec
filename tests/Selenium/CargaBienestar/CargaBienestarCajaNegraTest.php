<?php

namespace Tests\Selenium\CargaBienestar;

require_once __DIR__ . '/../BaseSeleniumTestCase.php';
require_once __DIR__ . '/../Pages/CargaBienestarPage.php';

use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\CargaBienestarPage;

class CargaBienestarCajaNegraTest extends BaseSeleniumTestCase
{
    private function page(): CargaBienestarPage
    {
        return new CargaBienestarPage($this->driver, self::$config['base_url']);
    }

    // ══════════════════════════════════════════════════════════════════
    // CP-CN-11.01 — Validación de campos requeridos
    // ══════════════════════════════════════════════════════════════════
    public function test_CP_CN_11_01_validacion_campos_requeridos(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();

        // Quitamos el required de HTML5 para probar la validación del JS
        $p->desactivarValidacionHTML5();

        // Intentar guardar sin llenar nada
        $p->clickGuardar();
        
        // El JS muestra una alerta de validación
        $txt = $p->leerTituloAlerta();
        $this->assertStringContainsStringIgnoringCase('Validación', $txt, 'No apareció el SweetAlert de validación.');
        $this->assertTrue($p->modalEstaVisible(), 'El modal se cerró a pesar de los errores.');

        $p->cerrarAlerta();
    }

    // ══════════════════════════════════════════════════════════════════
    // CP-CN-11.02 — Bloqueo de rango RPE en tiempo real
    // ══════════════════════════════════════════════════════════════════
    public function test_CP_CN_11_02_rango_rpe_se_autocorrige(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();

        // El JS tiene un listener que si el valor > 10 lo pone en 10
        $p->escribirRPE('15');
        
        usleep(500000); // esperar al evento input

        $this->assertEquals('10', $p->leerValorRPE(), 'El campo RPE debió autocorregirse a 10.');
        
        $this->driver->executeScript("cerrarModalRPE();");
    }

    // ══════════════════════════════════════════════════════════════════
    // CP-CN-11.03 — Toggle de Papelera cambia el título
    // ══════════════════════════════════════════════════════════════════
               public function test_CP_CN_11_03_toggle_papelera_cambia_titulo(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();

        // 1. El botón debe empezar diciendo "Activos"
        $textoInicial = $p->leerTextoBotonPapelera();
        $this->assertStringContainsStringIgnoringCase('Activos', $textoInicial, 'El botón debía iniciar en Activos.');

        // 2. Hacemos clic para ir a la papelera
        $p->togglePapelera();

        // 3. El botón debe haber cambiado a "Inactivos"
        $textoFinal = $p->leerTextoBotonPapelera();
        $this->assertStringContainsStringIgnoringCase('Inactivos', $textoFinal, 'El botón no cambió a Inactivos. Texto obtenido: ' . $textoFinal);
    }

    // ══════════════════════════════════════════════════════════════════
    // CP-CN-11.04 — Abrir modal de Ver Detalle
    // ══════════════════════════════════════════════════════════════════
           public function test_CP_CN_11_04_abrir_modal_ver_detalle(): void
    {
        // 1. PREPARACIÓN: Inyectar un RPE directamente en BD
        try {
            $pdo = new \PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            $pdo->exec("INSERT INTO registro_rpe (id_atleta, fecha, rpe, duracion_minutos) 
                        VALUES (9, CURDATE(), 5, 60)");
            $idInsertado = $pdo->lastInsertId();
        } catch (\Exception $e) {
            $this->markTestSkipped('No se pudo preparar el escenario en BD: ' . $e->getMessage());
        }

        $this->login();
        $p = $this->page();
        
        // Abrir forzará la recarga de la tabla y esperará a que se pueble
        $p->abrir();

        // 2. ABRIR EL DETALLE
        try {
            $p->abrirModalDetalle();
        } catch (\Exception $e) {
            $this->fail('No se encontró el botón de detalle tras inyectar el registro. Tabla: ' . $this->driver->findElement(\Facebook\WebDriver\WebDriverBy::id('tablaCuerpoRPE'))->getText());
        }

        $this->assertTrue($p->detalleEsVisible(), 'El modal de detalle no se hizo visible.');
        
        $this->driver->executeScript("cerrarModalVerRPE();");

        // 3. LIMPIEZA
        if (isset($idInsertado)) {
            $pdo->exec("DELETE FROM registro_rpe WHERE id_rpe = " . (int)$idInsertado);
        }
    }
}