<?php

namespace Tests\Selenium\Asistencia;

use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\AsistenciaPage;

class AsistenciaCajaNegraTest extends BaseSeleniumTestCase
{
    private AsistenciaPage $page;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->page = new AsistenciaPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
        $this->driver->executeScript('sessionStorage.clear();');
    }

    /** @test */
    #[TestDox('CP-CN-03.01: Atleta QR + Presente bloquea los 3 botones manuales con candado y disabled')]
    public function test_cp_cn_03_01_atleta_qr_presente_bloquea_tres_botones_manuales(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '101' => [
                    [
                        'id_atleta' => 1,
                        'nombres' => 'Carlos',
                        'apellidos' => 'Mendoza',
                        'cedula' => 'V-30111222',
                        'categoria_nombre' => 'Juvenil A',
                        'estado' => 'Presente',
                        'tipo' => 'QR',
                        'justificacion' => 'Validación Biométrica QR'
                    ]
                ]
            ]
        );

        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        $fila = $this->page->obtenerFilaPorCedula('V-30111222');
        $botones = $fila->findElements(WebDriverBy::cssSelector('td:last-child button'));

        $this->assertCount(3, $botones, 'Deben renderizarse exactamente 3 botones en la columna de Acción Manual');

        foreach ($botones as $indice => $boton) {
            $this->assertFalse(
                $boton->isEnabled(),
                "El botón #{$indice} debe estar deshabilitado (disabled) cuando el atleta es QR + Presente"
            );
            $this->assertNotNull(
                $boton->getAttribute('disabled'),
                "El botón #{$indice} debe poseer el atributo HTML disabled"
            );
            $candados = $boton->findElements(WebDriverBy::cssSelector('i.fas.fa-lock'));
            $this->assertCount(
                1,
                $candados,
                "El botón #{$indice} debe mostrar el ícono de candado <i class=\"fas fa-lock\">"
            );
        }
    }

    /** @test */
    #[TestDox('CP-CN-03.02: Cancelar UI.pedirJustificacion() en Justificado no envía request al servidor')]
    public function test_cp_cn_03_02_cancelar_justificacion_no_envia_peticion_al_servidor(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '101' => [
                    [
                        'id_atleta' => 2,
                        'nombres' => 'Valeria',
                        'apellidos' => 'Rojas',
                        'cedula' => 'V-30222333',
                        'categoria_nombre' => 'Juvenil A',
                        'estado' => null,
                        'tipo' => null,
                        'justificacion' => null
                    ]
                ]
            ]
        );

        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        $fila = $this->page->obtenerFilaPorCedula('V-30222333');
        $btnJustificado = $fila->findElement(WebDriverBy::cssSelector('button[title="Marcar como Justificado"]'));

        $this->page->limpiarLogFetch();
        $btnJustificado->click();

        // Paso 1: Confirmación inicial (UI.confirmar)
        $this->page->esperarSwalVisible();
        $this->page->confirmarSwal();

        // Paso 2: Modal de motivo (UI.pedirJustificacion) -> Cancelar (!result.isConfirmed)
        $this->page->esperarTituloSwalContiene('Motivo del Estado');
        $this->page->cancelarSwal();

        $this->wait->until(
            WebDriverExpectedCondition::invisibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );

        $requests = $this->page->obtenerLogFetch();
        $requestsRegistroManual = array_filter(
            $requests,
            fn(array $req) => str_contains($req['url'], 'registrar_manual')
        );

        $this->assertEmpty(
            $requestsRegistroManual,
            'No debe enviarse ninguna petición registrar_manual al servidor si se cancela la justificación'
        );
    }

    /** @test */
    #[TestDox('CP-CN-03.03: Atleta Presente con tipo Manual mantiene habilitadas las opciones sin candado QR')]
    public function test_cp_cn_03_03_atleta_manual_presente_no_aplica_inmutabilidad_qr(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '101' => [
                    [
                        'id_atleta' => 3,
                        'nombres' => 'Luis',
                        'apellidos' => 'Paredes',
                        'cedula' => 'V-30333444',
                        'categoria_nombre' => 'Juvenil A',
                        'estado' => 'Presente',
                        'tipo' => 'Manual',
                        'justificacion' => 'No aplica'
                    ]
                ]
            ]
        );

        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        $fila = $this->page->obtenerFilaPorCedula('V-30333444');
        $candados = $fila->findElements(WebDriverBy::cssSelector('td:last-child i.fas.fa-lock'));
        $btnAusente = $fila->findElement(WebDriverBy::cssSelector('button[title="Marcar como Ausente"]'));
        $btnJustificado = $fila->findElement(WebDriverBy::cssSelector('button[title="Marcar como Justificado"]'));

        $this->assertCount(
            0,
            $candados,
            'Ningún botón debe tener ícono de candado QR cuando el registro es tipo Manual'
        );
        $this->assertTrue(
            $btnAusente->isEnabled(),
            'El botón Ausente debe estar habilitado para corregir un registro Manual'
        );
        $this->assertTrue(
            $btnJustificado->isEnabled(),
            'El botón Justificado debe estar habilitado para corregir un registro Manual'
        );
    }

    /** @test */
    #[TestDox('CP-CN-03.04: Badge (QR) se muestra solo en tipo QR y se omite en tipo Manual')]
    public function test_cp_cn_03_04_badge_qr_se_muestra_solo_en_tipo_qr(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '101' => [
                    [
                        'id_atleta' => 4,
                        'nombres' => 'Andres',
                        'apellidos' => 'Silva',
                        'cedula' => 'V-30444555',
                        'categoria_nombre' => 'Juvenil A',
                        'estado' => 'Presente',
                        'tipo' => 'QR',
                        'justificacion' => 'Validación Biométrica QR'
                    ],
                    [
                        'id_atleta' => 5,
                        'nombres' => 'Sofia',
                        'apellidos' => 'Gomez',
                        'cedula' => 'V-30555666',
                        'categoria_nombre' => 'Juvenil A',
                        'estado' => 'Presente',
                        'tipo' => 'Manual',
                        'justificacion' => 'No aplica'
                    ]
                ]
            ]
        );

        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

       /*  $filaQr = $this->page->obtenerFilaPorCedula('V-30444555');
        $spansQr = $filaQr->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
        $this->assertCount(1, $spansQr, 'El atleta con tipo QR debe mostrar el span azul (QR)');
        $this->assertStringContainsStringIgnoringCase('(QR)', $spansQr[0]->getText());

        $filaManual = $this->page->obtenerFilaPorCedula('V-30555666');
        $spansManual = $filaManual->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
        $this->assertCount(0, $spansManual, 'El atleta con tipo Manual NO debe mostrar el badge (QR)');
        $this->assertStringNotContainsString(
            '(QR)',
            $filaManual->findElement(WebDriverBy::cssSelector('td:nth-child(3)'))->getText()
        ); */
       /*  $filaQr = $this->page->obtenerFilaPorCedula('V-30444555');
        $spansQr = $filaQr->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
        $this->assertCount(1, $spansQr, 'El atleta con tipo QR debe mostrar el span azul (QR)');
        $this->assertStringContainsStringIgnoringCase('(QR)', (string) $spansQr[0]->getAttribute('textContent'));

        $filaManual = $this->page->obtenerFilaPorCedula('V-30555666');
        $spansManual = $filaManual->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
        $this->assertCount(0, $spansManual, 'El atleta con tipo Manual NO debe mostrar el badge (QR)');
        $this->assertStringNotContainsString(
            '(QR)',
            (string) $filaManual->findElement(WebDriverBy::cssSelector('td:nth-child(3)'))->getAttribute('textContent')
        ); */

       /*  $filaQr = $this->page->obtenerFilaPorCedula('V-30444555');
        $spansQr = $filaQr->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
        $this->assertCount(1, $spansQr, 'El atleta con tipo QR debe mostrar el span azul (QR)');
        $textoSpanQr = (string) $this->driver->executeScript('return arguments[0].textContent;', [$spansQr[0]]);
        $this->assertStringContainsStringIgnoringCase('(QR)', $textoSpanQr);

        $filaManual = $this->page->obtenerFilaPorCedula('V-30555666');
        $spansManual = $filaManual->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
        $this->assertCount(0, $spansManual, 'El atleta con tipo Manual NO debe mostrar el badge (QR)');
        $textoCeldaManual = (string) $this->driver->executeScript(
            'return arguments[0].textContent;',
            [$filaManual->findElement(WebDriverBy::cssSelector('td:nth-child(3)'))]
        );
        $this->assertStringNotContainsString('(QR)', $textoCeldaManual); */
        $filaQr = $this->page->obtenerFilaPorCedula('V-30444555');
