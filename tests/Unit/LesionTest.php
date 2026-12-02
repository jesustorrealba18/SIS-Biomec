<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use GrupoProyecto\SisBiomec\modelo\Lesion;

class LesionTest extends TestCase
{
    private function invocarMetodoPrivado($objeto, $nombreMetodo, $argumentos = [])
    {
        $reflexion = new \ReflectionMethod(get_class($objeto), $nombreMetodo);
        $reflexion->setAccessible(true);
        return $reflexion->invokeArgs($objeto, $argumentos);
    }

    public function testIncoherenciaMolestiaGravedadDebeFallar()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 1, 'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Hombro', 'tipo' => 'Sobreuso',
            'nivel_molestia' => 9, 
            'gravedad_clinica' => 'Leve', // ¡Incoherencia! (9 debería ser Grave)
            'diagnostico' => 'Dolor agudo en el hombro'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El sistema debió rechazar la lesión por incoherencia clínica.');
        $this->assertArrayHasKey('gravedad_clinica', $errores);
        $this->assertStringContainsString('requiere gravedad Grave', $errores['gravedad_clinica']);
    }

    public function testEnfermedadNoPuedeTenerLadoDebeFallar()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 1, 'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Respiratorio', 'tipo' => 'Enfermedad',
            'nivel_molestia' => 5, 'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo', // ¡Error! Una enfermedad no tiene lado
            'diagnostico' => 'Gripe fuerte'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido);
        $this->assertArrayHasKey('lado', $errores);
        $this->assertStringContainsString('no tienen lateralidad', $errores['lado']);
    }

    public function testLesionValidaDebePasar()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 1, 'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Rodilla', 'tipo' => 'Aguda',
            'nivel_molestia' => 4, 
            'gravedad_clinica' => 'Moderada', // Coherente
            'lado' => 'Derecho',
            'diagnostico' => 'Esguince leve'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);

        $this->assertTrue($esValido, 'Una lesión coherente debería pasar la validación.');
    }
    
        public function testAtletaCeroDebeFallar_CP_UNI_10_01()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 0,  // ← Inválido: debe ser entero > 0
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Hombro',
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar id_atleta=0.');
        $this->assertArrayHasKey('id_atleta', $errores, 'El error debe apuntar a id_atleta. Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

        public function testZonaAnatomicaInvalidaDebeFallar_CP_UNI_10_02()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Nariz',   // ← Inválida: no está en el enum
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar zona_anatomica=Nariz.');
        $this->assertArrayHasKey('zona_anatomica', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    public function testTipoInvalidoDebeFallar_CP_UNI_10_03()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Hombro',
            'tipo' => 'Amistoso',          // ← Inválido: no está en el enum
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar tipo=Amistoso.');
        $this->assertArrayHasKey('tipo', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    public function testGravedadClinicaInvalidaDebeFallar_CP_UNI_10_07()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Hombro',
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Crítica', // ← Inválida: no está en el enum
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar gravedad_clinica=Crítica.');
        $this->assertArrayHasKey('gravedad_clinica', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    public function testNivelMolestiaFueraDeRangoDebeFallar_CP_UNI_10_08()
    {
        // Caso A: nivel_molestia = 0 (borde inferior inválido)
        $modeloA = new Lesion();
        $datosA = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Hombro',
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 0,        // ← Inválido: mínimo es 1
            'gravedad_clinica' => 'Leve',
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];
        $this->invocarMetodoPrivado($modeloA, 'setAtributos', [$datosA]);
        $esValidoA = $this->invocarMetodoPrivado($modeloA, 'validarAtributosInternos', [false]);
        $erroresA = $modeloA->obtenerErrores();

        $this->assertFalse($esValidoA, 'El modelo debió rechazar nivel_molestia=0.');
        $this->assertArrayHasKey('nivel_molestia', $erroresA, 'Caso A — Errores: ' . json_encode($erroresA, JSON_UNESCAPED_UNICODE));

        // Caso B: nivel_molestia = 11 (borde superior inválido)
        $modeloB = new Lesion();
        $datosB = $datosA;
        $datosB['nivel_molestia'] = 11;  // ← Inválido: máximo es 10
        $datosB['gravedad_clinica'] = 'Grave';
        $this->invocarMetodoPrivado($modeloB, 'setAtributos', [$datosB]);
        $esValidoB = $this->invocarMetodoPrivado($modeloB, 'validarAtributosInternos', [false]);
        $erroresB = $modeloB->obtenerErrores();

        $this->assertFalse($esValidoB, 'El modelo debió rechazar nivel_molestia=11.');
        $this->assertArrayHasKey('nivel_molestia', $erroresB, 'Caso B — Errores: ' . json_encode($erroresB, JSON_UNESCAPED_UNICODE));
    }

        public function testEnfermedadEnZonaMusculoesqueleticaDebeFallar_CP_UNI_10_09()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Hombro',      // musculoesquelética, no médica
            'tipo' => 'Enfermedad',            // ← tipo Enfermedad con zona no médica → incoherente
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => '',                      // vacío para no disparar la regla de lateralidad
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar Enfermedad con zona musculoesquelética.');
        $this->assertArrayHasKey('zona_anatomica', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('seleccione una zona médica', $errores['zona_anatomica']);
    }

    public function testZonaCentralConLadoUnilateralDebeFallar_CP_UNI_10_10()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Lumbar',      // zona central musculoesquelética
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',             // ← zona central no admite lateralidad unilateral
            'diagnostico' => 'Dolor lumbar por sobrecarga'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar Lumbar con lado Izquierdo.');
        $this->assertArrayHasKey('lado', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('Bilateral', $errores['lado']);
    }

    public function testTipoTraumaticoConZonaMedicaDebeFallar_CP_UNI_10_11()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Respiratorio', // zona médica
            'tipo' => 'Sobreuso',                // ← tipo traumático con zona médica → incoherente
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => '',                        // vacío para no disparar la regla de lateralidad
            'diagnostico' => 'Molestia respiratoria'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar Sobreuso con zona Respiratorio.');
        $this->assertArrayHasKey('zona_anatomica', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('no puede tener zona de sistema médico', $errores['zona_anatomica']);
    }

    public function testEnfermedadConLadoAisladoDebeFallar_CP_UNI_10_14()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d'),
            'zona_anatomica' => 'Otra',          // zona "Otra": no dispara la regla de zona médica ni central
            'tipo' => 'Enfermedad',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',                // ← aquí sí se aísla la regla del TIPO
            'diagnostico' => 'Cuadro clínico general'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar Enfermedad con lado en zona Otra.');
        $this->assertArrayHasKey('lado', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        // Ojo: aquí el mensaje es SINGULAR ("Una enfermedad no tiene lateralidad")
        // distinto del PLURAL de la regla de zona médica ("no tienen lateralidad")
        $this->assertStringContainsString('Una enfermedad no tiene lateralidad', $errores['lado']);
    }

        public function testFechaInicioFuturaDebeFallar_CP_UNI_10_12()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d', strtotime('+1 day')), // ← futura
            'zona_anatomica' => 'Hombro',
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar fecha_inicio futura.');
        $this->assertArrayHasKey('fecha_inicio', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('no puede ser futura', $errores['fecha_inicio']);
    }

    public function testFechaEstimadaRecupAnteriorAInicioDebeFallar_CP_UNI_10_13()
    {
        $modelo = new Lesion();
        $datos = [
            'id_atleta' => 9,
            'fecha_inicio' => date('Y-m-d', strtotime('-10 days')),
            'fecha_estimada_recup' => date('Y-m-d', strtotime('-15 days')), // ← anterior a inicio
            'zona_anatomica' => 'Hombro',
            'tipo' => 'Sobreuso',
            'nivel_molestia' => 5,
            'gravedad_clinica' => 'Moderada',
            'lado' => 'Izquierdo',
            'diagnostico' => 'Dolor en hombro derecho'
        ];

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar fecha_estimada_recup < fecha_inicio.');
        $this->assertArrayHasKey('fecha_estimada_recup', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('anterior a la fecha de inicio', $errores['fecha_estimada_recup']);
    }
}