<?php

namespace Tests\Selenium\Representantes;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\RepresentantesPage::class)) {
    require_once __DIR__ . '/../Pages/RepresentantesPage.php';
}

use Facebook\WebDriver\WebDriverBy;
use Facebook\WebDriver\WebDriverExpectedCondition;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\RepresentantesPage;

#[TestDox('Representantes Caja Negra (Tests\Selenium\Representantes\RepresentanteCajaNegra)')]
class RepresentanteCajaNegraTest extends BaseSeleniumTestCase
{
    private RepresentantesPage $page;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->page = new RepresentantesPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

    private function construirRepresentante(array $override = []): array
    {
        return array_merge([
            'id_representante' => 1,
            'cedula' => 'V-14555666',
            'nombres' => 'María Elena',
            'apellidos' => 'Gómez Rojas',
            'telefono_principal' => '04141234567',
            'telefono_secundario' => '04247654321',
            'correo' => 'maria.gomez@correo.com',
            'fecha_nacimiento' => '1985-06-15',
            'parentesco' => 'Madre',
            'direccion' => 'Av. Bolívar Norte, Residencias Las Acacias, Valencia',
            'foto' => 'assets/img/logo_nadador.png',
            'estado' => 'Activo',
            'atletas_vinculados' => '101:Carlos Gómez|102:Sofía Gómez',
        ], $override);
    }

    #[Test]
    #[TestDox('CP-CN-18.01: Directorio puebla tabla con DataTables, paginación y búsqueda en tiempo real')]
    public function test_CP_CN_18_01_directorio_datatables_paginacion_y_busqueda(): void
    {
        $activos = [];
        for ($i = 1; $i <= 12; $i++) {
            $activos[] = $this->construirRepresentante([
                'id_representante' => $i,
                'cedula' => sprintf('V-150000%02d', $i),
                'nombres' => "Representante {$i}",
                'apellidos' => "Apellido {$i}",
                'telefono_principal' => sprintf('041400000%02d', $i),
                'parentesco' => $i % 2 === 0 ? 'Padre' : 'Madre',
                'atletas_vinculados' => $i === 1 ? '101:Lucas Navarro' : '',
            ]);
        }

        $this->page->configurarEntornoMock($activos);

        // 1. Verificar DataTables y paginación (10 por página -> 12 registros = 2 páginas)
        $filasPagina1 = $this->page->obtenerFilasVisibles();
        $this->assertCount(10, $filasPagina1, 'DataTables debe paginar mostrando 10 filas en la primera página');

        $primeraFila = $this->page->obtenerFilaPorCedula('V-15000001');
        $this->assertStringContainsString('Representante 1 Apellido 1', $this->page->obtenerTextoCelda($primeraFila, 1));
        $this->assertSame('V-15000001', $this->page->obtenerTextoCelda($primeraFila, 2));
        $this->assertSame('04140000001', $this->page->obtenerTextoCelda($primeraFila, 3));
        $this->assertSame('Madre', $this->page->obtenerTextoCelda($primeraFila, 4));
        $this->assertStringContainsString('Lucas Navarro', $this->page->obtenerTextoCelda($primeraFila, 5));

        /* $botonPagina2 = $this->driver->findElement(
            WebDriverBy::cssSelector('#tablaRepresentantes_paginate .paginate_button[data-dt-idx="2"]')
        );
        $this->assertTrue($botonPagina2->isDisplayed(), 'Debe existir el botón de página 2 en DataTables');
        $botonPagina2->click(); */
        $botonPagina2 = $this->driver->findElement(
            WebDriverBy::xpath("//div[@id='tablaRepresentantes_wrapper']//*[self::a or self::button][normalize-space()='2']")
        );
        $this->driver->executeScript("arguments[0].scrollIntoView({block: 'center'});", [$botonPagina2]);
        $botonPagina2->click();

        $this->wait->until(fn() => count($this->page->obtenerFilasVisibles()) === 2);
        $this->assertCount(2, $this->page->obtenerFilasVisibles(), 'La página 2 debe mostrar los 2 registros restantes');

        // 2. Búsqueda en tiempo real
        $this->page->filtrarTabla('V-15000011');
        $this->wait->until(fn() => count($this->page->obtenerFilasVisibles()) === 1);

        $filasFiltradas = $this->page->obtenerFilasVisibles();
        $this->assertCount(1, $filasFiltradas);
        $this->assertStringContainsString('Representante 11', $this->page->obtenerTextoCelda($filasFiltradas[0], 1));
    }

