<?php

namespace Tests\Selenium\Antropometria;

// Cargar clases base SIN tocar composer.json
require_once __DIR__ . '/../BaseSeleniumTestCase.php';
require_once __DIR__ . '/../Pages/AntropometriaPage.php';

use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\AntropometriaPage;

class AntropometriaCajaNegraTest extends BaseSeleniumTestCase
{
    private function page(): AntropometriaPage
    {
        return new AntropometriaPage($this->driver, self::$config['base_url']);
    }

    // ══════════════════════════════════════════════════════════════════
    // Grupo A — Preview IMC (05.01 – 05.03)
    // ══════════════════════════════════════════════════════════════════

    public function test_CP_CN_05_01_imc_preview_verde(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();
        $p->escribirPeso(75);
        $p->escribirTalla(180);

        $this->wait->until(fn() => $p->leerImcPreview() !== '--');
        // 75/1.80² = 23.148... → toFixed(2) = 23.15
        $this->assertSame('23.15', $p->leerImcPreview(), 'IMC esperado 23.15 (no 23.13, error aritmético de la matriz)');
        $this->assertStringContainsString('text-emerald-600', $p->claseImcPreview());
    }

    public function test_CP_CN_05_02_imc_preview_azul_bajo_peso(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();
        $p->escribirPeso(50);
        $p->escribirTalla(180);

        $this->wait->until(fn() => $p->leerImcPreview() !== '--');
        $this->assertSame('15.43', $p->leerImcPreview());
        $this->assertStringContainsString('text-blue-600', $p->claseImcPreview());
    }

    public function test_CP_CN_05_03_imc_preview_rojo_obesidad(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();
        $p->escribirPeso(100);
        $p->escribirTalla(180);

        $this->wait->until(fn() => $p->leerImcPreview() !== '--');
        $this->assertSame('30.86', $p->leerImcPreview());
        $this->assertStringContainsString('text-red-600', $p->claseImcPreview());
    }

    // ══════════════════════════════════════════════════════════════════
    // Grupo B — Estimar grasa (05.04 – 05.09)
    // ══════════════════════════════════════════════════════════════════

