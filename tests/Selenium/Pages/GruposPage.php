<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

/**
 * Page Object del módulo Grupos de Entrenamiento (vista/grupo.php + assets/js/grupo.js).
 */
class GruposPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    private function xpathBotonNuevoGrupo(): WebDriverBy
    {
        return WebDriverBy::xpath(
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZÁÉÍÓÚ', 'abcdefghijklmnopqrstuvwxyzáéíóú'), 'nuevo grupo')]"
        );
    }

    public function abrir(): void
    {
        $url = rtrim($this->baseUrl, '/') . '/index.php?p=grupo';
        $this->driver->get($url);
        $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonNuevoGrupo())
        );
    }

    public function abrirModalNuevoGrupo(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonNuevoGrupo())
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalGrupo'))
        );
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('nombre'))
        );
    }

    public function modalGrupoVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalGrupo'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false
            && $modal->isDisplayed();
    }

    public function llenarFormularioGrupo(string $nombre, string $descripcion): void
    {
        $inputNombre = $this->driver->findElement(WebDriverBy::id('nombre'));
        $inputNombre->clear();
        $inputNombre->sendKeys($nombre);

        $this->wait->until(function () {
            $opts = $this->driver->findElements(WebDriverBy::cssSelector('#id_entrenador option'));
            return count($opts) > 1;
        });

        $selectEntrenador = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_entrenador')));
        if (count($selectEntrenador->getOptions()) <= 1) {
            throw new \RuntimeException('No hay entrenadores registrados disponibles en #id_entrenador.');
        }
        $selectEntrenador->selectByIndex(1);

        $inputDesc = $this->driver->findElement(WebDriverBy::id('descripcion'));
        $inputDesc->clear();
        $inputDesc->sendKeys($descripcion);
    }

    public function guardarGrupo(): void
    {
        $by = WebDriverBy::id('btnGuardar');
        $btn = $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::invisibilityOfElementLocated(WebDriverBy::id('modalGrupo'))
        );
    }

    public function abrirModalAsignacionParaGrupo(string $nombreGrupo): void
    {
        $xpathBotonAsignar = WebDriverBy::xpath(
            "//tr[contains(., '{$nombreGrupo}')]//button[@title='Asignar Atletas']"
        );

        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($xpathBotonAsignar)
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalAsignacion'))
        );
    }

    public function seleccionarPrimerAtletaDisponible(): string
    {
        $this->wait->until(function () {
            $checks = $this->driver->findElements(WebDriverBy::cssSelector('#modalAsignacion input[name="atletas[]"]'));
            if (count($checks) > 0) {
                return true;
            }
            $textoModal = $this->driver->findElement(WebDriverBy::id('modalAsignacion'))->getText();
            return stripos($textoModal, 'No hay atletas') !== false
                || stripos($textoModal, 'disponibles') !== false;
        });

        $checkboxes = $this->driver->findElements(WebDriverBy::cssSelector('#modalAsignacion input[name="atletas[]"]'));
        if (empty($checkboxes)) {
            throw new \RuntimeException('No hay atletas disponibles para asignar en #modalAsignacion.');
        }

        $primerCheckbox = $checkboxes[0];
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$primerCheckbox]);
        if (!$primerCheckbox->isSelected()) {
            $primerCheckbox->click();
        }

        return (string) $primerCheckbox->getAttribute('value');
    }

    public function guardarAsignacion(): void
    {
        $by = WebDriverBy::id('btnAsignar');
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