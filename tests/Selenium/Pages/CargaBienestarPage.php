<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverExpectedCondition;

class CargaBienestarPage
{
    private $driver;
    private $url;

    public function __construct(RemoteWebDriver $driver, string $baseUrl)
    {
        $this->driver = $driver;
        $this->url = $baseUrl . '?p=cargaBienestar';
    }

    public function abrir(): void
    {
        $this->driver->get($this->url);
        // 1. Esperar a que la tabla exista
        $this->driver->wait(10)->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::id('tablaRPE'))
        );
        // 2. Esperar a que termine la carga AJAX (que aparezca al menos un botón en la tabla o el mensaje de "no hay")
        $this->driver->wait(10)->until(function() {
            $tbody = $this->driver->findElement(WebDriverBy::id('tablaCuerpoRPE'));
            $texto = $tbody->getText();
            return strpos($texto, 'Cargando...') === false && (strpos($texto, 'No hay') !== false || count($tbody->findElements(WebDriverBy::cssSelector('button'))) > 0);
        });
        usleep(500000);
    }

    public function abrirModalRegistrar(): void
    {
        // Buscamos el botón que abre el modal y hacemos clic por JS
        $boton = $this->driver->findElement(WebDriverBy::cssSelector('button[onclick*="abrirModalRPE()"]'));
        $this->driver->executeScript("arguments[0].click();", [$boton]);
        
        $this->driver->wait(5)->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalRPE'))
        );
        usleep(500000); 
    }

    public function desactivarValidacionHTML5(): void
    {
        $this->driver->executeScript("
            document.querySelectorAll('#formRPE [required]').forEach(el => el.removeAttribute('required'));
        ");
    }

    public function escribirRPE(string $valor): void
    {
        $input = $this->driver->findElement(WebDriverBy::id('rpe_valor'));
        $input->clear();
        $input->sendKeys($valor);
        // Disparar evento input para que el JS aplique el rango (1-10)
        $this->driver->executeScript("arguments[0].dispatchEvent(new Event('input', {bubbles: true}));", [$input]);
    }

    public function leerValorRPE(): string
    {
        return $this->driver->findElement(WebDriverBy::id('rpe_valor'))->getAttribute('value');
    }

   /*  public function clickGuardar(): void
    {
        $this->driver->findElement(WebDriverBy::id('btnGuardarRPE'))->click();
    } */


    public function clickGuardar(): void
    {
        $by = WebDriverBy::id('btnGuardarRPE');
        $btn = $this->driver->wait(8)->until(WebDriverExpectedCondition::elementToBeClickable($by));
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$btn]);
        $btn->click();
    }

    public function modalEstaVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalRPE'));
        return strpos($modal->getAttribute('class'), 'hidden') === false;
    }

          public function togglePapelera(): void
    {
        $this->driver->executeScript("document.getElementById('toggleEstadoRPEBtn').click();");
        usleep(1500000); // Dar tiempo a que la tabla recargue
    }

    public function leerTextoBotonPapelera(): string
    {
        // Leemos el texto del botón (que tu JS cambia a "Inactivos" o "Activos")
        return $this->driver->executeScript("
            const el = document.getElementById('toggleTextoRPE');
            return el ? el.innerText : '';
        ");
    }


    public function leerTituloTabla(): string
    {
        // Leemos el texto usando JS para evitar el problema de "Stale Element" de Selenium
        return $this->driver->executeScript("
            const el = document.getElementById('tituloTablaRPE');
            return el ? el.innerText : '';
        ");
    }

    public function abrirModalDetalle(): void
    {
        // Busca el primer botón de "Ver Detalle" (el ojito)
        $botones = $this->driver->findElements(WebDriverBy::cssSelector('#tablaCuerpoRPE button[onclick*="verDetalleRPE"]'));
        if (empty($botones)) {
            throw new \Exception('No hay botones de detalle en la tabla.');
        }
        $this->driver->executeScript("arguments[0].click();", [$botones[0]]);
        
        $this->driver->wait(5)->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalVerRPE'))
        );
        usleep(500000);
    }

    public function detalleEsVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalVerRPE'));
        return strpos($modal->getAttribute('class'), 'hidden') === false;
    }

   /*  public function leerTituloAlerta(): string
    {
        try {
            $this->driver->wait(3)->until(
                WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::cssSelector('.swal2-title'))
            );
        } catch (\Exception $e) {
            return '';
        }
        $elementos = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-title'));
        return empty($elementos) ? '' : $elementos[0]->getText();
    } */
   public function leerTituloAlerta(): string
    {
        try {
            $el = $this->driver->wait(8)->until(
                WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-title'))
            );
            return trim($el->getText());
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function cerrarAlerta(): void
    {
        $this->driver->executeScript("if (typeof Swal !== 'undefined') { Swal.close(); }");
        usleep(300000);
    }
}