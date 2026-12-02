<?php

namespace Tests\Selenium\Pages;

use Facebook\WebDriver\Remote\RemoteWebDriver;
use Facebook\WebDriver\Remote\RemoteWebElement;
use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Facebook\WebDriver\WebDriverWait;

class RepresentantesPage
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
        $this->driver->get($this->baseUrl . '/index.php?p=representante');
        $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::id('tablaRepresentantes'))
        );
        // Esperar a que termine el fetch inicial real (MySQL) antes de instalar el mock
        $this->esperarTablaRenderizada();
    }

    /**
     * Inyecta un interceptor determinista sobre window.fetch para simular las respuestas
     * del controlador de Representantes (listar, obtener, atletas vinculados, mini-perfil y archivar).
     */
    public function configurarEntornoMock(
        array $representantesActivos,
        array $representantesInactivos = [],
        array $atletasPorRepresentante = [],
        array $miniPerfilesAtletas = []
    ): void {
        $jsonActivos = json_encode($representantesActivos, JSON_UNESCAPED_UNICODE);
        $jsonInactivos = json_encode($representantesInactivos, JSON_UNESCAPED_UNICODE);
        $jsonAtletasRep = json_encode($atletasPorRepresentante, JSON_UNESCAPED_UNICODE);
        $jsonMiniPerfiles = json_encode($miniPerfilesAtletas, JSON_UNESCAPED_UNICODE);

        $script = <<<JS
            window.__mockRepActivos = {$jsonActivos};
            window.__mockRepInactivos = {$jsonInactivos};
            window.__mockAtletasPorRep = {$jsonAtletasRep};
            window.__mockMiniPerfiles = {$jsonMiniPerfiles};
            window.__fetchLog = [];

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

                if (urlStr.includes('accion=listarRepresentantes')) {
                    const esInactivo = urlStr.includes('estado=Inactivo');
                    const data = esInactivo ? window.__mockRepInactivos : window.__mockRepActivos;
                    return makeResponse(JSON.parse(JSON.stringify(data)));
                }

                if (urlStr.includes('accion=obtenerRepresentante')) {
                    const match = urlStr.match(/[?&]id=(\d+)/);
                    const idRep = match ? Number(match[1]) : 0;
                    const todos = [...window.__mockRepActivos, ...window.__mockRepInactivos];
                    const encontrado = todos.find(r => Number(r.id_representante) === idRep) || null;
                    return makeResponse(encontrado ? JSON.parse(JSON.stringify(encontrado)) : null);
                }

               /*  if (urlStr.includes('accion=listarAtletas')) {
                    const match = urlStr.match(/[?&]id_representante=(\d+)/);
                    const idRep = match ? String(match[1]) : '';
                    const lista = window.__mockAtletasPorRep[idRep] || [];
                    return makeResponse(JSON.parse(JSON_stringify(lista)));
                } */
              /*  if (accion === 'listarAtletas') {
                    const idRep = urlObj.searchParams.get('id_representante') || urlObj.searchParams.get('id');
                    const lista = (idRep && atletasPorRep[String(idRep)]) ? atletasPorRep[String(idRep)] : [];
                    return new Response(JSON.stringify(lista), {
                        status: 200,
                        headers: { 'Content-Type': 'application/json' }
                    });
                } */
               if (urlStr.includes('accion=listarAtletas')) {
                    const match = urlStr.match(/[?&]id_representante=(\d+)/);
                    const idRep = match ? String(match[1]) : '';
                    const lista = window.__mockAtletasPorRep[idRep] || [];
                    return makeResponse(JSON.parse(JSON.stringify(lista)));
                }

                if (urlStr.includes('accion=verPerfilAtleta')) {
                    const match = urlStr.match(/[?&]id=(\d+)/);
                    const idAtleta = match ? String(match[1]) : '';
                    const perfil = Object.prototype.hasOwnProperty.call(window.__mockMiniPerfiles, idAtleta)
                        ? window.__mockMiniPerfiles[idAtleta]
                        : null;
                    return makeResponse(perfil ? JSON.parse(JSON.stringify(perfil)) : null);
                }

                if (urlStr.includes('accion=eliminar')) {
                    return makeResponse({
                        status: 'success',
                        message: 'El representante ha sido inactivado exitosamente.'
                    });
                }

                if (urlStr.includes('accion=reactivar')) {
                    return makeResponse({
                        status: 'success',
                        message: 'El representante vuelve a estar activo en el directorio.'
                    });
                }

                return window.__fetchOriginal(url, options);
            };

            if (typeof window.cargarTablaRepresentantes === 'function') {
                window.cargarTablaRepresentantes();
            }
        JS;

       $this->driver->executeScript($script);
        $this->esperarTablaRenderizada();

        if (!empty($representantesActivos)) {
            $primeraCedula = $representantesActivos[0]['cedula'];
            $this->obtenerFilaPorCedula($primeraCedula);
        }
    }

    public function esperarTablaRenderizada(): void
    {
        $this->wait->until(function () {
            $wrapper = $this->driver->findElements(WebDriverBy::id('tablaRepresentantes_wrapper'));
            if (count($wrapper) === 0) {
                return false;
            }
            $tbody = $this->driver->findElement(WebDriverBy::id('listaRepresentantes'));
            return !str_contains($tbody->getText(), 'Cargando datos...');
        });
    }

    public function limpiarLogFetch(): void
    {
        $this->driver->executeScript('window.__fetchLog = [];');
    }

    public function obtenerLogFetch(): array
    {
        return (array) $this->driver->executeScript('return window.__fetchLog || [];');
    }

    public function filtrarTabla(string $termino): void
    {
        $input = $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(
                WebDriverBy::cssSelector('#tablaRepresentantes_filter input[type="search"]')
            )
        );
        $input->clear();
        $input->sendKeys($termino);
    }

    public function obtenerFilasVisibles(): array
    {
        return $this->driver->findElements(WebDriverBy::cssSelector('#listaRepresentantes tr.representante-row'));
    }

    public function obtenerFilaPorCedula(string $cedula): RemoteWebElement
    {
        $xpath = sprintf("//tbody[@id='listaRepresentantes']//tr[contains(., '%s')]", $cedula);
        return $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::xpath($xpath))
        );
    }

    public function obtenerTextoCelda(RemoteWebElement $fila, int $indiceColumna): string
    {
        $celda = $fila->findElement(WebDriverBy::cssSelector("td:nth-child({$indiceColumna})"));
        return trim((string) $this->driver->executeScript('return arguments[0].textContent;', [$celda]));
    }

    public function clickToggleEstado(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(WebDriverBy::id('toggleEstadoBtn'))
        );
        $btn->click();
        $this->esperarTablaRenderizada();
    }

    public function obtenerInfoToggle(): array
    {
        $texto = trim($this->driver->findElement(WebDriverBy::id('toggleTexto'))->getText());
        $badgeEl = $this->driver->findElement(WebDriverBy::id('estadoBadge'));
        return [
            'texto' => $texto,
            'badge' => trim($badgeEl->getText()),
            'badge_clases' => (string) $badgeEl->getAttribute('class'),
        ];
    }

    public function clickVerPerfilEnFila(RemoteWebElement $fila): void
    {
        $btn = $fila->findElement(WebDriverBy::cssSelector('button[title="Ver Perfil Completo"]'));
        $btn->click();
    }

    public function clickArchivarEnFila(RemoteWebElement $fila): void
    {
        $btn = $fila->findElement(WebDriverBy::cssSelector('button[title="Archivar"]'));
        $btn->click();
    }

    public function clickBadgeAtletaEnFila(RemoteWebElement $fila, string $nombreAtleta): void
    {
        $xpath = sprintf(".//td[5]//button[contains(., '%s')]", $nombreAtleta);
        $btn = $fila->findElement(WebDriverBy::xpath($xpath));
        $btn->click();
    }

    public function esperarModalVerVisible(): void
    {
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::id('modalVer'))
        );
    }

    public function cerrarModalVer(): void
    {
        $this->driver->executeScript('if (typeof cerrarModalVer === "function") { cerrarModalVer(); }');
        $this->wait->until(function () {
            $clases = (string) $this->driver->findElement(WebDriverBy::id('modalVer'))->getAttribute('class');
            return str_contains($clases, 'hidden');
        });
    }

    public function esModalVerVisible(): bool
    {
        $modal = $this->driver->findElement(WebDriverBy::id('modalVer'));
        $clases = (string) $modal->getAttribute('class');
        return !str_contains($clases, 'hidden') && $modal->isDisplayed();
    }

    /* public function obtenerHtmlDetalleModal(): string
    {
        return (string) $this->driver->findElement(WebDriverBy::id('detalleContenido'))->getAttribute('innerHTML');
    }
 */

    public function obtenerHtmlDetalleModal(): string
    {
        $detalle = $this->driver->findElement(WebDriverBy::id('detalleContenido'));
        return (string) $this->driver->executeScript('return arguments[0].innerHTML;', [$detalle]);
    }
    
    public function obtenerTextoDetalleModal(): string
    {
        return trim($this->driver->findElement(WebDriverBy::id('detalleContenido'))->getText());
    }

    public function esperarSwalVisible(): void
    {
        $this->wait->until(
            WebDriverExpectedCondition::visibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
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

    public function cancelarSwal(): void
    {
        $btn = $this->wait->until(
            WebDriverExpectedCondition::elementToBeClickable(WebDriverBy::cssSelector('.swal2-cancel'))
        );
        $btn->click();
    }

    public function esperarSwalCerrado(): void
    {
        $this->wait->until(function () {
            $popups = $this->driver->findElements(WebDriverBy::cssSelector('.swal2-popup'));
            foreach ($popups as $popup) {
                if ($popup->isDisplayed()) {
                    return false;
                }
            }
            return true;
        });
    }
}