    #[Test]
    #[TestDox('CP-CN-18.02: Toggle Activos/Inactivos recarga inactivos, cambia botón a Restaurar y badge I en rojo')]
    public function test_CP_CN_18_02_toggle_activos_a_inactivos(): void
    {
        $activos = [
            $this->construirRepresentante([
                'id_representante' => 10,
                'cedula' => 'V-16111222',
                'nombres' => 'Andrés',
                'apellidos' => 'Salazar',
                'estado' => 'Activo',
            ]),
        ];

        $inactivos = [
            $this->construirRepresentante([
                'id_representante' => 20,
                'cedula' => 'V-17333444',
                'nombres' => 'Beatriz',
                'apellidos' => 'Mendoza',
                'estado' => 'Inactivo',
                'atletas_vinculados' => '',
            ]),
        ];

        $this->page->configurarEntornoMock($activos, $inactivos);

        // Estado inicial: Activos
        $infoInicial = $this->page->obtenerInfoToggle();
        $this->assertSame('Activos', $infoInicial['texto']);
        $this->assertSame('A', $infoInicial['badge']);
        $this->assertStringContainsString('bg-indigo-500', $infoInicial['badge_clases']);

        $filaActiva = $this->page->obtenerFilaPorCedula('V-16111222');
        $this->assertCount(1, $filaActiva->findElements(WebDriverBy::cssSelector('button[title="Archivar"]')));

        // Cambiar toggle a Inactivos
        $this->page->clickToggleEstado();

        $infoInactivo = $this->page->obtenerInfoToggle();
        $this->assertSame('Inactivos', $infoInactivo['texto']);
        $this->assertSame('I', $infoInactivo['badge']);
        $this->assertStringContainsString('bg-red-500', $infoInactivo['badge_clases']);

        $filaInactiva = $this->page->obtenerFilaPorCedula('V-17333444');
        $this->assertStringContainsString('Beatriz Mendoza', $this->page->obtenerTextoCelda($filaInactiva, 1));
        $this->assertCount(0, $filaInactiva->findElements(WebDriverBy::cssSelector('button[title="Archivar"]')));
        $this->assertCount(1, $filaInactiva->findElements(WebDriverBy::cssSelector('button[title="Restaurar"]')));
    }

    #[Test]
    #[TestDox('CP-CN-18.03: Clic en Archivar abre Swal de advertencia y al cancelar no envía petición al servidor')]
    public function test_CP_CN_18_03_archivar_muestra_swal_y_cancelar_no_envia_request(): void
    {
        $activos = [
            $this->construirRepresentante([
                'id_representante' => 30,
                'cedula' => 'V-18555666',
                'nombres' => 'Carlos',
                'apellidos' => 'Paredes',
            ]),
        ];

        $this->page->configurarEntornoMock($activos);
        $fila = $this->page->obtenerFilaPorCedula('V-18555666');

        $this->page->limpiarLogFetch();
        $this->page->clickArchivarEnFila($fila);

        $this->assertSame('Archivar Representante', $this->page->obtenerTituloSwal());
        $this->assertStringContainsString(
            'Los atletas a su cargo quedarán libres de vinculación. Podrá reactivarlo después.',
            $this->page->obtenerTextoSwal()
        );

        // Cancelar y verificar que no salga ninguna petición HTTP
        $this->page->cancelarSwal();
        $this->page->esperarSwalCerrado();

        $requests = $this->page->obtenerLogFetch();
        $this->assertCount(0, $requests, 'Cancelar el Swal de archivado no debe enviar ninguna petición fetch');
        $this->assertCount(1, $this->page->obtenerFilasVisibles());
    }