    private function prepEstimar(): AntropometriaPage
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();
        return $p;
    }

    public function test_CP_CN_05_04_estimar_masculino(): void
    {
        $idM = self::dato('atleta_masculino');
        if (!$idM) $this->markTestSkipped('BD sin atleta masculino.');

        $p = $this->prepEstimar();
        $p->seleccionarAtleta($idM);
        $p->escribirTalla(180);
        $p->escribirPerimetro(80);
        $p->clickEstimar();

        $this->wait->until(fn() => $p->leerGrasa() !== '');
        // 64 - 20*(180/80) = 64 - 45 = 19.0
        $this->assertEqualsWithDelta(19.0, (float) $p->leerGrasa(), 1.0);
        $p->cerrarAlerta(); // cerrar SweetAlert de éxito
    }

    public function test_CP_CN_05_05_estimar_femenino(): void
    {
        $idF = self::dato('atleta_femenino');
        if (!$idF) $this->markTestSkipped('BD sin atleta femenino.');

        $p = $this->prepEstimar();
        $p->seleccionarAtleta($idF);
        $p->escribirTalla(180);
        $p->escribirPerimetro(80);
        $p->clickEstimar();

        $this->wait->until(fn() => $p->leerGrasa() !== '');
        // 76 - 20*(180/80) = 76 - 45 = 31.0
        $this->assertEqualsWithDelta(31.0, (float) $p->leerGrasa(), 1.0);
        $p->cerrarAlerta();
    }

    public function test_CP_CN_05_06_estimar_sin_atleta(): void
    {
        $p = $this->prepEstimar();
        $p->clickEstimar();

        $txt = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
        $this->assertStringContainsStringIgnoringCase('seleccione un atleta', $txt);
        $this->assertSame('', $p->leerGrasa());
    }

    public function test_CP_CN_05_07_estimar_sin_talla_o_perimetro(): void
    {
        $idM = self::dato('atleta_masculino');
        if (!$idM) $this->markTestSkipped('BD sin atleta masculino.');

        $p = $this->prepEstimar();
        $p->seleccionarAtleta($idM);
        $p->clickEstimar();

        $txt = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
        $this->assertStringContainsStringIgnoringCase('Datos insuficientes', $txt);
    }

    public function test_CP_CN_05_08_estimar_perimetro_cero(): void
    {
        // Ajuste: el JS valida perimetroCm <= 0 con mensaje "Datos insuficientes"
        // (no "El perímetro debe ser mayor a 0" como decía la matriz)
        $idM = self::dato('atleta_masculino');
        if (!$idM) $this->markTestSkipped('BD sin atleta masculino.');

        $p = $this->prepEstimar();
        $p->seleccionarAtleta($idM);
        $p->escribirTalla(180);
        $p->escribirPerimetro(0);
        $p->clickEstimar();

        $txt = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
        $this->assertStringContainsStringIgnoringCase('Datos insuficientes', $txt,
            "Debe rechazar perímetro=0. Obtenido: '{$txt}'");
    }

   public function test_CP_CN_05_09_estimar_sexo_null(): void
{
    $this->login();
    $p = $this->page();
    $p->abrir();
    $p->abrirModalRegistrar();

    // Inyectar una opción con data-sexo vacío (simula atleta con sexo NULL/"" en el backend)
    $this->driver->executeScript(<<<JS
        const sel = document.getElementById('id_atleta');
        const opt = document.createElement('option');
        opt.value = '99999';
        opt.setAttribute('data-sexo', '');   // caso: a.sexo === '' o null
        opt.textContent = 'Atleta NULL Test';
        sel.appendChild(opt);
        sel.value = '99999';
        sel.dispatchEvent(new Event('change', {bubbles: true}));
    JS);

    $p->escribirTalla(180);
    $p->escribirPerimetro(80);
    $p->clickEstimar();

    // Debe rechazar con mensaje de sexo
    $this->wait->until(function () use ($p) {
        return $p->leerTituloAlerta() !== '' || $p->leerTextoAlerta() !== '';
    });
    $txt = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
    $this->assertStringContainsStringIgnoringCase('sexo', $txt,
        "Debe rechazar con 'El atleta no tiene sexo registrado'. Obtenido: '{$txt}'");
    $this->assertSame('', $p->leerGrasa(), 'No debió calcularse grasa');

    // ⬇️ CERRAR el SweetAlert del primer escenario antes de continuar
    $this->driver->executeScript("if (typeof Swal !== 'undefined') { Swal.close(); }");
    $this->wait->until(function () {
        return empty($this->driver->findElements(
            \Facebook\WebDriver\WebDriverBy::cssSelector('.swal2-container.swal2-backdrop-show')
        ));
    });
    $this->sleepSec(0.3);

    // Segundo escenario: data-sexo="null" (string) que es lo que emite el template literal actual
    $this->driver->executeScript(<<<JS
        const sel = document.getElementById('id_atleta');
        const opt = sel.querySelector('option[value="99999"]');
        opt.setAttribute('data-sexo', 'null');
        sel.value = '99999';
        sel.dispatchEvent(new Event('change', {bubbles: true}));
    JS);

    $p->escribirTalla(180);
    $p->escribirPerimetro(80);
    $p->clickEstimar();

    $this->wait->until(function () use ($p) {
        return $p->leerTituloAlerta() !== '' || $p->leerTextoAlerta() !== '';
    });
    $txt2 = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
    $this->assertStringContainsStringIgnoringCase('sexo', $txt2,
        "Debe rechazar también con data-sexo='null'. Obtenido: '{$txt2}'");
    $this->assertSame('', $p->leerGrasa(), 'No debió calcularse grasa con data-sexo="null"');

    // ⬇️ CERRAR el SweetAlert final (limpieza para el siguiente test)
    $this->driver->executeScript("if (typeof Swal !== 'undefined') { Swal.close(); }");
}

    // ══════════════════════════════════════════════════════════════════
    // Grupo C — Historial y calendario (05.10 – 05.13)
    // ══════════════════════════════════════════════════════════════════

    public function test_CP_CN_05_10_historial_con_mediciones_renderiza_chartjs(): void
    {
        $idAtleta = self::dato('atleta_con_mediciones');
        if (!$idAtleta) $this->markTestSkipped('BD sin atleta con mediciones.');

        $this->login();
        $p = $this->page();
        $p->abrir();

        try {
            $p->abrirHistorial($idAtleta);
        } catch (\Throwable $e) {
            $this->markTestSkipped('Atleta sin botón "Ver Historial" visible.');
        }

        $this->wait->until(fn() => count($p->canvasesHistorial()) >= 2);
        $this->assertGreaterThanOrEqual(2, count($p->canvasesHistorial()));

        $errs = $this->erroresConsola();
        $this->assertEmpty($errs, 'Errores JS: ' . json_encode($errs));
    }

    public function test_CP_CN_05_11_historial_sin_mediciones(): void
    {
        $idAtleta = self::dato('atleta_sin_mediciones');
        if (!$idAtleta) $this->markTestSkipped('BD sin atleta sin mediciones.');

        $this->login();
        $p = $this->page();
        $p->abrir();

        try {
            $p->abrirHistorial($idAtleta);
        } catch (\Throwable $e) {
            $this->markTestSkipped('Atleta sin botón "Ver Historial" visible.');
        }

        $this->sleepSec(0.8);
        $texto = $p->textoModalHistorial();
        $this->assertStringContainsString('No hay mediciones previas', $texto);
    }

   public function test_CP_CN_05_12_input_fecha_min_max(): void
{
    $this->login();
    $p = $this->page();
    $p->abrir();
    $p->abrirModalRegistrar();

    $fecha = $this->driver->findElement(WebDriverBy::id('fecha'));
    $this->sleepSec(0.3); // esperar a configurarLimitesCalendario()

    $min = $fecha->getAttribute('min');
    $max = $fecha->getAttribute('max');

    $this->assertNotEmpty($min, 'Input #fecha sin min (configurarLimitesCalendario no corrió)');
    $this->assertNotEmpty($max, 'Input #fecha sin max');

    // Comparar con la fecha del NAVEGADOR (no del servidor) para evitar desfase de zona horaria
    $hoyNavegador = $this->driver->executeScript(
        "const d=new Date(); const off=d.getTimezoneOffset()*60000;
         return new Date(d-off).toISOString().split('T')[0];"
    );
    $this->assertSame($hoyNavegador, $max, "max debe ser hoy según el navegador");

    // min debe ser exactamente 1 mes atrás del navegador
    $haceUnMesNavegador = $this->driver->executeScript(
        "const d=new Date(); d.setMonth(d.getMonth()-1); const off=d.getTimezoneOffset()*60000;
         return new Date(d-off).toISOString().split('T')[0];"
    );
    $this->assertSame($haceUnMesNavegador, $min, "min debe ser hace 1 mes según el navegador");
}

