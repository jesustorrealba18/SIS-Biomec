<?php
namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use GrupoProyecto\SisBiomec\modelo\CargaBienestar;

class CargaBienestarTest extends TestCase
{
    private function invocarMetodoPrivado($objeto, $nombreMetodo, $argumentos = [])
    {
        $reflexion = new \ReflectionMethod(get_class($objeto), $nombreMetodo);
        $reflexion->setAccessible(true);
        return $reflexion->invokeArgs($objeto, $argumentos);
    }

    private function payloadValido(): array
    {
        return [
            'id_atleta' => 9,
            'fecha' => date('Y-m-d', strtotime('-1 day')),
            'rpe' => '7',
            'duracion_minutos' => '60',
            'horas_sueno' => '8',
            'calidad_sueno' => '7',
            'sensacion_muscular' => '5',
            'estres_percibido' => '4',
            'observaciones' => 'Test unitario de validación.'
        ];
    }

    // =====================================================================
    // CP-UNI-11.01: ID Atleta inválido
    // =====================================================================
    public function test_CP_UNI_11_01_atleta_cero_debe_fallar(): void
    {
        $modelo = new CargaBienestar();
        $datos = $this->payloadValido();
        $datos['id_atleta'] = '0'; // Inválido

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar id_atleta=0.');
        $this->assertArrayHasKey('id_atleta', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    // =====================================================================
    // CP-UNI-11.02: RPE fuera de rango (Creado por tu equipo)
    // =====================================================================
    public function test_CP_UNI_11_02_rpe_fuera_de_rango_debe_fallar(): void
    {
        $modelo = new CargaBienestar();
        $datos = $this->payloadValido();
        $datos['rpe'] = '15'; // El máximo es 10

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores(); 

        $this->assertFalse($esValido, 'El modelo debió rechazar rpe=15.');
        $this->assertArrayHasKey('rpe', $errores);
        $this->assertStringContainsString('entre 1 y 10', $errores['rpe']);
    }

    // =====================================================================
    // CP-UNI-11.03: Fecha futura
    // =====================================================================
    public function test_CP_UNI_11_03_fecha_futura_debe_fallar(): void
    {
        $modelo = new CargaBienestar();
        $datos = $this->payloadValido();
        $datos['fecha'] = date('Y-m-d', strtotime('+1 day')); // Futuro

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar fecha futura.');
        $this->assertArrayHasKey('fecha', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('no puede ser futura', $errores['fecha']);
    }

    // =====================================================================
    // CP-UNI-11.04: Fecha muy antigua (Creado por tu equipo)
    // =====================================================================
    public function test_CP_UNI_11_04_fecha_mayor_a_un_mes_debe_fallar(): void
    {
        $modelo = new CargaBienestar();
        $datos = $this->payloadValido();
        $datos['fecha'] = date('Y-m-d', strtotime('-2 months')); // 2 meses atrás

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar fecha de hace 2 meses.');
        $this->assertArrayHasKey('fecha', $errores);
        $this->assertStringContainsString('hasta 1 mes de antigüedad', $errores['fecha']);
    }

    // =====================================================================
    // CP-UNI-11.05: Duración negativa
    // =====================================================================
    public function test_CP_UNI_11_05_duracion_negativa_debe_fallar(): void
    {
        $modelo = new CargaBienestar();
        $datos = $this->payloadValido();
        $datos['duracion_minutos'] = '-10';

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar duración negativa.');
        $this->assertArrayHasKey('duracion_minutos', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    // =====================================================================
    // CP-UNI-11.06: Horas de sueño fuera de rango
    // =====================================================================
    public function test_CP_UNI_11_06_horas_sueno_fuera_de_rango_debe_fallar(): void
    {
        $modelo = new CargaBienestar();
        $datos = $this->payloadValido();
        $datos['horas_sueno'] = '25'; // Máximo 24

        $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
        $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
        $errores = $modelo->obtenerErrores();

        $this->assertFalse($esValido, 'El modelo debió rechazar horas de sueño mayores a 24.');
        $this->assertArrayHasKey('horas_sueno', $errores, 'Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
    }

    // =====================================================================
    // CP-UNI-11.07: Indicadores de bienestar fuera de rango
    // =====================================================================
    public function test_CP_UNI_11_07_indicadores_bienestar_fuera_de_rango_deben_fallar(): void
    {
        $campos = ['calidad_sueno', 'sensacion_muscular', 'estres_percibido'];
        
        foreach ($campos as $campo) {
            $modelo = new CargaBienestar();
            $datos = $this->payloadValido();
            $datos[$campo] = '11'; // Fuera de rango (1-10)

            $this->invocarMetodoPrivado($modelo, 'setAtributos', [$datos]);
            $esValido = $this->invocarMetodoPrivado($modelo, 'validarAtributosInternos', [false]);
            $errores = $modelo->obtenerErrores();

            $this->assertFalse($esValido, "El modelo debió rechazar {$campo}=11.");
            $this->assertArrayHasKey($campo, $errores, "Errores en {$campo}: " . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
    }
}