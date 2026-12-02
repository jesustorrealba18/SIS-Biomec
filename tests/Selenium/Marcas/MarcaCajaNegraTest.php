<?php

namespace Tests\Selenium\Marcas;

use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\MarcasPage;

/**
 * Pruebas de Caja Negra E2E del módulo de Marcas (RF-06.1, RF-06.2, RF-08, Telemetría)
 * usando BaseSeleniumTestCase y config.php.
 *
 * Ejecución:
 *   vendor/bin/phpunit tests/Selenium/Marcas/MarcaCajaNegraTest.php --testdox
 */
class MarcaCajaNegraTest extends BaseSeleniumTestCase
{
    private MarcasPage $page;
    private static int $maxIdMarcaInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$maxIdMarcaInicial = (int) self::conectarBdMarcas()
            ->query('SELECT COALESCE(MAX(id_marca), 0) FROM marcas')
            ->fetchColumn();
    }

    private static function conectarBdMarcas(): PDO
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
        $this->page = new MarcasPage($this->driver, self::$config['base_url'], $this->wait);
        
        
        $this->page->abrir();
$this->page->establecerModoCronometro('manual');

    }

    protected function tearDown(): void
    {
        if ($this->driver) {
            try {
                $this->driver->executeScript("localStorage.removeItem('sgrd_crono_mode');");
            } catch (\Throwable $e) {
                // Ignorar si la sesión del navegador ya cerró
            }
        }

        // Limpiar registros de prueba creados durante el test para mantener intacta la BD
        try {
            $pdo = self::conectarBdMarcas();
            $stmtSplits = $pdo->prepare('DELETE FROM marcas_splits WHERE id_marca > :maxId');
            $stmtSplits->execute([':maxId' => self::$maxIdMarcaInicial]);

            $stmtSwolf = $pdo->prepare('DELETE FROM marcas_swolf WHERE id_marca > :maxId');
            $stmtSwolf->execute([':maxId' => self::$maxIdMarcaInicial]);

            $stmtMarcas = $pdo->prepare('DELETE FROM marcas WHERE id_marca > :maxId');
            $stmtMarcas->execute([':maxId' => self::$maxIdMarcaInicial]);
        } catch (\Throwable $e) {
            // No bloquear el cierre del driver si falla la limpieza
        }

        parent::tearDown();
    }

    #[Test]
    #[TestDox('CP-CN-06.01: Seleccionar 100m genera dinámicamente 4 cajas de parciales cada 25m')]
    public function cp_cn_06_01_seleccionar_100m_genera_4_cajas_splits(): void
    {
        $this->page->abrirModalRegistro();
        $this->page->seleccionarDistancia('100');

        $this->assertTrue($this->page->contenedorSplitsVisible(), 'El contenedor de splits debe mostrarse');

        $inputsSplits = $this->page->obtenerInputsSplits();
        $this->assertCount(4, $inputsSplits, 'Una prueba de 100m debe generar exactamente 4 cajas de splits');

        $nombres = array_map(fn($el) => $el->getAttribute('name'), $inputsSplits);
        $this->assertSame(['splits[25]', 'splits[50]', 'splits[75]', 'splits[100]'], $nombres);
        $this->assertStringContainsString('4 Tramos', $this->page->textoContadorSplits());
    }

    #[Test]
    #[TestDox('CP-CN-06.02: Piscina 50m y distancia 200m genera 8 splits y 3 virajes en paredes reales')]
    public function cp_cn_06_02_piscina_50m_y_200m_genera_8_splits_y_3_virajes(): void
    {
        $this->page->abrirModalRegistro();
        $this->page->seleccionarTipoPiscina('50m');
        $this->page->seleccionarDistancia('200');

        $inputsSplits = $this->page->obtenerInputsSplits();
        $inputsVirajes = $this->page->obtenerInputsVirajes();

        $this->assertCount(8, $inputsSplits, '200m / 25m debe generar exactamente 8 cajas de splits');
        $this->assertCount(3, $inputsVirajes, 'En piscina de 50m sobre 200m solo hay paredes reales en 50m, 100m y 150m');

        $nombresVirajes = array_map(fn($el) => $el->getAttribute('name'), $inputsVirajes);
        $this->assertSame(['virajes[50]', 'virajes[100]', 'virajes[150]'], $nombresVirajes);
    }

    #[Test]
    #[TestDox('CP-CN-06.03: Incoherencia matemática (01:00.00 vs splits 59.50) pinta rojo y bloquea envío')]
    public function cp_cn_06_03_incoherencia_matematica_pinta_rojo_y_bloquea_guardado(): void
    {
        $this->page->abrirModalRegistro();
        $this->page->seleccionarPrimeraSesionYAtleta();
        $this->page->seleccionarEstilo('Libre');
        $this->page->seleccionarTipoPiscina('50m');
        $this->page->seleccionarDistancia('100');

        $this->page->ingresarTiempoFinal('01:00.00');
        $this->page->ingresarSplits([
            25  => '15.00',
            50  => '15.00',
            75  => '15.00',
            100 => '14.50', // Suma = 59.50s (diferencia de 0.50s > tolerancia 0.015s)
        ]);

        $this->assertTrue($this->page->inputTiempoFinalTieneBordeRojo(), 'El input de tiempo final debe pintarse en rojo');
        $this->assertTrue($this->page->contenedorSplitsTieneBordeRojo(), 'El contenedor de splits debe pintarse en rojo');
        $this->assertStringContainsString('59.50s', $this->page->textoAlertaCoherencia());
        $this->assertStringContainsString('60.00s', $this->page->textoAlertaCoherencia());

        $this->page->enviarFormulario();

        $textoAlerta = $this->page->textoSweetAlert();
        $this->assertStringContainsString('Incoherencia Matemática', $textoAlerta);
        $this->page->cerrarSweetAlert();
        $this->assertTrue($this->page->modalRegistroVisible(), 'El modal debe seguir abierto tras bloquear el guardado');
    }

    #[Test]
    #[TestDox('CP-CN-06.04: Modal Ver Detalle renderiza las 2 gráficas de Chart.js (evolución y caída de ritmo)')]
    public function cp_cn_06_04_modal_ver_detalle_renderiza_dos_graficas_chartjs(): void
    {
        // Registrar una marca con splits para garantizar que ambas gráficas se rendericen
        $this->page->abrirModalRegistro();
        $this->page->seleccionarPrimeraSesionYAtleta();
        $this->page->seleccionarEstilo('Libre');
        $this->page->seleccionarTipoPiscina('50m');
        $this->page->seleccionarDistancia('100');
        $this->page->ingresarTiempoFinal('01:02.00');
        $this->page->ingresarSplits([
            25  => '15.00',
            50  => '15.50',
            75  => '15.70',
            100 => '15.80',
        ]);
       $this->page->enviarFormulario();
        $this->page->cerrarSweetAlert();
        $this->page->esperarTablaCargada();

     

        $buscadorTabla = $this->wait->until(
    \Facebook\WebDriver\WebDriverExpectedCondition::visibilityOfElementLocated(
        \Facebook\WebDriver\WebDriverBy::cssSelector('#tablaMarcas_filter input')
    )
);
$buscadorTabla->clear();
$buscadorTabla->sendKeys('01:02.00');

$this->wait->until(function () {
    $fila = $this->driver->findElement(\Facebook\WebDriver\WebDriverBy::cssSelector('#tbodyMarcas tr:first-child'));
    return str_contains($fila->getText(), '01:02.00');
});

$this->page->abrirDetallePrimeraMarca();

        $infoGraficas = $this->driver->executeScript("
            const g1 = Chart.getChart('canvasEvolucion');
            const g2 = Chart.getChart('graficaSplits');
            return {
                g1Existe: Boolean(g1),
                g2Existe: Boolean(g2),
                g1Tipo: g1 ? g1.config.type : null,
                g2Tipo: g2 ? g2.config.type : null,
                g1Color: g1 ? g1.data.datasets[0].borderColor : null,
                g2Color: g2 ? g2.data.datasets[0].borderColor : null,
                g2Labels: g2 ? g2.data.labels : []
            };
        ");

        $this->assertTrue($infoGraficas['g1Existe'], 'Debe renderizarse la gráfica histórica en #canvasEvolucion');
        $this->assertTrue($infoGraficas['g2Existe'], 'Debe renderizarse la gráfica de splits en #graficaSplits');
        $this->assertSame('line', $infoGraficas['g1Tipo']);
        $this->assertSame('line', $infoGraficas['g2Tipo']);
        $this->assertSame('#6366f1', $infoGraficas['g1Color']);
        $this->assertSame('#06b6d4', $infoGraficas['g2Color']);
        $this->assertSame(['25m', '50m', '75m', '100m'], $infoGraficas['g2Labels']);
    }

    #[Test]
    #[TestDox('CP-CN-06.05: Normalización FINA convierte tiempos de 25m a 50m y muestra badge visual')]
    public function cp_cn_06_05_normalizacion_fina_convierte_tiempos_25m_a_50m_con_badge(): void
    {
        // Registrar marca en piscina corta (25m) para probar la conversión FINA
        $this->page->abrirModalRegistro();
        $this->page->seleccionarPrimeraSesionYAtleta();
        $this->page->seleccionarEstilo('Libre');
        $this->page->seleccionarTipoPiscina('25m');
        $this->page->seleccionarDistancia('100');
        $this->page->ingresarTiempoFinal('01:00.00');
        $this->page->enviarFormulario();
        $this->page->cerrarSweetAlert();

        $this->page->filtrarPorPiscina('25m');

        $celdaTiempoAntes = trim($this->driver->findElement(WebDriverBy::cssSelector('#tbodyMarcas tr:first-child td:nth-child(4)'))->getText());
        $this->assertStringNotContainsString('50m', $celdaTiempoAntes);

        $this->page->cambiarModoNormalizacion('a_50m');

        $this->wait->until(function () {
            $badges = $this->driver->findElements(WebDriverBy::cssSelector('#tbodyMarcas tr:first-child td:nth-child(4) .fa-magic'));
            return count($badges) > 0;
        });

        $celdaTiempoDespues = $this->driver->findElement(WebDriverBy::cssSelector('#tbodyMarcas tr:first-child td:nth-child(4)'));
        $textoDespues = trim($celdaTiempoDespues->getText());
        $badge = $celdaTiempoDespues->findElement(WebDriverBy::cssSelector('span[title^="Normalizado a 50m"]'));

        $this->assertStringContainsStringIgnoringCase(
    '50m',
    $textoDespues,
    'Debe mostrarse el badge 50m junto al tiempo normalizado'
);
        $this->assertNotSame($celdaTiempoAntes, $textoDespues, 'El tiempo normalizado debe reflejar la multiplicación por el factor FINA');
        $this->assertStringContainsString('Normalizado a 50m', $badge->getAttribute('title') ?? '');
    }

    #[Test]
    #[TestDox('CP-CN-06.06: CronometroSeguro bloquea envío forzado si no se pulsó Confirmar y Volver')]
    public function cp_cn_06_06_cronometro_live_bloquea_envio_sin_confirmar_y_volver(): void
    {
        $this->page->establecerModoCronometro('live');
        // 1. Cambiamos la configuración del usuario a modo LIVE
       

        $this->page->establecerModoCronometro('live');
        $this->page->abrirModalRegistro();

        // 2. Abrimos el modal. El JS de la página debería OCULTAR la caja manual y MOSTRAR el botón del cronómetro.
        $this->page->seleccionarPrimeraSesionYAtleta();
        $this->page->seleccionarEstilo('Libre');
        $this->page->seleccionarTipoPiscina('50m');
        $this->page->seleccionarDistancia('100');

        // 3. Hacemos clic en el botón del cronómetro (ya visible nativamente)
        $this->page->abrirCronometroEnVivo();
        $this->wait->until(WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalCronoEnVivo')));

        // 4. Cerramos la ventana del cronómetro SIN confirmar (como un usuario que se arrepiente)
        $this->driver->findElement(WebDriverBy::cssSelector('#modalCronoEnVivo button[onclick="cerrarModalCronoLive()"]'))->click();
        
        try {
            $this->wait->until(WebDriverExpectedCondition::alertIsPresent());
            $this->driver->switchTo()->alert()->accept();
        } catch (\Exception $e) { /* Si el crono no inició, no salta el confirm */ }

        $this->wait->until(WebDriverExpectedCondition::invisibilityOfElementLocated(WebDriverBy::id('modalCronoEnVivo')));

        // 5. AHORA EL ATAQUE: El usuario abre la consola F12 e intenta forzar el clic en Guardar
        // Aquí SÍ usamos JS porque estamos simulando a un atacante que manipula el DOM
        $this->driver->executeScript("
            const btn = document.getElementById('btnGuardar');
            btn.classList.remove('hidden');
            btn.click();
        ");

        // 6. Verificamos que el frontend (marcas.js) detectó que no hay datos en la memoria segura
        $textoAlerta = $this->page->textoSweetAlert();
        $this->assertStringContainsString('Alerta de Seguridad', $textoAlerta);
        $this->assertStringContainsString('No hay datos del cronómetro en la memoria segura', $textoAlerta);
        
        $this->page->cerrarSweetAlert();
        $this->assertTrue($this->page->modalRegistroVisible(), 'El modal debe seguir abierto para evitar el guardado');
    }
    
   

    #[Test]
    #[TestDox('CP-CN-06.07: FormData elimina claves splits[] y virajes[] vacías antes de enviar el AJAX')]
    public function cp_cn_06_07_filtrado_de_inputs_splits_vacios_en_formdata(): void
    {
        $this->page->abrirModalRegistro();
        $this->page->seleccionarPrimeraSesionYAtleta();
        $this->page->seleccionarEstilo('Libre');
        $this->page->seleccionarTipoPiscina('50m');
        $this->page->seleccionarDistancia('100');

        // Ingresar únicamente el tiempo final dejando todos los splits y virajes en blanco
        $this->page->ingresarTiempoFinal('00:59.40');

        // Espiar las claves del FormData enviado vía fetch() sin alterar la petición real
        $this->driver->executeScript("
            window.__capturedFormKeys = [];
            const origFetch = window.fetch;
            window.fetch = function(url, options) {
                if (options && options.body instanceof FormData) {
                    window.__capturedFormKeys = Array.from(options.body.keys());
                }
                return origFetch.apply(this, arguments);
            };
        ");

        $this->page->enviarFormulario();

        $textoAlerta = $this->page->textoSweetAlert();
        $this->assertStringContainsString('Operación Exitosa', $textoAlerta);
        $this->page->cerrarSweetAlert();

        $clavesEnviadas = (array) $this->driver->executeScript("return window.__capturedFormKeys || [];");
        $clavesSplitsOVirajes = array_filter(
            $clavesEnviadas,
            fn(string $k) => str_starts_with($k, 'splits[') || str_starts_with($k, 'virajes[')
        );

        $this->assertEmpty(
            $clavesSplitsOVirajes,
            'No deben viajar claves splits[...] ni virajes[...] vacías en el FormData enviado al backend'
        );
    }
}