    #[Test]
    #[TestDox('CP-CN-18.04: Modal Ver muestra foto, contacto, parentesco y 2 atletas con badges de autorización')]
    public function test_CP_CN_18_04_ficha_representante_con_dos_atletas_y_autorizaciones(): void
    {
        $rep = $this->construirRepresentante([
            'id_representante' => 40,
            'cedula' => 'V-19777888',
            'nombres' => 'Elena',
            'apellidos' => 'Castillo',
            'telefono_principal' => '04129998877',
            'telefono_secundario' => '02418887766',
            'correo' => 'elena.castillo@correo.com',
            'parentesco' => 'Madre',
            'foto' => 'assets/img/logo_nadador.png',
            'atletas_vinculados' => '201:Mateo Castillo|202:Valeria Castillo',
        ]);

        $atletas = [
            '40' => [
                [
                    'id_atleta' => 201,
                    'cedula' => 'V-31111222',
                    'nombres' => 'Mateo',
                    'apellidos' => 'Castillo',
                    'seleccionado' => 1,
                    'aut_medica' => 1,
                    'aut_imagen' => 1,
                    'foto' => null,
                ],
                [
                    'id_atleta' => 202,
                    'cedula' => 'V-31333444',
                    'nombres' => 'Valeria',
                    'apellidos' => 'Castillo',
                    'seleccionado' => 1,
                    'aut_medica' => 0,
                    'aut_imagen' => 0,
                    'foto' => null,
                ],
            ],
        ];

        $this->page->configurarEntornoMock([$rep], [], $atletas);
        $fila = $this->page->obtenerFilaPorCedula('V-19777888');
        $this->page->clickVerPerfilEnFila($fila);

        $this->page->esperarModalVerVisible();
        $textoModal = $this->page->obtenerTextoDetalleModal();
        $htmlModal = $this->page->obtenerHtmlDetalleModal();

        // Foto, contacto y parentesco
        $fotos = $this->driver->findElements(WebDriverBy::cssSelector('#detalleContenido img.rounded-full'));
        $this->assertNotEmpty($fotos, 'Debe renderizar la fotografía del representante');
        $this->assertStringContainsString('04129998877', $textoModal);
        $this->assertStringContainsString('elena.castillo@correo.com', $textoModal);
        $this->assertStringContainsString('Madre', $textoModal);

        // Los 2 atletas vinculados y sus badges de autorización (check y times)
       /*  $this->assertStringContainsString('Mateo Castillo', $textoModal);
        $this->assertStringContainsString('Valeria Castillo', $textoModal);
        $this->assertStringContainsString('fa-check-circle', $htmlModal);
        $this->assertStringContainsString('fa-times-circle', $htmlModal);
        $this->assertStringContainsString('Médica', $textoModal);
        $this->assertStringContainsString('Imagen', $textoModal); */
        // Los 2 atletas vinculados y sus badges de autorización (check y times)
        $this->assertStringContainsString('Mateo Castillo', $textoModal);
        $this->assertStringContainsString('Valeria Castillo', $textoModal);
        $this->assertSame(2, substr_count($htmlModal, 'fa-check-circle'));
        $this->assertSame(2, substr_count($htmlModal, 'fa-times-circle'));
        $this->assertStringContainsString('MÉDICA', $textoModal);
        $this->assertStringContainsString('IMAGEN', $textoModal);
    }

    #[Test]
    #[TestDox('CP-CN-18.05: Ficha de representante sin atletas muestra mensaje en cursiva con fondo gris')]
    public function test_CP_CN_18_05_ficha_representante_sin_atletas_vinculados(): void
    {
        $repSinAtletas = $this->construirRepresentante([
            'id_representante' => 50,
            'cedula' => 'V-20111222',
            'nombres' => 'Jorge',
            'apellidos' => 'Quintero',
            'parentesco' => 'Tutor',
            'atletas_vinculados' => '',
        ]);

        $this->page->configurarEntornoMock([$repSinAtletas], [], ['50' => []]);
        $fila = $this->page->obtenerFilaPorCedula('V-20111222');
        $this->page->clickVerPerfilEnFila($fila);

        $this->page->esperarModalVerVisible();
        $parrafoVacio = $this->driver->findElement(
            WebDriverBy::xpath("//div[@id='detalleContenido']//p[contains(., 'No hay atletas vinculados actualmente.')]")
        );

        $this->assertSame('No hay atletas vinculados actualmente.', trim($parrafoVacio->getText()));
        $clases = (string) $parrafoVacio->getAttribute('class');
        $this->assertStringContainsString('italic', $clases);
        $this->assertStringContainsString('bg-gray-100', $clases);
    }

    #[Test]
    #[TestDox('CP-CN-18.06: Ficha renderiza img.rounded-full cuando tiene foto e ícono fa-user-tie cuando no tiene')]
    public function test_CP_CN_18_06_ficha_representante_con_foto_y_sin_foto(): void
    {
        $repConFoto = $this->construirRepresentante([
            'id_representante' => 60,
            'cedula' => 'V-21111222',
            'nombres' => 'Laura',
            'apellidos' => 'ConFoto',
            'foto' => 'assets/img/logo_nadador.png',
            'atletas_vinculados' => '',
        ]);

        $repSinFoto = $this->construirRepresentante([
            'id_representante' => 61,
            'cedula' => 'V-21333444',
            'nombres' => 'Pedro',
            'apellidos' => 'SinFoto',
            'foto' => null,
            'atletas_vinculados' => '',
        ]);

        $this->page->configurarEntornoMock([$repConFoto, $repSinFoto], [], ['60' => [], '61' => []]);

        // Caso 1: Con foto -> <img src="..." class="... rounded-full">
        $filaConFoto = $this->page->obtenerFilaPorCedula('V-21111222');
        $this->page->clickVerPerfilEnFila($filaConFoto);
        $this->page->esperarModalVerVisible();

        $imgs = $this->driver->findElements(WebDriverBy::cssSelector('#detalleContenido img.rounded-full'));
        $this->assertCount(1, $imgs, 'Representante con foto debe renderizar <img> con clase rounded-full');
        $this->assertStringContainsString('assets/img/logo_nadador.png', (string) $imgs[0]->getAttribute('src'));
        $this->assertCount(0, $this->driver->findElements(WebDriverBy::cssSelector('#detalleContenido i.fa-user-tie')));

        $this->page->cerrarModalVer();

        // Caso 2: Sin foto -> <i class="fas fa-user-tie">
        $filaSinFoto = $this->page->obtenerFilaPorCedula('V-21333444');
        $this->page->clickVerPerfilEnFila($filaSinFoto);
        $this->page->esperarModalVerVisible();

        $iconos = $this->driver->findElements(WebDriverBy::cssSelector('#detalleContenido i.fa-user-tie'));
        $this->assertCount(1, $iconos, 'Representante sin foto debe renderizar <i class="fas fa-user-tie">');
        $this->assertCount(0, $this->driver->findElements(WebDriverBy::cssSelector('#detalleContenido img.rounded-full')));
    }

