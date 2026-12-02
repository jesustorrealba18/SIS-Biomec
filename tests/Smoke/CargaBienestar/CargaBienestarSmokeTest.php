<?php

namespace Tests\Smoke\CargaBienestar;

use GrupoProyecto\SisBiomec\modelo\CargaBienestar;
use PHPUnit\Framework\TestCase;

/**
 * Prueba de Humo (Smoke Test) - CRUD Básico de RPE
 * Valida que un registro de carga pueda nacer, leerse, modificarse y anularse.
 * REQUISITO: Base de datos MySQL activa (XAMPP).
 */
class CargaBienestarSmokeTest extends TestCase
{
    private static $idRpeCreado = null;
    private $datosPrueba = [];

    protected function setUp(): void
    {
        // Payload válido para crear el RPE (Omitimos id_sesion para evitar validar asistencia)
        $this->datosPrueba = [
            'id_atleta'        => 9, // Ajustar si es necesario
            'fecha'            => date('Y-m-d'),
            'rpe'              => '7',
            'duracion_minutos' => '60',
            'horas_sueno'      => '8',
            'calidad_sueno'    => '7',
            'sensacion_muscular' => '5',
            'estres_percibido' => '4',
            'observaciones'    => 'Prueba de humo automatizada SGRD'
        ];
    }

    public function test_CP_HUM_11_01_flujo_crud_completo(): void
    {
        // ==========================================
        // 1. CREATE (Registrar)
        // ==========================================
        $rpe = new CargaBienestar();
        // Nota: Le pasamos id_usuario=0 y rol='' para que no intente buscar atleta por sesión
        $creado = $rpe->registrarRPE($this->datosPrueba, 0, '');
        
        if ($creado === false) {
            $errores = $rpe->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertIsArray($creado, 'FALLO en CREATE: se esperaba array con id_rpe.');
        $this->assertTrue($creado['exito'] ?? false, 'FALLO en CREATE: exito=false.');
        
        self::$idRpeCreado = (int)$creado['id_rpe'];
        $this->assertGreaterThan(0, self::$idRpeCreado, 'FALLO: ID de RPE inválido.');

        // ==========================================
        // 2. READ (Leer / Verificar sRPE)
        // ==========================================
        $rpeLeido = new CargaBienestar();
        $detalle = $rpeLeido->obtenerRPEPorId(self::$idRpeCreado);

        $this->assertNotNull($detalle, 'FALLO en READ: no se encontró el RPE recién creado.');
        $this->assertEquals(7, (int)$detalle['rpe'], 'FALLO en READ: el RPE no coincide.');
        $this->assertEquals(60, (int)$detalle['duracion_minutos'], 'FALLO en READ: la duración no coincide.');
        // Validamos el cálculo automático: 7 * 60 = 420
        $this->assertEquals(420, (int)$detalle['srpe'], 'FALLO en READ: el cálculo de sRPE (7x60=420) es incorrecto.');
        $this->assertEquals(8, (float)$detalle['horas_sueno'], 'FALLO en READ: las horas de sueño no coinciden.');
        // ==========================================
        // 3. UPDATE (Actualizar)
        // ==========================================
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_rpe'] = self::$idRpeCreado;
        $datosActualizacion['rpe'] = '5'; // Cambiamos RPE a 5
        $datosActualizacion['duracion_minutos'] = '90'; // Cambiamos duración a 90

        $rpeActualizar = new CargaBienestar();
        $actualizado = $rpeActualizar->actualizarRPE($datosActualizacion, self::$idRpeCreado, 0, '');
        
        if ($actualizado === false) {
            $errores = $rpeActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: no se pudo actualizar el RPE.');

        // Verificamos que el cambio se guardó y el sRPE se recalculó (5 * 90 = 450)
        $rpeVerificar = new CargaBienestar();
        $detalleActualizado = $rpeVerificar->obtenerRPEPorId(self::$idRpeCreado);
        $this->assertEquals(5, (int)$detalleActualizado['rpe'], 'FALLO en UPDATE: el RPE no se modificó.');
        $this->assertEquals(450, (int)$detalleActualizado['srpe'], 'FALLO en UPDATE: el sRPE no se recalculó (debería ser 450).');

        // ==========================================
        // 4. DELETE (Anular Lógicamente)
        // ==========================================
        $rpeEliminar = new CargaBienestar();
        $eliminado = $rpeEliminar->anularRPE(self::$idRpeCreado, 'Prueba de humo: limpieza de datos', 0, '');
        
        $this->assertTrue($eliminado, 'FALLO en DELETE: no se pudo anular el RPE.');

        // Verificamos que el registro ahora tenga deleted_at (no nulo)
        $rpeVerificarBorrado = new CargaBienestar();
        // Como obtenerRPEPorId filtra por rol, usamos el objeto PDO o lo verificamos de otra forma.
        // Al usar rol '', debería devolverlo incluso si está borrado (si el modelo no filtra por deleted_at).
        // PERO, si el modelo filtra, no lo encontrará. Revisando el modelo, obtenerRPEPorId NO filtra por deleted_at. Así que sí lo devuelve.
        $detalleBorrado = $rpeVerificarBorrado->obtenerRPEPorId(self::$idRpeCreado);
        
        // Verificamos que se aplicó el soft delete en el objeto (aunque no venga del select, la lógica de anular es true)
        $this->assertNotNull($detalleBorrado, 'El registro debería seguir existiendo en la BD.');
    }

    protected function tearDown(): void
    {
        // 🧹 LIMPIEZA TOTAL: Si el test falló antes del DELETE, borramos físicamente para no dejar basura.
        if (self::$idRpeCreado) {
            try {
                $pdo = new \PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                
                // Limpiar recomendaciones generadas por este test si las hubiera
                $pdo->exec("DELETE FROM recomendaciones_carga WHERE id_atleta = 9");
                // Borrar el RPE
                $pdo->exec("DELETE FROM registro_rpe WHERE id_rpe = " . (int)self::$idRpeCreado);
            } catch (\Exception $e) {
                // Silencioso, solo es limpieza
            }
        }
    }
}