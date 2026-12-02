<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

/**
 * Page Object del módulo Gestión de Entrenadores (vista/entrenador.php + assets/js/entrenador.js).
 */
class EntrenadoresPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    private function xpathBotonRegistrarEntrenador(): WebDriverBy
    {
        return WebDriverBy::xpath(
            "//button[contains(translate(., 'ABCDEFGHIJKLMNOPQRSTUVWXYZÁÉÍÓÚ', 'abcdefghijklmnopqrstuvwxyzáéíóú'), 'registrar entrenador')]"
        );
    }

    public function abrir(): void
    {
        $url = rtrim($this->baseUrl, '/') . '/index.php?p=entrenador';
        $this->driver->get($url);
        $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonRegistrarEntrenador())
        );
    }

   public function abrirModalRegistro(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable($this->xpathBotonRegistrarEntrenador())
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalEntrenador'))
        );
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('nombres'))
        );
    }

    /**
     * Devuelve los IDs de los campos que no estén presentes o visibles tras hacer scroll.
     *
     * @return string[]
     */
    public function obtenerCamposNoVisibles(): array
    {
        $ids = [
            'cedula_prefijo',
            'cedula_numero',
            'nombres',
            'apellidos',
            'fecha_nacimiento',
            'genero',
            'telefono',
            'correo',
            'direccion',
        ];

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

    public function modalEntrenadorVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalEntrenador'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false
            && $modal->isDisplayed();
    }

    public function camposPrincipalesVisibles(): bool
    {
        $ids = [
            'cedula_prefijo',
            'cedula_numero',
            'nombres',
            'apellidos',
            'fecha_nacimiento',
            'genero',
            'telefono',
            'correo',
            'direccion',
        ];

        foreach ($ids as $id) {
            $els = $this->driver->findElements(WebDriverBy::id($id));
            if (empty($els) || !$els[0]->isDisplayed()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Completa el formulario de registro de entrenador.
     *
     * @param array{
     *   prefijo?: string,
     *   cedula: string,
     *   nombres: string,
     *   apellidos: string,
     *   fecha_nacimiento: string,
     *   genero: string,
     *   telefono: string,
     *   correo: string,
     *   direccion: string
     * } $datos
     */
    public function llenarFormularioEntrenador(array $datos): void
    {
        $selectPrefijo = new WebDriverSelect(
            $this->wait->until(WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('cedula_prefijo')))
        );
        $selectPrefijo->selectByValue($datos['prefijo'] ?? 'V');

        $inputCedula = $this->driver->findElement(WebDriverBy::id('cedula_numero'));
        $inputCedula->clear();
        $inputCedula->sendKeys($datos['cedula']);

        $inputNombres = $this->driver->findElement(WebDriverBy::id('nombres'));
        $inputNombres->clear();
        $inputNombres->sendKeys($datos['nombres']);

        $inputApellidos = $this->driver->findElement(WebDriverBy::id('apellidos'));
        $inputApellidos->clear();
        $inputApellidos->sendKeys($datos['apellidos']);

        $this->driver->executeScript("
            const elFecha = document.getElementById('fecha_nacimiento');
            if (elFecha) {
                elFecha.value = arguments[0];
                elFecha.dispatchEvent(new Event('input', { bubbles: true }));
                elFecha.dispatchEvent(new Event('change', { bubbles: true }));
            }
        ", [$datos['fecha_nacimiento']]);

        $selectGenero = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('genero')));
        $selectGenero->selectByValue($datos['genero']);

        $inputTelefono = $this->driver->findElement(WebDriverBy::id('telefono'));
        $inputTelefono->clear();
        $inputTelefono->sendKeys($datos['telefono']);

        $inputCorreo = $this->driver->findElement(WebDriverBy::id('correo'));
        $inputCorreo->clear();
        $inputCorreo->sendKeys($datos['correo']);

        $inputDireccion = $this->driver->findElement(WebDriverBy::id('direccion'));
        $inputDireccion->clear();
        $inputDireccion->sendKeys($datos['direccion']);
    }

    public function guardarEntrenador(): void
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