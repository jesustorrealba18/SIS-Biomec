<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverExpectedCondition;

class LesionesPage
{
    private $driver;
    private $url;

    public function __construct(RemoteWebDriver $driver, string $baseUrl)
    {
        $this->driver = $driver;
        $this->url = $baseUrl . '?p=lesion';
    }

    public function abrir(): void
    {
        $this->driver->get($this->url);
        $this->driver->wait(10)->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::id('tablaCuerpo'))
        );
    }

    public function abrirModalRegistrar(): void
    {
        $this->driver->findElement(WebDriverBy::cssSelector('button[onclick="abrirModal()"]'))->click();
        $this->driver->wait(5)->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalFormulario'))
        );
        usleep(500000); 
    }

    public function desactivarValidacionHTML5(): void
    {
        $this->driver->executeScript("
            document.querySelectorAll('#formularioLesion [required]').forEach(el => el.removeAttribute('required'));
        ");
    }

    public function seleccionarAtleta(string $idAtleta): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_atleta')));
        $select->selectByValue($idAtleta);
    }

    public function seleccionarZona(string $zona): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('zona_anatomica')));
        $select->selectByValue($zona);
    }

    public function seleccionarTipo(string $tipo): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('tipo')));
        $select->selectByValue($tipo);
    }

    public function escribirFechaInicio(string $fecha): void
    {
        $this->driver->findElement(WebDriverBy::id('fecha_inicio'))->sendKeys($fecha);
    }

    public function escribirMolestia(string $valor): void
    {
        $input = $this->driver->findElement(WebDriverBy::id('nivel_molestia'));
        $input->clear();
        $input->sendKeys($valor);
    }

    public function seleccionarGravedad(string $gravedad): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('gravedad_clinica')));
        $select->selectByValue($gravedad);
    }

    public function escribirDiagnostico(string $texto): void
    {
        $this->driver->findElement(WebDriverBy::id('diagnostico'))->sendKeys($texto);
    }

    public function clickGuardar(): void
    {
        $this->driver->findElement(WebDriverBy::id('btnGuardar'))->click();
    }

    public function modalEstaVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalFormulario'));
        return strpos($modal->getAttribute('class'), 'hidden') === false;
    }

    public function bordeAtletaEsRojo(): bool
    {
        $select = $this->driver->findElement(WebDriverBy::id('id_atleta'));
        $style = $select->getAttribute('style') ?? '';
        $title = $select->getAttribute('title') ?? '';
        
        // Verifica que el JS haya inyectado el color rojo o el mensaje de error
        $tieneColor = strpos($style, 'border-color: rgb(248, 113, 113)') !== false 
                   || strpos($style, 'border-color: #f87171') !== false;
        $tieneMensaje = !empty($title);

        return $tieneColor || $tieneMensaje;
    }

    public function abrirModalEditar(): void
    {
        $botones = $this->driver->findElements(WebDriverBy::cssSelector('#tablaCuerpo button[onclick^="abrirModal("]'));
        if (empty($botones)) {
            throw new \Exception('No hay botones de edición en la tabla.');
        }
        $this->driver->executeScript("arguments[0].click();", [$botones[0]]);
        
        $this->driver->wait(5)->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalFormulario'))
        );
        usleep(500000);
    }

    public function campoEstadoEsVisible(): bool
    {
        $campo = $this->driver->findElement(WebDriverBy::id('campoEstadoEdicion'));
        return $campo->isDisplayed();
    }

   /*  public function filtrarPorEstado(string $estado): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('filtroEstadoClinico')));
        $select->selectByValue($estado);
        
        // Esperar a que el spinner de carga desaparezca (indica que el AJAX terminó)
        $this->driver->wait(5)->until(function() {
            $html = $this->driver->findElement(WebDriverBy::id('tablaCuerpo'))->getAttribute('innerHTML');
            return strpos($html, 'Cargando registros') === false;
        });
    } */
   public function filtrarPorEstado(string $estado): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('filtroEstadoClinico')));
        $select->selectByValue($estado);

        // Esperar a que el spinner de carga desaparezca (indica que el AJAX terminó)
        $this->driver->wait(5)->until(function () {
            $html = (string) ($this->driver->findElement(WebDriverBy::id('tablaCuerpo'))->getDomProperty('innerHTML') ?? '');
            return strpos($html, 'Cargando registros') === false;
        });
    }

    public function leerTituloAlerta(): string
    {
   
        try {
            $this->driver->wait(3)->until(
                WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::cssSelector('.swal2-title'))
            );
        } catch (\Exception $e) {
            return ''; // Si no aparece, devolvemos vacío
        }
        $elementos = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-title'));
        return empty($elementos) ? '' : $elementos[0]->getText();
    }

    public function leerTextoAlerta(): string
    {
        try {
            $this->driver->wait(3)->until(
                WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::cssSelector('.swal2-html-container'))
            );
        } catch (\Exception $e) {
            return '';
        }
        $elementos = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-html-container'));
        return empty($elementos) ? '' : $elementos[0]->getText();
    }

    public function cerrarAlerta(): void
    {
        $this->driver->executeScript("if (typeof Swal !== 'undefined') { Swal.close(); }");
        usleep(500000);
    }

      /*   public function obtenerElementoSelectEstado() {
        return $this->driver->findElement(WebDriverBy::id('filtroEstadoClinico'));
    } */

    public function obtenerElementoSelectEstado(): \Facebook\WebDriver\Remote\RemoteWebElement
    {
        return $this->driver->findElement(WebDriverBy::id('filtroEstadoClinico'));
    }

     public function forzarGravedad(string $gravedad): void
    {
        $this->driver->executeScript("
            const select = document.getElementById('gravedad_clinica');
            select.value = '{$gravedad}';
            select.dispatchEvent(new Event('change', {bubbles: true}));
        ");
    }
}