<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;



/**
 * Page Object del módulo Gestión de Marcas Técnicas (vista/marcas.php + assets/js/marcas.js).
 */
class MarcasPage
{
    private WebDriverWait $wait;

    public function __construct(
        private RemoteWebDriver $driver,
        private string $baseUrl,
        ?WebDriverWait $wait = null
    ) {
        $this->wait = $wait ?? new WebDriverWait($this->driver, 10);
    }

    public function abrir(): void
    {
        $this->driver->get($this->baseUrl . '/index.php?p=marcas');
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(
                WebDriverBy::cssSelector('button[onclick="iniciarRegistroMarca()"]')
            )
        );
    }

    public function abrirModalRegistro(): void
    {
        $this->driver->findElement(WebDriverBy::cssSelector('button[onclick="iniciarRegistroMarca()"]'))->click();
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalMarca'))
        );
    }

    /**
     * Selecciona la primera sesión disponible con atletas confirmados y elige el primer atleta del buscador predictivo.
     */

        public function seleccionarPrimeraSesionYAtleta(): void
    {
        $wait = $this->driver->wait(10, 200);

        $wait->until(function () {
            $opts = $this->driver->findElements(WebDriverBy::cssSelector('#id_sesion option'));
            return count($opts) > 1;
        });

        $selectSesion = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('id_sesion')));
        $totalOpciones = count($selectSesion->getOptions());

        for ($i = 1; $i < $totalOpciones; $i++) {
            $selectSesion->selectByIndex($i);

            $wait->until(function () {
                $input = $this->driver->findElement(WebDriverBy::id('inputBuscarAtleta'));
                $ph = $input->getAttribute('placeholder') ?? '';
                return strpos($ph, 'Cargando') === false;
            });

            $inputBuscar = $this->driver->findElement(WebDriverBy::id('inputBuscarAtleta'));
            if (!$inputBuscar->isEnabled()) continue;

            $inputBuscar->click();
            $wait->until(WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('#ulAtletas li')));

            $items = $this->driver->findElements(WebDriverBy::cssSelector('#ulAtletas li'));
            if (empty($items)) continue;

            $textoPrimerItem = trim($items[0]->getText());
            if (stripos($textoPrimerItem, 'No se encontraron') !== false || stripos($textoPrimerItem, 'No hay') !== false) {
                continue;
            }

            $items[0]->click();

            $idAtleta = $this->driver->findElement(WebDriverBy::id('id_atleta'))->getAttribute('value') ?? '';
            if ($idAtleta !== '') {
                // 🔧 FIX PROFESIONAL: Forzar cierre del dropdown para que no cubra los inputs
                $this->driver->executeScript("document.getElementById('dropdownAtletas').classList.add('hidden');");
                return;
            }
        }
        throw new \RuntimeException('No se encontró atleta válido.');
    }

      public function ingresarTiempoFinal(string $tiempoFormateado): void
    {
        $by = WebDriverBy::id('tiempo_final_humano');
        
        // 1. Esperar a que esté presente y visible
        $el = $this->wait->until(WebDriverExpectedCondition::visibilityOfElementLocated($by));
        
        // 2. Hacer scroll para que el navegador lo centre
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$el]);
        
        // 3. Esperar a que sea clickeable (usando el localizador $by, NO el elemento $el)
        $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
        
        // 4. Interactuar
        $el->clear();
        $el->sendKeys($tiempoFormateado);
    }

    public function ingresarSplits(array $splits): void
    {
        foreach ($splits as $distancia => $valor) {
            $by = WebDriverBy::name("splits[{$distancia}]");
            
            $el = $this->wait->until(WebDriverExpectedCondition::visibilityOfElementLocated($by));
            $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$el]);
            $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
            
            $el->clear();
            $el->sendKeys((string) $valor);
        }
    }

    public function abrirCronometroEnVivo(): void
    {
        $by = WebDriverBy::id('btnIrCrono');
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$this->driver->findElement($by)]);
        $this->wait->until(WebDriverExpectedCondition::elementToBeClickable($by));
        $this->driver->findElement($by)->click();
    }

      public function establecerModoCronometro(string $modo): void
    {
      $this->driver->executeScript(
            "localStorage.setItem('sgrd_crono_mode', arguments[0]);",
            [$modo]
        );
    }

    private function diagnosticarElementoOculto(string $elementId): string
    {
        return (string) $this->driver->executeScript("
            const el = document.getElementById(arguments[0]);
            if (!el) return 'No existe en el DOM.';
            const ocultos = [];
            let curr = el;
            while (curr && curr !== document.body) {
                const st = window.getComputedStyle(curr);
                if (st.display === 'none' || st.visibility === 'hidden' || curr.classList.contains('hidden')) {
                    ocultos.push((curr.tagName.toLowerCase()) + (curr.id ? '#' + curr.id : '') + '.' + Array.from(curr.classList).join('.'));
                }
                curr = curr.parentElement;
            }
            return ocultos.length ? 'Nodos ocultos en la cadena: ' + ocultos.join(' -> ') : 'Visible en CSS pero sin dimensiones.';
        ", [$elementId]);
    }




    public function seleccionarEstilo(string $estilo): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('estilo')));
        $select->selectByValue($estilo);
    }

    public function seleccionarDistancia(string $distancia): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('distancia_m')));
        $select->selectByValue($distancia);
    }

    public function seleccionarTipoPiscina(string $piscina): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('tipo_piscina')));
        $select->selectByValue($piscina);
    }

  

    public function enviarFormulario(): void
    {
        $this->driver->findElement(WebDriverBy::id('btnGuardar'))->click();
    }

    public function modalRegistroVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalMarca'));
        return strpos($modal->getAttribute('class') ?? '', 'hidden') === false;
    }

    public function contenedorSplitsVisible(): bool
    {
        $cont = $this->driver->findElement(WebDriverBy::id('contenedorSplits'));
        return strpos($cont->getAttribute('class') ?? '', 'hidden') === false;
    }

    public function obtenerInputsSplits(): array
    {
        return $this->driver->findElements(WebDriverBy::cssSelector('#rejillaSplits .split-input'));
    }

    public function obtenerInputsVirajes(): array
    {
        return $this->driver->findElements(WebDriverBy::cssSelector('#rejillaSplits input[name^="virajes["]'));
    }

    public function textoContadorSplits(): string
    {
        return trim($this->driver->findElement(WebDriverBy::id('contadorSplits'))->getText());
    }

    public function textoAlertaCoherencia(): string
    {
        return trim($this->driver->findElement(WebDriverBy::id('alertaCoherencia'))->getText());
    }

    public function inputTiempoFinalTieneBordeRojo(): bool
    {
        $clases = $this->driver->findElement(WebDriverBy::id('tiempo_final_humano'))->getAttribute('class') ?? '';
        return strpos($clases, 'border-red-500') !== false;
    }

    public function contenedorSplitsTieneBordeRojo(): bool
    {
        $clases = $this->driver->findElement(WebDriverBy::id('contenedorSplits'))->getAttribute('class') ?? '';
        return strpos($clases, 'border-red-500') !== false;
    }

    public function textoSweetAlert(): string
    {
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );
        return $this->driver->findElement(WebDriverBy::cssSelector('.swal2-popup'))->getText();
    }


    public function cerrarSweetAlert(): void
    {
        $byConfirm = WebDriverBy::cssSelector('.swal2-confirm');
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated($byConfirm)
        );
        $this->driver->findElement($byConfirm)->click();
        $this->wait->until(
            WebDriverExpectedCondition::invisibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );
    }

    public function esperarTablaCargada(): void
    {
        $this->wait->until(function () {
            $txt = $this->driver->findElement(WebDriverBy::id('tbodyMarcas'))->getText();
            return strpos($txt, 'Cargando marcas...') === false;
        });
    }

    public function abrirDetallePrimeraMarca(): void
    {
        $this->esperarTablaCargada();
        $btnVer = $this->driver->findElement(WebDriverBy::cssSelector('#tbodyMarcas button[data-accion="ver"]'));
        $btnVer->click();

        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalVer'))
        );
        $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::id('canvasEvolucion'))
        );
    }

    public function filtrarPorPiscina(string $piscina): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('filtroPiscina')));
        $select->selectByValue($piscina);
        $this->esperarTablaCargada();
    }

    public function cambiarModoNormalizacion(string $modo): void
    {
        $select = new WebDriverSelect($this->driver->findElement(WebDriverBy::id('filtroNormalizacion')));
        $select->selectByValue($modo);
    }
}