<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

class AntropometriaPage
{
    public const URL = '/index.php?p=antropometria';

    private RemoteWebDriver $d;
    private string $base;
    private WebDriverWait $wait;

    public function __construct(RemoteWebDriver $driver, string $baseUrl)
    {
        $this->d = $driver;
        $this->base = $baseUrl;
        $this->wait = new WebDriverWait($driver, 10);
    }

    public function abrir(): void
    {
        $this->d->get($this->base . self::URL);
        $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(
                WebDriverBy::id('tablaAntropometria')
            )
        );
    }

    public function abrirModalRegistrar(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(
                WebDriverBy::cssSelector('button[onclick="abrirModalMedicion()"]')
            )
        );
        $btn->click();
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(
                WebDriverBy::id('modalMedicion')
            )
        );
    }

    public function abrirModalEditar(int $idMedicion): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(
                WebDriverBy::cssSelector("button[data-action='editar'][data-id='{$idMedicion}']")
            )
        );
        $btn->click();
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(
                WebDriverBy::id('modalMedicion')
            )
        );
    }

    private function set(string $id, $valor): void
    {
        $el = $this->d->findElement(WebDriverBy::id($id));
        $el->clear();
        $el->sendKeys((string) $valor);
    }

    public function escribirPeso($v): void       { $this->set('peso', $v); }
    public function escribirTalla($v): void      { $this->set('talla', $v); }
    public function escribirPerimetro($v): void  { $this->set('perimetro_abdominal', $v); }
    public function escribirGrasa($v): void      { $this->set('grasa_corporal', $v); }

    public function seleccionarAtleta(int $id): void
    {
        (new WebDriverSelect($this->d->findElement(WebDriverBy::id('id_atleta'))))
            ->selectByValue((string) $id);
    }

    public function leerImcPreview(): string
    {
        return trim($this->d->findElement(WebDriverBy::id('imc_preview'))->getText());
    }

    public function claseImcPreview(): string
    {
        return (string) $this->d->findElement(WebDriverBy::id('imc_preview'))->getAttribute('class');
    }

    public function clickEstimar(): void
    {
        $this->d->findElement(
            WebDriverBy::cssSelector('button[onclick="estimarGrasaCorporal()"]')
        )->click();
    }

    public function leerGrasa(): string
    {
        return (string) $this->d->findElement(WebDriverBy::id('grasa_corporal'))->getAttribute('value');
    }

    // ── SweetAlert2 ──────────────────────────────────────────────────
    public function leerTituloAlerta(): string
    {
        try {
            $el = $this->wait->until(
                WebDriverExpectedCondition::visibilityOfElementLocated(
                    WebDriverBy::cssSelector('.swal2-title')
                )
            );
            return trim($el->getText());
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function leerTextoAlerta(): string
    {
        try {
            return trim($this->d->findElement(
                WebDriverBy::cssSelector('.swal2-html-container')
            )->getText());
        } catch (\Throwable $e) {
            return '';
        }
    }

    public function cerrarAlerta(): void
    {
        try {
            $this->d->findElement(
                WebDriverBy::cssSelector('.swal2-confirm, .swal2-cancel')
            )->click();
        } catch (\Throwable $e) {}
    }

    public function cancelarAlerta(): void
    {
        try {
            $this->d->findElement(WebDriverBy::cssSelector('.swal2-cancel'))->click();
        } catch (\Throwable $e) {}
    }

    // ── Papelera ─────────────────────────────────────────────────────
    public function togglePapelera(): void
    {
        $this->d->findElement(WebDriverBy::id('toggleEstadoAntropometriaBtn'))->click();
    }

    public function tituloTabla(): string
    {
        return trim($this->d->findElement(WebDriverBy::id('tituloTablaAntropometria'))->getText());
    }

    public function claseTituloTabla(): string
    {
        return (string) $this->d->findElement(
            WebDriverBy::id('tituloTablaAntropometria')
        )->getAttribute('class');
    }

    public function claseContainerTabla(): string
    {
        return (string) $this->d->findElement(
            WebDriverBy::id('tablaAntropometriaContainer')
        )->getAttribute('class');
    }

    // ── Modal Historial ──────────────────────────────────────────────
    public function abrirHistorial(int $idAtleta): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(
                WebDriverBy::cssSelector("button[data-action='historial'][data-id='{$idAtleta}']")
            )
        );
        $btn->click();
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(
                WebDriverBy::id('modalGraficas')
            )
        );
    }

    public function textoModalHistorial(): string
    {
        return $this->d->findElement(WebDriverBy::id('modalGraficas'))->getText();
    }

    public function canvasesHistorial(): array
    {
        return $this->d->findElements(
            WebDriverBy::cssSelector('#modalGraficas canvas')
        );
    }

    // ── Widget alertas biológicas ────────────────────────────────────
    public function itemsAlertasBiologicas(): array
    {
        // Filtrar los <li> que tienen datos (no el "cargando" ni "no hay")
        return array_values(array_filter(
            $this->d->findElements(WebDriverBy::cssSelector('#listaAlertasBiologicas li')),
            function ($el) {
                $txt = $el->getText();
                return strpos($txt, 'Cargando') === false
                    && strpos($txt, 'No hay alertas') === false
                    && $txt !== '';
            }
        ));
    }

    public function textoWidgetAlertas(): string
    {
        return trim($this->d->findElement(
            WebDriverBy::id('listaAlertasBiologicas')
        )->getText());
    }

    public function simularAlertasBiologicasVacias(): void
    {
        $this->d->executeScript(<<<JS
            const originalFetch = window.fetch.bind(window);
            window.fetch = async function(input, init) {
                const url = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                const body = init && init.body ? String(init.body) : '';
                if (url.includes('obtenerAlertasActivas') || body.includes('obtenerAlertasActivas')) {
                    return new Response(JSON.stringify([]), {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' }
                    });
                }
                return originalFetch(input, init);
            };
            if (typeof cargarAlertasBiologicas === 'function') {
                cargarAlertasBiologicas();
            }
        JS);

        $this->wait->until(function () {
            return strpos($this->textoWidgetAlertas(), 'No hay alertas activas') !== false;
        });
    }

    // ── Alertas vencidas ─────────────────────────────────────────────
    public function filasAlertasVencidas(): array
    {
        return $this->d->findElements(
            WebDriverBy::cssSelector('#listaAlertasAntropometria tr')
        );
    }
}