    #[Test]
    #[TestDox('CP-CN-18.07: Clic en badge verde del atleta abre #modalVer con mini-perfil personal, médico y federativo')]
    public function test_CP_CN_18_07_mini_perfil_atleta_desde_badge_verde(): void
    {
        $rep = $this->construirRepresentante([
            'id_representante' => 70,
            'cedula' => 'V-22444555',
            'atletas_vinculados' => '301:Diego Morales',
        ]);

        $miniPerfiles = [
            '301' => [
                'id_atleta' => 301,
                'cedula' => 'V-32999888',
                'nombres' => 'Diego',
                'apellidos' => 'Morales',
                'estado' => 'Activo',
                'foto' => null,
                'edad' => 15,
                'sexo' => 'M',
                'categoria_nombre' => 'Juvenil A',
                'telefono' => '04145556677',
                'correo' => 'diego.morales@atleta.com',
                'fecha_registro_club' => '2024-03-10',
                'grupo_sanguineo' => 'O+',
                'seguro_medico' => 'Seguros Caracas',
                'alergias' => 'Rinitis alérgica leve',
                'condiciones_previas' => 'Ninguna registrada',
                'numero_feveda' => 'FEV-2024-8891',
                'club_procedencia' => 'Club Natación Carabobo',
            ],
        ];

        $this->page->configurarEntornoMock([$rep], [], [], $miniPerfiles);
        $fila = $this->page->obtenerFilaPorCedula('V-22444555');
        $this->page->clickBadgeAtletaEnFila($fila, 'Diego Morales');

        $this->page->esperarModalVerVisible();
        $textoModal = $this->page->obtenerTextoDetalleModal();

        // Datos personales
        $this->assertStringContainsString('Diego Morales', $textoModal);
        $this->assertStringContainsString('15 años', $textoModal);
        $this->assertStringContainsString('Masculino', $textoModal);
        $this->assertStringContainsString('Juvenil A', $textoModal);

        // Datos médicos
        $this->assertStringContainsString('O+', $textoModal);
        $this->assertStringContainsString('Rinitis alérgica leve', $textoModal);
        $this->assertStringContainsString('Ninguna registrada', $textoModal);

        // Datos federativos
        $this->assertStringContainsString('FEV-2024-8891', $textoModal);
        $this->assertStringContainsString('Club Natación Carabobo', $textoModal);
    }

    #[Test]
    #[TestDox('CP-CN-18.08: Atleta inexistente cierra Swal de carga, muestra UI.error y no genera errores en consola')]
    public function test_CP_CN_18_08_mini_perfil_atleta_inexistente_muestra_error_sin_fallos_consola(): void
    {
        $rep = $this->construirRepresentante([
            'id_representante' => 80,
            'cedula' => 'V-23666777',
            'atletas_vinculados' => '999:Atleta Eliminado',
        ]);

        // id 999 devuelve null desde verPerfilAtleta
        $this->page->configurarEntornoMock([$rep], [], [], ['999' => null]);
        $fila = $this->page->obtenerFilaPorCedula('V-23666777');
        $this->page->clickBadgeAtletaEnFila($fila, 'Atleta Eliminado');

        // Esperar a que desaparezca el Swal de carga y aparezca UI.error('Error', ...)
        $this->wait->until(
            WebDriverExpectedCondition::elementTextContains(WebDriverBy::cssSelector('.swal2-title'), 'Error')
        );

        $this->assertSame('Error', $this->page->obtenerTituloSwal());
        $this->assertStringContainsString(
            'No se pudieron cargar los datos del atleta.',
            $this->page->obtenerTextoSwal()
        );
        $this->assertFalse($this->page->esModalVerVisible(), 'El modal de detalle no debe abrirse si el atleta no existe');
        $this->assertEmpty($this->erroresConsola(), 'No deben existir errores SEVERE en la consola del navegador');
    }
}