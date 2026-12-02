<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

/**
 * Page Object del módulo Asignación de Carriles (vista/asignacion.php + assets/js/asignacion.js).
 */
class AsignacionesPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    private function xpathBotonNuevaAsignacion(): WebDriverBy
    {
        return WebDriverBy::xpath(
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZÁÉÍÓÚ', 'abcdefghijklmnopqrstuvwxyzáéíóú'), 'nueva asignación')]"
        );
    }

    public function abrir(): void
    {
        $url = rtrim($this->baseUrl, '/') . '/index.php?p=asignacion';
        $this->driver->get($url);
        $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonNuevaAsignacion())
        );
    }

    public function abrirModalNuevaAsignacion(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonNuevaAsignacion())
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalAsignacion'))
        );
    }

    public function modalAsignacionVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalAsignacion'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false;
    }

    public function seleccionarPrimerGrupo(): string
    {
        $this->wait->until(function () {
            $opts = $this->driver->findElements(WebDriverBy::cssSelector('#id_grupo option'));
            return count($opts) > 1;
        });

        $selectGrupo = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_grupo')));
        if (count($selectGrupo->getOptions()) <= 1) {
            throw new \RuntimeException('No hay grupos disponibles en #id_grupo.');
        }

        $selectGrupo->selectByIndex(1);
        return (string) $this->driver->findElement(WebDriverBy::id('id_grupo'))->getAttribute('value');
    }

    public function establecerFechasVigencia(string $fechaInicio, string $fechaFin): void
    {
        $this->driver->executeScript("
            const elInicio = document.getElementById('fecha_vigente_inicio') || document.getElementById('fecha_vigencia_inicio');
            const elFin = document.getElementById('fecha_vigente_fin') || document.getElementById('fecha_vigencia_fin');
            if (elInicio) {
                elInicio.value = arguments[0];
                elInicio.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (elFin) {
                elFin.value = arguments[1];
                elFin.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ", [$fechaInicio, $fechaFin]);
    }

    public function esperarMapaPiscinaCargado(): void
    {
        $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::cssSelector('.carril-card'))
        );
    }

    public function obtenerCantidadCarriles(): int
    {
        return count($this->driver->findElements(WebDriverBy::cssSelector('.carril-card')));
    }

    /**
     * Recorre los bloques horarios disponibles hasta encontrar uno que tenga al menos un carril libre
     * en el rango de fechas indicado y selecciona ese carril.
     */
    public function seleccionarBloqueYCarrilLibre(string $fechaInicio, string $fechaFin): void
    {
        $this->wait->until(function () {
            $opts = $this->driver->findElements(WebDriverBy::cssSelector('#id_bloque_horario option'));
            return count($opts) > 1;
        });

        $selectBloque = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_bloque_horario')));
        $totalOpciones = count($selectBloque->getOptions());

        if ($totalOpciones <= 1) {
            throw new \RuntimeException('No hay bloques horarios disponibles en #id_bloque_horario.');
        }

        for ($i = 1; $i < $totalOpciones; $i++) {
            $selectBloque->selectByIndex($i);
            $this->establecerFechasVigencia($fechaInicio, $fechaFin);
            $this->esperarMapaPiscinaCargado();

            $carrilesLibres = $this->driver->findElements(WebDriverBy::cssSelector('.carril-card:not(.ocupado)'));
            if (count($carrilesLibres) > 0) {
                $carril = $carrilesLibres[0];
                $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$carril]);
                $carril->click();
                return;
            }
        }

        throw new \RuntimeException('Todos los carriles están ocupados en todos los bloques horarios disponibles.');
    }

    public function guardarAsignacion(): void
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