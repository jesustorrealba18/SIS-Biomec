<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverSelect;
use Facebook\WebDriver\WebDriverWait;

class AsistenciaPage
{
    private RemoteWebDriver $driver;
    private string $baseUrl;
    private WebDriverWait $wait;

    public function __construct(RemoteWebDriver $driver, string $baseUrl, WebDriverWait $wait)
    {
        $this->driver = $driver;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->wait = $wait;
    }

    public function abrir(): void
    {
        $this->driver->get($this->baseUrl . '/index.php?p=asistencia');
        $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::id('selectSesion'))
        );
    }

    /**
     * Inyecta un interceptor determinista sobre window.fetch y un mock de Html5Qrcode
     * para probar en Caja Negra Frontend sin depender del estado de la BD ni cámara física.
     */
    public function configurarEntornoMock(array $sesiones, array $atletasPorSesion): void
    {
        $jsonSesiones = json_encode($sesiones, JSON_UNESCAPED_UNICODE);
        $jsonAtletas = json_encode($atletasPorSesion, JSON_UNESCAPED_UNICODE);

        $script = <<<JS
            window.__mockListo = false;
            window.__mockSesiones = {$jsonSesiones};
            window.__mockAtletas = {$jsonAtletas};
            window.__fetchLog = [];

            // Mock de Html5Qrcode para entornos Headless sin webcam física
            window.Html5Qrcode = function(elementId) {
                this.elementId = elementId;
                this.running = false;
                this.start = async function() {
                    this.running = true;
                    const el = document.getElementById(this.elementId);
                    if (el) el.innerHTML = '<video autoplay muted playsinline></video>';
                    return true;
                };
                this.stop = async function() {
                    this.running = false;
                    return true;
                };
                this.clear = function() {
                    const el = document.getElementById(this.elementId);
                    if (el) el.innerHTML = '';
                };
            };

            if (!window.__fetchOriginal) {
                window.__fetchOriginal = window.fetch.bind(window);
            }

            window.fetch = async function(url, options = {}) {
                const urlStr = String(url);
                window.__fetchLog.push({
                    url: urlStr,
                    method: (options.method || 'GET').toUpperCase()
                });

                const makeResponse = (payload) => ({
                    ok: true,
                    status: 200,
                    json: async () => payload
                });

                if (urlStr.includes('accion=listar_sesiones_activas')) {
                    return makeResponse({
                        status: 'success',
                        data: window.__mockSesiones
                    });
                }

                if (urlStr.includes('accion=cargar_atletas')) {
                    const match = urlStr.match(/id_sesion=(\d+)/);
                    const idSesion = match ? match[1] : '';
                    const lista = window.__mockAtletas[idSesion] || [];
                    return makeResponse({
                        status: 'success',
                        data: JSON.parse(JSON.stringify(lista))
                    });
                }

                if (urlStr.includes('accion=registrar_manual')) {
                    const body = options.body;
                    if (body instanceof FormData) {
                        const idSesion = String(body.get('id_sesion'));
                        const idAtleta = Number(body.get('id_atleta'));
                        const nuevoEstado = String(body.get('estado_asistencia'));
                        const justif = String(body.get('justificacion') || 'No aplica');

                        if (window.__mockAtletas[idSesion]) {
                            window.__mockAtletas[idSesion] = window.__mockAtletas[idSesion].map(a => {
                                if (Number(a.id_atleta) === idAtleta) {
                                    return {
                                        ...a,
                                        estado: nuevoEstado,
                                        tipo: 'Manual',
                                        justificacion: nuevoEstado === 'Justificado' ? justif : 'No aplica'
                                    };
                                }
                                return a;
                            });
                        }
                    }
                    return makeResponse({
                        status: 'success',
                        message: 'Estado actualizado correctamente.'
                    });
                }

                return window.__fetchOriginal(url, options);
            };

            /* (async () => {
                if (typeof Asistencia !== 'undefined' && typeof Asistencia.cargarSesionesDropdown === 'function') {
                    await Asistencia.cargarSesionesDropdown();
                }
                window.__mockListo = true;
            })(); */
            (async () => {
                const selectViejo = document.getElementById('selectSesion');
                if (selectViejo) {
                    const selectNuevo = selectViejo.cloneNode(false);
                    selectViejo.parentNode.replaceChild(selectNuevo, selectViejo);
                }
                if (typeof Asistencia !== 'undefined' && typeof Asistencia.init === 'function') {
                    Asistencia.init();
                }
                window.__mockListo = true;
            })();
        JS;

      /*   $this->driver->executeScript($script);

        $this->wait->until(
            fn() => (bool) $this->driver->executeScript('return window.__mockListo === true;')
        ); */
        $this->driver->executeScript($script);

        $this->wait->until(
            fn() => (bool) $this->driver->executeScript('return window.__mockListo === true;')
        );

        if (!empty($sesiones)) {
            $primerId = (string) $sesiones[0]['id_sesion'];
            $this->wait->until(
                WebDriverExpectedCondition::presenceOfElementLocated(
                    WebDriverBy::cssSelector("#selectSesion option[value='{$primerId}']")
                )
            );
        }
    }

    public function limpiarLogFetch(): void
    {
        $this->driver->executeScript('window.__fetchLog = [];');
    }

    public function obtenerLogFetch(): array
    {
        return (array) $this->driver->executeScript('return window.__fetchLog || [];');
    }

    public function seleccionarSesion(string $idSesion): void
    {
        $selectElement = $this->driver->findElement(WebDriverBy::id('selectSesion'));
        $select = new WebDriverSelect($selectElement);
        $select->selectByValue($idSesion);
    }

    public function esperarTablaRenderizada(): void
    {
        $this->wait->until(function () {
            $tbody = $this->driver->findElement(WebDriverBy::id('tablaAtletas'));
            return !str_contains($tbody->getText(), 'Cargando convocados...');
        });
    }

    public function obtenerTextoTabla(): string
    {
        return $this->driver->findElement(WebDriverBy::id('tablaAtletas'))->getText();
    }

    public function obtenerFilaPorCedula(string $cedula)
    {
        $xpath = sprintf("//tbody[@id='tablaAtletas']//tr[contains(., '%s')]", $cedula);
        return $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::xpath($xpath))
        );
    }

    public function clickActivarCamara(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(WebDriverBy::id('btnActivarCamara'))
        );
        $btn->click();
    }

    /* public function esCamaraActiva(): bool
    {
        return (bool) $this->driver->executeScript('return Boolean(window.Asistencia && Asistencia.camaraActiva);');
    } */

        public function esCamaraActiva(): bool
{
    return (bool) $this->driver->executeScript(
        "return typeof Asistencia !== 'undefined' && Asistencia.camaraActiva === true;"
    );
}

    public function obtenerStats(): array
    {
        return [
            'total' => trim($this->driver->findElement(WebDriverBy::id('statTotal'))->getText()),
            'presentes' => trim($this->driver->findElement(WebDriverBy::id('statPresentes'))->getText()),
            'ausentes' => trim($this->driver->findElement(WebDriverBy::id('statAusentes'))->getText()),
        ];
    }

    public function esperarSwalVisible(): void
    {
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );
    }

    public function esperarTituloSwalContiene(string $texto): void
    {
        $this->wait->until(
            WebDriverExpectedCondition::elementTextContains(WebDriverBy::cssSelector('.swal2-title'), $texto)
        );
    }

    public function obtenerTituloSwal(): string
    {
        $this->esperarSwalVisible();
        return trim($this->driver->findElement(WebDriverBy::cssSelector('.swal2-title'))->getText());
    }

    public function obtenerTextoSwal(): string
    {
        $this->esperarSwalVisible();
        return trim($this->driver->findElement(WebDriverBy::cssSelector('.swal2-html-container'))->getText());
    }

    public function confirmarSwal(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(WebDriverBy::cssSelector('.swal2-confirm'))
        );
        $btn->click();
    }

    public function cancelarSwal(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(WebDriverBy::cssSelector('.swal2-cancel'))
        );
        $btn->click();
    }

    public function haySwalVisible(): bool
    {
        $popups = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-popup'));
        foreach ($popups as $popup) {
            if ($popup->isDisplayed()) {
                return true;
            }
        }
        return false;
    }
}