$spansQr = $filaQr->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
$this->assertCount(1, $spansQr, 'El atleta con tipo QR debe mostrar el span azul (QR)');
$textoSpanQr = (string) $this->driver->executeScript('return arguments[0].textContent;', [$spansQr[0]]);
$this->assertStringContainsStringIgnoringCase('(QR)', $textoSpanQr);

$filaManual = $this->page->obtenerFilaPorCedula('V-30555666');
$spansManual = $filaManual->findElements(WebDriverBy::cssSelector('td:nth-child(3) span.text-blue-600'));
$this->assertCount(0, $spansManual, 'El atleta con tipo Manual NO debe mostrar el badge (QR)');
$textoCeldaManual = (string) $this->driver->executeScript(
    'return arguments[0].textContent;',
    [$filaManual->findElement(WebDriverBy::cssSelector('td:nth-child(3)'))]
);
$this->assertStringNotContainsString('(QR)', $textoCeldaManual);
    }

    /** @test */
    #[TestDox('CP-CN-03.05: Evaluar 100% de la lista (4/4) dispara Swal y redirige a Marcas con sesión')]
    public function test_cp_cn_03_05_evaluar_cien_por_ciento_lista_dispara_swal_y_redirige_a_marcas(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '101' => [
                    ['id_atleta' => 1, 'nombres' => 'Atleta', 'apellidos' => 'Uno', 'cedula' => 'V-111', 'categoria_nombre' => 'Juv', 'estado' => 'Presente', 'tipo' => 'QR'],
                    ['id_atleta' => 2, 'nombres' => 'Atleta', 'apellidos' => 'Dos', 'cedula' => 'V-222', 'categoria_nombre' => 'Juv', 'estado' => 'Presente', 'tipo' => 'Manual'],
                    ['id_atleta' => 3, 'nombres' => 'Atleta', 'apellidos' => 'Tres', 'cedula' => 'V-333', 'categoria_nombre' => 'Juv', 'estado' => 'Ausente', 'tipo' => 'Manual'],
                    ['id_atleta' => 4, 'nombres' => 'Atleta', 'apellidos' => 'Cuatro', 'cedula' => 'V-444', 'categoria_nombre' => 'Juv', 'estado' => null, 'tipo' => null],
                ]
            ]
        );

        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        // Evaluamos el 4to atleta para completar 4/4
        $filaCuatro = $this->page->obtenerFilaPorCedula('V-444');
        $filaCuatro->findElement(WebDriverBy::cssSelector('button[title="Marcar como Presente"]'))->click();

        $this->page->esperarSwalVisible();
        $this->page->confirmarSwal();

        // Debe aparecer el modal de "¡Lista Completada!"
        $this->page->esperarTituloSwalContiene('¡Lista Completada!');
        $this->page->confirmarSwal();

        $this->wait->until(
            WebDriverExpectedCondition::urlContains('?p=marcas&auto_open=true&id_sesion=101')
        );

        $this->assertStringContainsString(
            '?p=marcas&auto_open=true&id_sesion=101',
            $this->driver->getCurrentURL(),
            'Al confirmar debe redirigir al módulo de marcas con auto_open=true e id_sesion=101'
        );
    }

    /** @test */
    #[TestDox('CP-CN-03.06: Boundary evaluar 3 de 4 atletas (lista parcial) NO dispara el Swal de redirección')]
    public function test_cp_cn_03_06_lista_parcial_tres_de_cuatro_no_dispara_swal(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '101' => [
                    ['id_atleta' => 1, 'nombres' => 'Atleta', 'apellidos' => 'Uno', 'cedula' => 'V-111', 'categoria_nombre' => 'Juv', 'estado' => 'Presente', 'tipo' => 'QR'],
                    ['id_atleta' => 2, 'nombres' => 'Atleta', 'apellidos' => 'Dos', 'cedula' => 'V-222', 'categoria_nombre' => 'Juv', 'estado' => 'Ausente', 'tipo' => 'Manual'],
                    ['id_atleta' => 3, 'nombres' => 'Atleta', 'apellidos' => 'Tres', 'cedula' => 'V-333', 'categoria_nombre' => 'Juv', 'estado' => 'Justificado', 'tipo' => 'Manual'],
                    ['id_atleta' => 4, 'nombres' => 'Atleta', 'apellidos' => 'Cuatro', 'cedula' => 'V-444', 'categoria_nombre' => 'Juv', 'estado' => null, 'tipo' => null],
                ]
            ]
        );

        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        $stats = $this->page->obtenerStats();
        $this->assertSame('4', $stats['total']);
        $this->assertSame('1', $stats['presentes']);
        $this->assertSame('2', $stats['ausentes']);
        $this->assertFalse(
            $this->page->haySwalVisible(),
            'El Swal de Lista Completada NO debe aparecer cuando solo 3 de 4 atletas están evaluados'
        );
    }

    /** @test */
    #[TestDox('CP-CN-03.07: Sesión sin atletas activos (0 convocados) muestra mensaje vacío y bloquea el Swal')]
    public function test_cp_cn_03_07_sesion_sin_atletas_activos_muestra_mensaje_vacio_y_no_dispara_swal(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 105, 'grupo_nombre' => 'Grupo Vacío', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
            ],
            [
                '105' => []
            ]
        );

        $this->page->seleccionarSesion('105');
        $this->page->esperarTablaRenderizada();

        $this->assertStringContainsString(
            'No hay atletas activos registrados para esta sesión',
            $this->page->obtenerTextoTabla(),
            'Debe mostrarse el mensaje indicando que no hay atletas activos registrados'
        );
        $this->assertFalse(
            $this->page->haySwalVisible(),
            'El Swal NO debe mostrarse cuando atletas.length === 0'
        );
        $this->assertSame(['total' => '0', 'presentes' => '0', 'ausentes' => '0'], $this->page->obtenerStats());
    }

    /** @test */
    #[TestDox('CP-CN-03.08: Recargar la página (F5) tras visualizar el Swal no lo vuelve a disparar (sessionStorage)')]
    public function test_cp_cn_03_08_recargar_pagina_no_vuelve_a_mostrar_swal_lista_completada(): void
    {
        $sesiones = [
            ['id_sesion' => 101, 'grupo_nombre' => 'Juvenil A', 'fecha' => '2026-12-01', 'estado' => 'Parcial']
        ];
        $atletasCompletos = [
            '101' => [
                ['id_atleta' => 1, 'nombres' => 'Atleta', 'apellidos' => 'Uno', 'cedula' => 'V-111', 'categoria_nombre' => 'Juv', 'estado' => 'Presente', 'tipo' => 'QR'],
                ['id_atleta' => 2, 'nombres' => 'Atleta', 'apellidos' => 'Dos', 'cedula' => 'V-222', 'categoria_nombre' => 'Juv', 'estado' => 'Ausente', 'tipo' => 'Manual'],
            ]
        ];

        $this->page->configurarEntornoMock($sesiones, $atletasCompletos);
        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        // Primera vez: debe aparecer el Swal y guardarse la bandera en sessionStorage
        $this->assertSame('¡Lista Completada!', $this->page->obtenerTituloSwal());
        $this->page->cancelarSwal();
        $this->wait->until(
            WebDriverExpectedCondition::invisibilityOfElementLocated(WebDriverBy::cssSelector('.swal2-popup'))
        );

        $flagStorage = $this->driver->executeScript("return sessionStorage.getItem('sugerencia_marcas_101');");
        $this->assertSame('true', $flagStorage, "sessionStorage.getItem('sugerencia_marcas_101') debe ser 'true'");

        // Recarga de página (F5)
        $this->driver->navigate()->refresh();
        $this->wait->until(
            WebDriverExpectedCondition::presenceOfElementLocated(WebDriverBy::id('selectSesion'))
        );

        $this->page->configurarEntornoMock($sesiones, $atletasCompletos);
        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();

        $this->assertFalse(
            $this->page->haySwalVisible(),
            'Después de recargar (F5), el Swal de Lista Completada NO debe volver a aparecer'
        );
    }

    /** @test */
    #[TestDox('CP-CN-03.09: Intentar activar cámara sin sesión seleccionada muestra advertencia y no enciende cámara')]
    public function test_cp_cn_03_09_activar_camara_sin_sesion_muestra_advertencia_y_no_activa_escaner(): void
    {
        $this->page->clickActivarCamara();

        $this->assertSame('Falta Información', $this->page->obtenerTituloSwal());
        $this->assertStringContainsString(
            'Debe seleccionar una sesión de entrenamiento antes de activar el escáner.',
            $this->page->obtenerTextoSwal()
        );
        $this->assertFalse(
            $this->page->esCamaraActiva(),
            'La cámara NO debe activarse cuando no hay sesión seleccionada'
        );
    }

    /** @test */
    #[TestDox('CP-CN-03.10: Cambiar de sesión A a sesión B limpia tabla, apaga cámara activa y recalcula stats')]
    public function test_cp_cn_03_10_cambiar_de_sesion_limpia_tabla_apaga_camara_y_recalcula_stats(): void
    {
        $this->page->configurarEntornoMock(
            [
                ['id_sesion' => 101, 'grupo_nombre' => 'Sesión A - Juvenil', 'fecha' => '2026-12-01', 'estado' => 'Parcial'],
                ['id_sesion' => 102, 'grupo_nombre' => 'Sesión B - Infantil', 'fecha' => '2026-12-01', 'estado' => 'Parcial'],
            ],
            [
                '101' => [
                    ['id_atleta' => 10, 'nombres' => 'Mateo', 'apellidos' => 'Alvarez', 'cedula' => 'V-101010', 'categoria_nombre' => 'Juvenil', 'estado' => 'Presente', 'tipo' => 'QR'],
                    ['id_atleta' => 11, 'nombres' => 'Camila', 'apellidos' => 'Duarte', 'cedula' => 'V-111111', 'categoria_nombre' => 'Juvenil', 'estado' => null, 'tipo' => null],
                ],
                '102' => [
                    ['id_atleta' => 20, 'nombres' => 'Diego', 'apellidos' => 'Caruci', 'cedula' => 'V-202020', 'categoria_nombre' => 'Infantil', 'estado' => 'Ausente', 'tipo' => 'Manual'],
                    ['id_atleta' => 21, 'nombres' => 'Lucia', 'apellidos' => 'Rivas', 'cedula' => 'V-212121', 'categoria_nombre' => 'Infantil', 'estado' => 'Justificado', 'tipo' => 'Manual'],
                    ['id_atleta' => 22, 'nombres' => 'Elena', 'apellidos' => 'Tovar', 'cedula' => 'V-222222', 'categoria_nombre' => 'Infantil', 'estado' => null, 'tipo' => null],
                ]
            ]
        );

        // 1. Seleccionar Sesión A y encender la cámara
        $this->page->seleccionarSesion('101');
        $this->page->esperarTablaRenderizada();
        $this->assertStringContainsString('Mateo Alvarez', $this->page->obtenerTextoTabla());
        $this->assertSame(['total' => '2', 'presentes' => '1', 'ausentes' => '0'], $this->page->obtenerStats());

        $this->page->clickActivarCamara();
        $this->wait->until(fn() => $this->page->esCamaraActiva());
        $this->assertTrue($this->page->esCamaraActiva(), 'La cámara debe estar activa en Sesión A');

        // 2. Cambiar a Sesión B
        $this->page->seleccionarSesion('102');
        $this->page->esperarTablaRenderizada();
        $this->wait->until(fn() => !$this->page->esCamaraActiva());

        $textoTablaB = $this->page->obtenerTextoTabla();
        $this->assertStringNotContainsString('Mateo Alvarez', $textoTablaB, 'Los atletas de Sesión A deben limpiarse');
        $this->assertStringContainsString('Diego Caruci', $textoTablaB, 'Deben cargarse los atletas de Sesión B');
        $this->assertFalse($this->page->esCamaraActiva(), 'La cámara debe apagarse al cambiar de sesión');
        $this->assertStringContainsString(
            'Cámara apagada.',
            $this->driver->findElement(WebDriverBy::id('txtScanEstado'))->getText()
        );
        $this->assertSame(
            ['total' => '3', 'presentes' => '0', 'ausentes' => '2'],
            $this->page->obtenerStats(),
            'Los contadores de stats deben resetearse y recalcularse para la Sesión B'
        );
    }
}