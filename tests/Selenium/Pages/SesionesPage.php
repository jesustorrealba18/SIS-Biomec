<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

/**
 * Page Object del módulo Sesiones de Entrenamiento (vista/sesiones.php + assets/js/sesiones.js).
 */
class SesionesPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    private function xpathBotonRegistrarEntrenamiento(): WebDriverBy
    {
        return WebDriverBy::xpath(
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZÁÉÍÓÚ', 'abcdefghijklmnopqrstuvwxyzáéíóú'), 'registrar entrenamiento')]"
        );
    }

    public function abrir(): void
    {
        $url = rtrim($this->baseUrl, '/') . '/index.php?p=sesiones';
        $this->driver->get($url);
        $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonRegistrarEntrenamiento())
        );
    }

    public function abrirModalRegistro(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonRegistrarEntrenamiento())
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalSesion'))
        );
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('id_entrenador'))
        );
    }

    public function modalSesionVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalSesion'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false
            && $modal->isDisplayed();
    }

    /**
     * Selecciona el primer entrenador que disponga de grupos activos en la cascada AJAX #id_grupo.
     */
    public function seleccionarEntrenadorYGrupo(): void
    {
        $this->wait->until(function () {
            $opts = $this->driver->findElements(WebDriverBy::cssSelector('#id_entrenador option'));
            return count($opts) > 1;
        });

        $selectEntrenador = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_entrenador')));
        $totalEntrenadores = count($selectEntrenador->getOptions());

        for ($i = 1; $i < $totalEntrenadores; $i++) {
            $selectEntrenador->selectByIndex($i);

            try {
                $esperaCascada = new WebDriverWait($this->driver, 3, 150);
                $esperaCascada->until(function () {
                    $optsGrupo = $this->driver->findElements(WebDriverBy::cssSelector('#id_grupo option'));
                    return count($optsGrupo) > 1;
                });

                $selectGrupo = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_grupo')));
                $selectGrupo->selectByIndex(1);
                return;
            } catch (\Throwable $e) {
                // Si este entrenador no tiene grupos asignados, probar el siguiente
            }
        }

        throw new \RuntimeException('No se encontró ningún entrenador con grupos disponibles en #id_grupo.');
    }

    public function llenarPaso1DatosGenerales(
        string $fecha,
        string $tipoSesion,
        string $duracionMinutos,
        string $observaciones
    ): void {
        $this->seleccionarEntrenadorYGrupo();

        $this->driver->executeScript("
            const elFecha = document.getElementById('fecha');
            if (elFecha) {
                elFecha.value = arguments[0];
                elFecha.dispatchEvent(new Event('input', { bubbles: true }));
                elFecha.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ", [$fecha]);

        $selectTipo = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('tipo_sesion')));
        $selectTipo->selectByValue($tipoSesion);

        $inputDuracion = $this->driver->findElement(WebDriverBy::id('duracion_minutos'));
        $inputDuracion->clear();
        $inputDuracion->sendKeys($duracionMinutos);

        $inputObs = $this->driver->findElement(WebDriverBy::id('observaciones'));
        $inputObs->clear();
        $inputObs->sendKeys($observaciones);
    }

    public function avanzarPaso2Series(): void
    {
        $by = WebDriverBy::id('btnSiguienteSesion');
        $btn = $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('tab-series'))
        );
    }

    public function tabSeriesVisible(): bool
    {
        $tab = $this->driver->findElement(WebDriverBy::id('tab-series'));
        return strpos($tab->getAttribute('class') ?? '', 'hidden') === false
            && $tab->isDisplayed();
    }

    public function llenarPrimeraSerie(
        string $bloque,
        string $descripcion,
        string $repeticiones,
        string $distancia,
        string $descansoSeg,
        string $zonaIntensidad
    ): void {
        $fila = $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('#tab-series .fila-serie'))
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$fila]);

        $selectBloque = new WebDriverSelect($fila->findElement(WebDriverBy::cssSelector('.bloque-select')));
        $selectBloque->selectByValue($bloque);

        $inputDesc = $fila->findElement(WebDriverBy::cssSelector('.desc-input'));
        $inputDesc->clear();
        $inputDesc->sendKeys($descripcion);

        $inputRep = $fila->findElement(WebDriverBy::cssSelector('.rep-input'));
        $inputRep->clear();
        $inputRep->sendKeys($repeticiones);

        $inputDist = $fila->findElement(WebDriverBy::cssSelector('.dist-input'));
        $inputDist->clear();
        $inputDist->sendKeys($distancia);

        $inputDescanso = $fila->findElement(WebDriverBy::cssSelector('input[name="serie_descanso_seg[]"]'));
        $inputDescanso->clear();
        $inputDescanso->sendKeys($descansoSeg);

        $selectZona = new WebDriverSelect(
            $fila->findElement(WebDriverBy::cssSelector('select[name="serie_zona_intensidad[]"]'))
        );
        $selectZona->selectByValue($zonaIntensidad);
    }

    public function guardarSesion(): void
    {
        $by = WebDriverBy::id('btnGuardarSesion');
        $btn = $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();
    }

    /**
     * @return array{titulo: string, mensaje: string}
     */
    public function obtenerAlertaSwal(): array
    {
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );

        $titulo = trim($this->driver->findElement(WebDriverBy::cssSelector('.swal2-title'))->getText());
        $mensajes = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-html-container'));
        $mensaje = !empty($mensajes) ? trim($mensajes[0]->getText()) : '';

        return [
            'titulo'  => $titulo,
            'mensaje' => $mensaje,
        ];
    }

    public function cerrarAlertaSwal(): void
    {
        $btnsConfirm = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-confirm'));
        if (!empty($btnsConfirm) && $btnsConfirm[0]->isDisplayed()) {
            $btnsConfirm[0]->click();
        } else {
            $this->driver->executeScript("if (typeof Swal !== 'undefined') { Swal.close(); }");
        }

        $this->wait->until(
            WebDriverExpectedCondition::invisibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );
    }
}