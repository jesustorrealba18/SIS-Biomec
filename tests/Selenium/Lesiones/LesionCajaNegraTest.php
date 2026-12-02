<?php

namespace Tests\Selenium\Lesiones;

require_once __DIR__ . '/../BaseSeleniumTestCase.php';
require_once __DIR__ . '/../Pages/LesionesPage.php';

use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\LesionesPage;

class LesionCajaNegraTest extends BaseSeleniumTestCase
{
    private function page(): LesionesPage
    {
        return new LesionesPage($this->driver, self::$config['base_url']);
    }

    // ══════════════════════════════════════════════════════════════════
    // Grupo A — Validaciones de Formulario (10.01 – 10.02)
    // ══════════════════════════════════════════════════════════════════

       public function test_CP_CN_10_01_validacion_campos_requeridos(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();

        // Quitamos el required de HTML5 para forzar la validación de JS (UI.error)
        $p->desactivarValidacionHTML5();

        $p->clickGuardar();
        
        // Leemos el cuerpo del mensaje (el texto de los errores)
        $txt = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
        
        // Buscamos que mencione el campo "Atleta" y el error de "Valor inválido"
        $this->assertStringContainsStringIgnoringCase('Atleta', $txt, 'No apareció el error del campo Atleta.');
        $this->assertStringContainsStringIgnoringCase('Valor inválido', $txt, 'No apareció el mensaje de valor inválido.');
        
        $this->assertTrue($p->bordeAtletaEsRojo(), 'El campo atleta no tiene borde rojo.');

        $p->cerrarAlerta();
    }

       public function test_CP_CN_10_02_biyeccion_clinica_invalida(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        $p->abrirModalRegistrar();

        // Quitamos required para que el submit llegue al JS
        $p->desactivarValidacionHTML5();

        // Llenar campos
        $p->seleccionarAtleta('9');
        $p->escribirFechaInicio(date('Y-m-d'));
        $p->seleccionarZona('Hombro');
        $p->seleccionarTipo('Sobreuso');
        $p->escribirDiagnostico('Diagnostico de prueba automatizada Selenium.');

        // Provocar contradicción: escribir molestia 9 (el JS lo pone en Grave)
        $p->escribirMolestia('9');
        
        // FORZAR "Leve" con JS para que no lo sobrescriba el auto-cálculo
        $p->forzarGravedad('Leve');
        
        $p->clickGuardar();
        
        // Leer el SweetAlert (ahora con espera explícita)
        $txt = $p->leerTituloAlerta() . ' ' . $p->leerTextoAlerta();
        
        $this->assertStringContainsStringIgnoringCase('requiere gravedad', $txt, 'No se mostró el error de biyección clínica.');
        $this->assertTrue($p->modalEstaVisible(), 'El modal se cerró a pesar de la incoherencia.');
        
        $p->cerrarAlerta();
    }
    
    // ══════════════════════════════════════════════════════════════════
    // Grupo B — Interfaz Dinámica (10.03 – 10.04)
    // ══════════════════════════════════════════════════════════════════

        public function test_CP_CN_10_03_modo_edicion_muestra_estado(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();
        
        // 1. CREAR UN REGISTRO PARA ASEGURAR QUE HAYA DATOS EDITABLES
        $p->abrirModalRegistrar();
        $p->desactivarValidacionHTML5(); // Para evitar bloqueos de HTML5
        $p->seleccionarAtleta('9'); // Usa un ID que exista en tu BD
        $p->escribirFechaInicio(date('Y-m-d'));
        $p->seleccionarZona('Hombro');
        $p->seleccionarTipo('Sobreuso');
        $p->escribirMolestia('5');
        $p->seleccionarGravedad('Moderada');
        $p->escribirDiagnostico('Lesion de prueba para test de edicion.');
        $p->clickGuardar();
        
        usleep(1500000); // Esperar que la petición termine y recargue la tabla

        // 2. ABRIR EL MODAL DE EDICIÓN
        try {
            $p->abrirModalEditar();
        } catch (\Exception $e) {
            $this->fail('No se encontró el botón de editar tras crear el registro.');
        }

        // 3. VERIFICAR QUE EL CAMPO DE ESTADO ES VISIBLE
        $this->assertTrue($p->campoEstadoEsVisible(), 'El campo "Actualizar Estado Clínico" no se hizo visible.');
    }

       public function test_CP_CN_10_04_filtro_estado_clinico(): void
    {
        $this->login();
        $p = $this->page();
        $p->abrir();

        // Aplicar filtro. El Page Object ya espera a que el AJAX termine.
        $p->filtrarPorEstado('Recuperada');
        
        // Verificamos que el select haya cambiado al valor seleccionado
        $select = $p->obtenerElementoSelectEstado();
        $this->assertEquals('Recuperada', $select->getAttribute('value'));
    }
}