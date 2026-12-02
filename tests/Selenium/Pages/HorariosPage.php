<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

/**
 * Page Object del módulo Bloques de Horario (vista/horario.php + assets/js/horario.js).
 */
class HorariosPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    private function xpathBotonNuevoHorario(): WebDriverBy
    {
        return WebDriverBy::xpath(
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZÁÉÍÓÚ', 'abcdefghijklmnopqrstuvwxyzáéíóú'), 'nuevo horario')]"
        );
    }

    public function abrir(): void
    {
        $url = rtrim($this->baseUrl, '/') . '/index.php?p=horario';
        $this->driver->get($url);
        $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonNuevoHorario())
        );
    }

    public function abrirModalNuevoHorario(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonNuevoHorario())
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalHorario'))
        );
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('dia_semana'))
        );
    }

    public function modalHorarioVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalHorario'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false
            && $modal->isDisplayed();
    }

    /**
     * Devuelve los IDs de los campos que no estén presentes o visibles tras hacer scroll.
     *
     * @return string[]
     */
    public function obtenerCamposNoVisibles(): array
    {
        $ids = ['dia_semana', 'hora_inicio', 'hora_fin'];
        $noVisibles = [];

        foreach ($ids as $id) {
            $els = $this->driver->findElements(WebDriverBy::id($id));
            if (empty($els)) {
                $noVisibles[] = $id;
                continue;
            }
            $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$els[0]]);
            if (!$els[0]->isDisplayed()) {
                $noVisibles[] = $id;
            }
        }

        return $noVisibles;
    }

    /**
     * Obtiene los valores válidos del desplegable #dia_semana.
     *
     * @return string[]
     */
    public function obtenerDiasDisponibles(): array
    {
        $selectDia = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('dia_semana')));
        $dias = [];

        foreach ($selectDia->getOptions() as $option) {
            $val = trim((string) $option->getAttribute('value'));
            if ($val !== '') {
                $dias[] = $val;
            }
        }

        return $dias;
    }

    public function llenarFormularioHorario(string $diaSemana, string $horaInicio, string $horaFin): void
    {
        $selectDia = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('dia_semana')));
        $selectDia->selectByValue($diaSemana);

        $this->driver->executeScript("
            const elInicio = document.getElementById('hora_inicio');
            const elFin = document.getElementById('hora_fin');
            if (elInicio) {
                elInicio.value = arguments[0];
                elInicio.dispatchEvent(new Event('input', { bubbles: true }));
                elInicio.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (elFin) {
                elFin.value = arguments[1];
                elFin.dispatchEvent(new Event('input', { bubbles: true }));
                elFin.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ", [$horaInicio, $horaFin]);
    }

    public function guardarHorario(): void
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