public function test_CP_CN_05_13_fecha_anterior_a_evento_muestra_error(): void
{
    $this->login();
    $p = $this->page();
    $p->abrir();
    $p->abrirModalRegistrar();

    // Forzar fecha inválida vía JS y disparar eventos para activar feedback
    $this->driver->executeScript(<<<JS
        const f = document.getElementById('fecha');
        f.value = '2020-01-01';
        f.dispatchEvent(new Event('input', {bubbles: true}));
        f.dispatchEvent(new Event('change', {bubbles: true}));
        f.dispatchEvent(new Event('blur', {bubbles: true}));
    JS);
    $this->sleepSec(0.3);

    // 1) HTML5 sigue bloqueando
    $underflow = $this->driver->executeScript(
        "return document.getElementById('fecha').validity.rangeUnderflow;"
    );
    $this->assertTrue($underflow, 'HTML5 debe reportar rangeUnderflow');

    // 2) Feedback visual: borde rojo
    $clases = $this->driver->findElement(
        \Facebook\WebDriver\WebDriverBy::id('fecha')
    )->getAttribute('class');
    $this->assertStringContainsString('border-red-500', $clases,
        "Debe aplicar border-red-500. Clases actuales: '{$clases}'");

    // 3) Mensaje de error visible
    $msgs = $this->driver->findElements(
        \Facebook\WebDriver\WebDriverBy::id('fecha_error_msg')
    );
    $this->assertNotEmpty($msgs, 'Debe existir #fecha_error_msg');
    $this->assertTrue($msgs[0]->isDisplayed());
    $this->assertStringContainsStringIgnoringCase(
        'rango', $msgs[0]->getText(),
        'El mensaje debe mencionar el rango permitido'
    );
}
    // ══════════════════════════════════════════════════════════════════
    // Grupo D — Editar / Anular / Papelera (05.14 – 05.16)
    // ══════════════════════════════════════════════════════════════════

  public function test_CP_CN_05_14_editar_abre_modal_con_justificacion(): void
{
    $this->login();
    $p = $this->page();
    $p->abrir();

    // Atleta con mediciones (usa el dato del entorno de prueba)
    $idAtleta = self::dato('atleta_con_mediciones') ?: self::dato('atleta_principal');
    if (!$idAtleta) {
        $this->fail('No hay atleta con mediciones en el entorno de prueba.');
    }

    // Abrir historial DIRECTAMENTE por JS (evita fragilidad de la navegación por botón)
    $this->driver->executeScript("verHistorial({$idAtleta}, 'Test Atleta');");

    // 1) Esperar modal
    $this->wait->until(
        \Facebook\WebDriver\WebDriverExpectedCondition::visibilityOfElementLocated(
            \Facebook\WebDriver\WebDriverBy::id('modalGraficas')
        )
    );

    // 2) Esperar a que la tabla se pueble (crítico — antes era sleep fijo de 1s)
    $this->wait->until(function () {
        return (int) $this->driver->executeScript(
            "return document.querySelectorAll('#tablaHistorialBody tr').length;"
        ) > 0;
    }, 10000);
    $this->sleepSec(0.5);

    // 3) Diagnóstico si falla
    $permisos = $this->driver->executeScript(
        "return JSON.stringify(PERMISOS_ANTROPOMETRIA);"
    );
    $filas = $this->driver->executeScript(
        "return document.querySelectorAll('#tablaHistorialBody tr').length;"
    );

    $botones = $this->driver->findElements(
        \Facebook\WebDriver\WebDriverBy::cssSelector("#modalGraficas button[data-action='editar']")
    );
    if (empty($botones)) {
        $this->fail(
            "No se encontró botón Editar. Filas: {$filas}. Permisos: {$permisos}. "
          . "Verifica que el admin tenga PERMISOS_ANTROPOMETRIA.registrar === true "
          . "y que el atleta {$idAtleta} tenga mediciones."
        );
    }

    // 4) Click vía JS (más fiable que click nativo sobre ícono)
    $this->driver->executeScript("arguments[0].click();", [$botones[0]]);

    // 5) Esperar modal de edición
    $this->wait->until(
        \Facebook\WebDriver\WebDriverExpectedCondition::visibilityOfElementLocated(
            \Facebook\WebDriver\WebDriverBy::id('modalMedicion')
        )
    );
    $this->sleepSec(0.8);

    // 6) Verificar modo "Corregir Medición"
    $modalText = $this->driver->findElement(
        \Facebook\WebDriver\WebDriverBy::id('modalMedicion')
    )->getText();
    $this->assertMatchesRegularExpression('/corregir|editar/i', $modalText,
        'El modal debe estar en modo "Corregir Medición"');

    // 7) Justificación visible y requerida
    $textarea = $this->driver->findElement(
        \Facebook\WebDriver\WebDriverBy::id('justificacion')
    );
    $this->assertTrue($textarea->isDisplayed(), 'El campo justificación debe ser visible');
    $this->assertSame('requerido|texto', $textarea->getAttribute('data-validar'));
}

    public function test_CP_CN_05_15_anular_cancelar_no_envia_request(): void
{
    $idAtleta = self::dato('atleta_con_mediciones');
    if (!$idAtleta) $this->markTestSkipped('BD sin atleta con mediciones.');

    $this->login();
    $p = $this->page();
    $p->abrir();

    // Abrir modal historial ANTES de interceptar
    try {
        $p->abrirHistorial($idAtleta);
    } catch (\Throwable $e) {
        $this->markTestSkipped('Sin botón "Ver Historial".');
    }

    $this->sleepSec(1.0); // dejar terminar todos los fetch del modal

    // AHORA interceptar (limpia el log previo)
    $this->interceptarFetch();

    $botones = $this->driver->findElements(
        WebDriverBy::cssSelector("button[data-action='anular']")
    );
    if (empty($botones)) {
        $this->markTestSkipped('Sin botón "Anular" en el modal (falta permiso eliminar).');
    }

    $botones[0]->click();
    $this->wait->until(
        WebDriverExpectedCondition::visibilityOfElementLocated(
            WebDriverBy::cssSelector('.swal2-popup')
        )
    );

    $p->cancelarAlerta();
    $this->sleepSec(1.0);

    // Filtrar: solo requests POST/PUT/DELETE con accion=anular cuentan
    $reqs = $this->requestsInterceptadas();
    $anulaciones = array_filter($reqs, function ($r) {
        return strpos($r['url'], 'accion=anular') !== false;
    });

    $this->assertEmpty(
        $anulaciones,
        'Se envió una request de anulación tras cancelar: ' . json_encode($anulaciones)
    );
}

    public function test_CP_CN_05_16_toggle_papelera_cambia_titulo_y_borde(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->togglePapelera();
        $this->sleepSec(0.8);

        $titulo = $p->tituloTabla();
        $this->assertMatchesRegularExpression('/papelera|anuladas/i', $titulo);

        $claseTitulo = $p->claseTituloTabla();
        $this->assertStringContainsString('text-red-600', $claseTitulo);

        // El borde superior está en #tablaAntropometriaContainer
        $claseContainer = $p->claseContainerTabla();
        $this->assertStringContainsString('border-t-red-500', $claseContainer);
    }

    // ══════════════════════════════════════════════════════════════════
    // Grupo E — Widgets de alertas (05.17 – 05.19)
    // ══════════════════════════════════════════════════════════════════

    public function test_CP_CN_05_17_widget_alertas_con_datos(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $this->sleepSec(1.5);

        $items = $p->itemsAlertasBiologicas();
        if (empty($items)) {
            $this->markTestSkipped('BD sin alertas biológicas activas de ANTROPOMETRÍA.');
        }

        $txt = $items[0]->getText();
        $this->assertMatchesRegularExpression('/alta|media|baja/i', $txt);
        $this->assertStringContainsString('Ver Evolución', $txt);
    }

   /*  public function test_CP_CN_05_18_widget_alertas_sin_datos(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $this->sleepSec(1.5);

        if (!empty($p->itemsAlertasBiologicas())) {
            $this->markTestSkipped('Hay alertas activas; este CP requiere 0 alertas.');
        }

        $this->assertStringContainsString(
            'No hay alertas activas',
            $p->textoWidgetAlertas()
        );
    } */

    public function test_CP_CN_05_18_widget_alertas_sin_datos(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();

        // Simula respuesta [] en obtenerAlertasActivas sin tocar datos reales de sis_natacion
        $p->simularAlertasBiologicasVacias();

        $this->assertEmpty(
            $p->itemsAlertasBiologicas(),
            'No deben renderizarse ítems de alerta cuando el endpoint responde vacío.'
        );
        $this->assertStringContainsString(
            'No hay alertas activas',
            $p->textoWidgetAlertas()
        );
    }

    public function test_CP_CN_05_19_tabla_alertas_vencidas(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $this->sleepSec(1.5);

        $filas = $p->filasAlertasVencidas();
        $conDatos = array_filter($filas, function ($f) {
            return strpos($f->getText(), 'Cargando') === false
                && strpos($f->getText(), 'No hay atletas') === false
                && trim($f->getText()) !== '';
        });

        if (empty($conDatos)) {
            $this->markTestSkipped('BD sin atletas con evaluación vencida.');
        }

        $revisadas = 0;
        foreach ($conDatos as $fila) {
            if ($revisadas++ >= 3) break;
            $this->assertStringContainsString('Medir ahora', $fila->getText());
        }
    }
}