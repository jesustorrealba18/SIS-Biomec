<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverWait;

/**
 * Page Object del módulo Gestión de Drills (vista/drills.php + assets/js/drills.js).
 */
class DrillsPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    private function xpathBotonRegistrarDrill(): WebDriverBy
    {
        return WebDriverBy::xpath(
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZÁÉÍÓÚ', 'abcdefghijklmnopqrstuvwxyzáéíóú'), 'registrar drills')]"
        );
    }

    public function abrir(): void
    {
        $url = rtrim($this->baseUrl, '/') . '/index.php?p=drills';
        $this->driver->get($url);
        $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonRegistrarDrill())
        );
    }

    public function abrirModalRegistro(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonRegistrarDrill())
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalDrills'))
        );
    }

    public function modalDrillsVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalDrills'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false;
    }

    public function llenarPaso1Basico(string $nombre, string $enfoqueTecnico, string $descripcion): void
    {
        $inputNombre = $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('nombre'))
        );
        $inputNombre->clear();
        $inputNombre->sendKeys($nombre);

        $inputEnfoque = $this->driver->findElement(WebDriverBy::id('enfoque_tecnico'));
        $inputEnfoque->clear();
        $inputEnfoque->sendKeys($enfoqueTecnico);

        $inputDesc = $this->driver->findElement(WebDriverBy::id('descripcion'));
        $inputDesc->clear();
        $inputDesc->sendKeys($descripcion);
    }

    public function avanzarSiguientePaso(): void
    {
        $by = WebDriverBy::id('btnSiguienteDrill');
        $btn = $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();
    }

    public function llenarPaso2Detalles(string $instrucciones, string $metrajeSugerido): void
    {
        $inputInstrucciones = $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('instrucciones'))
        );
        $inputInstrucciones->clear();
        $inputInstrucciones->sendKeys($instrucciones);

        $inputMetraje = $this->driver->findElement(WebDriverBy::id('metraje_sugerido'));
        $inputMetraje->clear();
        $inputMetraje->sendKeys($metrajeSugerido);
    }

    public function paso2Visible(): bool
    {
        return $this->driver->findElement(WebDriverBy::id('instrucciones'))->isDisplayed();
    }

    public function paso3Visible(): bool
    {
        $btnGuardar = $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('btnGuardar'))
        );
        return $btnGuardar->isDisplayed();
    }

    public function guardarDrill(): void
    {
        $by = WebDriverBy::id('btnGuardar');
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