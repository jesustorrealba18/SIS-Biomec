<?php

namespace GrupoProyecto\SisBiomec\modelo;

use PDO;
use PDOException;

class MedicionAntropometrica extends Conexion {
    use ValidacionesTrait;
    use AutoBinderTrait;

    
    private array $datos = [];
    private array $alertaGenerada = [];

   
    private array $camposPermitidos = [
        'id_medicion', 'id_atleta', 'fecha', 'peso_kg', 'talla_cm',
        'envergadura_cm', 'perimetro_abdominal_cm',
        'imc', 'porcentaje_grasa', 'responsable',
       'motivo_edicion',
        'filtro_id_atleta', 'filtro_fecha_inicio', 'filtro_fecha_fin'
    ];

   
  /*   public function setDatos(array $datosExternos): void {
        foreach ($this->camposPermitidos as $campo) {
            if (isset($datosExternos[$campo]) && $datosExternos[$campo] !== '') {
                $this->datos[$campo] = $datosExternos[$campo];
            } elseif (!array_key_exists($campo, $this->datos)) {
                $this->datos[$campo] = null; 
            }
        }
    } */

public function setDatos(array $datosExternos): void {
    foreach ($this->camposPermitidos as $campo) {
        if (isset($datosExternos[$campo]) && $datosExternos[$campo] !== '') {
            // Si es un array, lo ignoramos (ya que no hay campos legítimos que sean arrays aquí)
            if (is_array($datosExternos[$campo])) {
                $this->datos[$campo] = null; 
            } else {
                $this->datos[$campo] = $datosExternos[$campo];
            }
        } elseif (!array_key_exists($campo, $this->datos)) {
            $this->datos[$campo] = null; 
        }
    }
}

     

    public function getAlertaGenerada(): array {
        return $this->alertaGenerada;
    }

    public function obtenerErroresValidacion(): array {
        return $this->obtenerErrores();
    }

    
    private function validarDatos(): bool {
        $this->resetearErrores();

        /* $this->requerido((string)($this->datos['id_atleta'] ?? ''), 'id_atleta'); */
        // Validar ID del atleta estrictamente
        $idAtleta = (int)($this->datos['id_atleta'] ?? 0);
        if ($idAtleta <= 0) {
            $this->agregarError('id_atleta', 'El identificador del atleta debe ser un entero positivo mayor a 0.');
        }

        // Validar si llegó un array camuflado
        if (is_array($this->datos['id_atleta'] ?? null)) {
            $this->agregarError('id_atleta', 'Formato de id_atleta inválido: se esperaba un valor escalar.');
        }
        $this->requerido((string)($this->datos['fecha'] ?? ''), 'fecha');
        $this->requerido((string)($this->datos['peso_kg'] ?? ''), 'peso_kg');
        $this->requerido((string)($this->datos['talla_cm'] ?? ''), 'talla_cm');
        $this->requerido((string)($this->datos['envergadura_cm'] ?? ''), 'envergadura_cm');
        $this->requerido((string)($this->datos['perimetro_abdominal_cm'] ?? ''), 'perimetro_abdominal_cm');
        $this->requerido((string)($this->datos['responsable'] ?? ''), 'responsable');

      
        if (!empty($this->datos['fecha'])) {
            $fechaMedicion = $this->datos['fecha'];
            $hoy = date('Y-m-d');
            $haceUnMes = date('Y-m-d', strtotime('-1 month'));

            if ($fechaMedicion > $hoy) {
                $this->agregarError('fecha', 'La fecha no puede ser futura.');
            } elseif ($fechaMedicion < $haceUnMes) {
                $this->agregarError('fecha', 'El sistema solo permite registrar evaluaciones con hasta 1 mes de antigüedad.');
            }
        }
        /* if (!empty($this->datos['peso_kg']) && (float)$this->datos['peso_kg'] <= 0) {
            $this->agregarError('peso_kg', 'El peso debe ser mayor a 0 kg.');
        }
        if (!empty($this->datos['talla_cm']) && (float)$this->datos['talla_cm'] <= 0) {
            $this->agregarError('talla_cm', 'La talla debe ser mayor a 0 cm.');
        }
        if (!empty($this->datos['envergadura_cm']) && (float)$this->datos['envergadura_cm'] <= 0) {
            $this->agregarError('envergadura_cm', 'La envergadura debe ser mayor a 0 cm.');
        }
        if (!empty($this->datos['perimetro_abdominal_cm']) && (float)$this->datos['perimetro_abdominal_cm'] <= 0) {
            $this->agregarError('perimetro_abdominal_cm', 'El perímetro abdominal debe ser mayor a 0 cm.');
        } */

        // --- BLINDAJE CONTRA F12: LÍMITES BIOLÓGICOS LÓGICOS ---
       /*  if (!empty($this->datos['peso_kg']) && ((float)$this->datos['peso_kg'] < 20 || (float)$this->datos['peso_kg'] > 200)) {
            $this->agregarError('peso_kg', 'El peso debe ser congruente (entre 20 kg y 200 kg).');
        }
        if (!empty($this->datos['talla_cm']) && ((float)$this->datos['talla_cm'] < 100 || (float)$this->datos['talla_cm'] > 250)) {
            $this->agregarError('talla_cm', 'La talla debe ser congruente (entre 100 cm y 250 cm).');
        }
        if (!empty($this->datos['envergadura_cm']) && ((float)$this->datos['envergadura_cm'] < 100 || (float)$this->datos['envergadura_cm'] > 250)) {
            $this->agregarError('envergadura_cm', 'La envergadura debe ser congruente (entre 100 cm y 250 cm).');
        }
        if (!empty($this->datos['perimetro_abdominal_cm']) && ((float)$this->datos['perimetro_abdominal_cm'] < 40 || (float)$this->datos['perimetro_abdominal_cm'] > 150)) {
            $this->agregarError('perimetro_abdominal_cm', 'El perímetro abdominal debe ser congruente (entre 40 cm y 150 cm).');
        }
        if (!empty($this->datos['porcentaje_grasa']) && ((float)$this->datos['porcentaje_grasa'] < 3 || (float)$this->datos['porcentaje_grasa'] > 50)) {
            $this->agregarError('porcentaje_grasa', 'El porcentaje de grasa debe ser congruente (entre 3% y 50%).');
        } */

                    // --- BLINDAJE CONTRA F12: LÍMITES BIOLÓGICOS LÓGICOS ---
        
        // 1. Peso (20kg a 200kg)
        if (!empty($this->datos['peso_kg'])) {
            if (!is_numeric($this->datos['peso_kg'])) {
                $this->agregarError('peso_kg', 'El peso debe ser un número válido.');
            } else {
                $peso = (float)$this->datos['peso_kg'];
                if ($peso < 20 || $peso > 200) {
                    $this->agregarError('peso_kg', 'El peso debe ser congruente (entre 20 kg y 200 kg).');
                }
            }
        }

        // 2. Talla (100cm a 250cm)
        if (!empty($this->datos['talla_cm'])) {
            if (!is_numeric($this->datos['talla_cm'])) {
                $this->agregarError('talla_cm', 'La talla debe ser un número válido.');
            } else {
                $talla = (float)$this->datos['talla_cm'];
                if ($talla < 100 || $talla > 250) {
                    $this->agregarError('talla_cm', 'La talla debe ser congruente (entre 100 cm y 250 cm).');
                }
            }
        }

        // 3. Envergadura (100cm a 250cm)
        if (!empty($this->datos['envergadura_cm'])) {
            if (!is_numeric($this->datos['envergadura_cm'])) {
                $this->agregarError('envergadura_cm', 'La envergadura debe ser un número válido.');
            } else {
                $envergadura = (float)$this->datos['envergadura_cm'];
                if ($envergadura < 100 || $envergadura > 250) {
                    $this->agregarError('envergadura_cm', 'La envergadura debe ser congruente (entre 100 cm y 250 cm).');
                }
            }
        }

        // 4. Perímetro Abdominal (40cm a 150cm)
        if (!empty($this->datos['perimetro_abdominal_cm'])) {
            if (!is_numeric($this->datos['perimetro_abdominal_cm'])) {
                $this->agregarError('perimetro_abdominal_cm', 'El perímetro abdominal debe ser un número válido.');
            } else {
                $perimetro = (float)$this->datos['perimetro_abdominal_cm'];
                if ($perimetro < 40 || $perimetro > 150) {
                    $this->agregarError('perimetro_abdominal_cm', 'El perímetro abdominal debe ser congruente (entre 40 cm y 150 cm).');
                }
            }
        }

        // 5. Porcentaje de Grasa (3% a 50%)
        if (!empty($this->datos['porcentaje_grasa'])) {
            if (!is_numeric($this->datos['porcentaje_grasa'])) {
                $this->agregarError('porcentaje_grasa', 'El porcentaje de grasa debe ser un número válido.');
            } else {
                $grasa = (float)$this->datos['porcentaje_grasa'];
                if ($grasa < 3 || $grasa > 50) {
                    $this->agregarError('porcentaje_grasa', 'El porcentaje de grasa debe ser congruente (entre 3% y 50%).');
                }
            }
        }

        return empty($this->obtenerErrores());
    }

  
    
    public function registrarMedicion(array $datos): bool {
        $this->setDatos($datos);

        if (!$this->validarDatos()) {
            return false;
        }

        $this->calcularIMC();
        return $this->insertarMedicionBD();
    }

    public function actualizarMedicion(array $datos, int $id_medicion): bool {
        if ($id_medicion <= 0) {
            $this->agregarError('id_medicion', 'Identificador de medición inválido.');
            return false;
        }

        $this->setDatos($datos);
        
        $this->datos['id_medicion'] = $id_medicion;

        // --- BLINDAJE NUEVO: Validar que el atleta sea dueño de la medición ---
        try {
            $stmt = $this->pdo->prepare("SELECT id_atleta FROM mediciones_antropometricas WHERE id_medicion = :id");
            $stmt->execute([':id' => $id_medicion]);
            $atletaReal = $stmt->fetchColumn();
            
            if (!$atletaReal || (int)$atletaReal !== (int)$this->datos['id_atleta']) {
                $this->agregarError('id_atleta', 'Violación de Seguridad: El atleta no corresponde a la medición que intenta editar.');
                return false;
            }
        } catch (PDOException $e) {
            error_log("Error validando dueño de medición: " . $e->getMessage());
            return false;
        }
        // ----------------------------------------------------------------------

        if (!$this->validarDatos()) {
            return false;
        }

        $this->calcularIMC();
        return $this->actualizarMedicionBD();
    }

 
  

    public function obtenerDetallePorId(int $id_medicion): ?array {
        if ($id_medicion <= 0) return null;
        
        $this->datos['id_medicion'] = $id_medicion;
        return $this->ejecutarConsultaDetalle();
    }

  
   public function obtenerDashboardPrincipal(int $id_atleta = 0, int $id_usuario = 0, string $rol = ''): array {
    return $this->ejecutarConsultaDashboard($id_atleta, $id_usuario, $rol);
}



  
    private function calcularIMC(): void {
        $peso_kg  = (float)$this->datos['peso_kg'];
        $talla_m = ((float)$this->datos['talla_cm']) / 100;
        
        $this->datos['imc'] = round($peso_kg / ($talla_m * $talla_m), 1);
    }

    /**
     * Centraliza el mapeo de parámetros para evitar repetirlos en Insert y Update.
     */
    private function obtenerMapaParametros(bool $esActualizacion = false): array {
        $mapa = [
            ':fecha'                  => ['fecha', PDO::PARAM_STR],
            ':peso_kg'                => ['peso_kg', PDO::PARAM_STR],
            ':talla_cm'               => ['talla_cm', PDO::PARAM_STR],
            ':envergadura_cm'         => ['envergadura_cm', PDO::PARAM_STR],
            ':perimetro_abdominal_cm' => ['perimetro_abdominal_cm', PDO::PARAM_STR],
            ':imc'                    => ['imc', PDO::PARAM_STR],
            ':porcentaje_grasa'       => ['porcentaje_grasa', PDO::PARAM_STR],
            ':responsable'            => ['responsable', PDO::PARAM_STR],
        ];

        if ($esActualizacion) {
            $mapa[':id_medicion'] = ['id_medicion', PDO::PARAM_INT];
             $mapa[':motivo_edicion'] = ['motivo_edicion', PDO::PARAM_STR];
        } else {
            // Solo en inserción se asigna el atleta (no se debe cambiar al editar)
            $mapa[':id_atleta'] = ['id_atleta', PDO::PARAM_INT];
        }
        return $mapa;
    }

    /**
     * SRP: Responsabilidad única de evaluar y registrar alertas por pérdida de peso.
     */
    private function gestionarAlertasPeso(int $id_medicion, bool $esActualizacion): void {
        // Desactivar alerta anterior si es actualización
        if ($esActualizacion) {
            $sqlDesact = "UPDATE alertas_biologicas SET activo = 0 WHERE modulo_origen = 'ANTROPOMETRÍA' AND id_registro_origen = :id";
            $this->pdo->prepare($sqlDesact)->execute([':id' => $id_medicion]);
        }

        // Buscar medición anterior
        $sqlAnt = "SELECT peso_kg FROM mediciones_antropometricas 
                   WHERE id_atleta = :id_atleta AND deleted_at IS NULL AND fecha < :fecha
                   ORDER BY fecha DESC LIMIT 1";
        $stmtAnt = $this->pdo->prepare($sqlAnt);
        $stmtAnt->execute([
            ':id_atleta' => $this->datos['id_atleta'],
            ':fecha'     => $this->datos['fecha'] // En insert suele ser "hoy", en update puede variar
        ]);
        $anterior = $stmtAnt->fetch(PDO::FETCH_ASSOC);

        if ($anterior) {
            $pesoNuevo = (float)$this->datos['peso_kg'];
            $pesoViejo = (float)$anterior['peso_kg'];
            $variacion = (($pesoNuevo - $pesoViejo) / $pesoViejo) * 100;

            if (round($variacion, 2) <= -2.0) {
                $prefijo = $esActualizacion ? "Actualización: Pérdida de peso crítica confirmada" : "Pérdida de peso crítica detectada:";
                $mensaje = "{$prefijo} " . round($variacion, 2) . "% respecto a la medición anterior.";
                
                $sqlAlert = "INSERT INTO alertas_biologicas (id_atleta, modulo_origen, id_registro_origen, tipo_alerta, gravedad, mensaje, activo) 
                             VALUES (:id, 'ANTROPOMETRÍA', :id_reg, 'PÉRDIDA_PESO_SEVERA', 3, :mensaje, 1)";
                $stmtAlert = $this->pdo->prepare($sqlAlert);
                $stmtAlert->execute([':id' => $this->datos['id_atleta'], ':id_reg' => $id_medicion, ':mensaje' => $mensaje]);

                $this->alertaGenerada = ['mensaje' => $mensaje, 'id_medicion' => $id_medicion];
            }
        }
    }


    private function insertarMedicionBD(): bool {
        try {
            $this->pdo->beginTransaction();

            $sqlInsert = "INSERT INTO mediciones_antropometricas 
                            (id_atleta, fecha, peso_kg, talla_cm, envergadura_cm, perimetro_abdominal_cm, imc, porcentaje_grasa, responsable) 
                        VALUES 
                            (:id_atleta, :fecha, :peso_kg, :talla_cm, :envergadura_cm, :perimetro_abdominal_cm, :imc, :porcentaje_grasa, :responsable)";
            $stmtIn = $this->pdo->prepare($sqlInsert);
            $this->autoBind($stmtIn, $this->obtenerMapaParametros(false), $this->datos);
            $stmtIn->execute();
            
            $id_medicion = $this->pdo->lastInsertId();

            // Delegamos la validación de alertas
            $this->gestionarAlertasPeso((int)$id_medicion, false);

            $this->pdo->commit();

            // Auditoría (CP-INT-05.16): fila CREATE en bitacora, fuera de la
            // transacción para no ensuciar el rollback de la operación
            $this->registrarAuditoria('CREATE', (int)$id_medicion, null);

            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error transaccional en insertarMedicionBD: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Auditoría de la medición en bitacora (misma BD que la medición).
     * Best-effort: un fallo de auditoría nunca invalida la operación.
     */
    private function registrarAuditoria(string $operacion, int $id_medicion, ?string $valorNuevo): void {
        try {
            $sql = "INSERT INTO bitacora
                        (id_usuario, modulo_afectado, tipo_operacion, id_registro_afectado, campo_modificado, valor_nuevo)
                    VALUES
                        (:id_usuario, 'Módulo Antropometría', :operacion, :id_registro, 'medicion', :valor_nuevo)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([
                ':id_usuario'   => (int)($this->datos['id_usuario'] ?? 0),
                ':operacion'    => $operacion,
                ':id_registro'  => $id_medicion,
                ':valor_nuevo'  => $valorNuevo,
            ]);
        } catch (PDOException $e) {
            error_log("Auditoría Antropometría: " . $e->getMessage());
        }
    }

    private function actualizarMedicionBD(): bool {
        try {
            $this->pdo->beginTransaction();

            // FÍJATE QUE EXCLUIMOS "id_atleta" DEL UPDATE. NUNCA SE DEBE CAMBIAR AL ATLETA.
            $sql = "UPDATE mediciones_antropometricas SET
                        fecha = :fecha, peso_kg = :peso_kg, talla_cm = :talla_cm,
                        envergadura_cm = :envergadura_cm, perimetro_abdominal_cm = :perimetro_abdominal_cm,
                        imc = :imc, porcentaje_grasa = :porcentaje_grasa, responsable = :responsable, motivo_edicion = :motivo_edicion
                    WHERE id_medicion = :id_medicion";
            $stmt = $this->pdo->prepare($sql);
            $this->autoBind($stmt, $this->obtenerMapaParametros(true), $this->datos);
            $stmt->execute();

            // Delegamos la validación de alertas
            $this->gestionarAlertasPeso((int)$this->datos['id_medicion'], true);

            $this->pdo->commit();

            // Auditoría (CP-INT-05.17): fila UPDATE con el motivo de edición
            $this->registrarAuditoria('UPDATE', (int)$this->datos['id_medicion'],
                (string)($this->datos['motivo_edicion'] ?? ''));

            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error en actualizarMedicionBD: " . $e->getMessage());
            return false;
        }
    }


    // --- PUNTO DE ENTRADA PÚBLICO: ANULAR ---
    public function anularMedicion(int $id_medicion, string $motivo): bool {
        if ($id_medicion <= 0 || empty(trim($motivo))) {
            $this->agregarError('anulacion', 'Datos inválidos para anular la medición.');
            return false;
        }
        return $this->ejecutarAnulacionBD($id_medicion, trim($motivo));
    }

    // --- EJECUCIÓN PRIVADA: ANULAR ---
  private function ejecutarAnulacionBD(int $id_medicion, string $motivo): bool {
    try {
        $this->pdo->beginTransaction();
        $sql = "UPDATE mediciones_antropometricas
                SET deleted_at = NOW(), motivo_eliminacion = :motivo
                WHERE id_medicion = :id_medicion
                  AND deleted_at IS NULL";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_medicion' => $id_medicion, ':motivo' => $motivo]);

        if ($stmt->rowCount() === 0) {
            $this->agregarError('anulacion', 'La medición ya está anulada o no existe.');
            $this->pdo->rollBack();
            return false;
        }

        $sqlAlertas = "UPDATE alertas_biologicas SET activo = 0
                       WHERE modulo_origen = 'ANTROPOMETRÍA' AND id_registro_origen = :id";
        $this->pdo->prepare($sqlAlertas)->execute([':id' => $id_medicion]);

        $this->pdo->commit();
        return true;
    } catch (PDOException $e) {
        $this->pdo->rollBack();
        error_log("Error transaccional en ejecutarAnulacionBD: " . $e->getMessage());
        return false;
    }
}

    // --- PUNTO DE ENTRADA PÚBLICO: REACTIVAR ---
    public function reactivarMedicion(int $id_medicion): bool {
        if ($id_medicion <= 0) {
            $this->agregarError('reactivacion', 'ID de medición inválido.');
            return false;
        }
        return $this->ejecutarReactivacionBD($id_medicion);
    }

    // --- EJECUCIÓN PRIVADA: REACTIVAR ---
   private function ejecutarReactivacionBD(int $id_medicion): bool {
    try {
        $this->pdo->beginTransaction();

        // Blindaje: WHERE solo afecta si está en papelera
        $sql = "UPDATE mediciones_antropometricas
                SET deleted_at = NULL, motivo_eliminacion = NULL
                WHERE id_medicion = :id_medicion
                  AND deleted_at IS NOT NULL";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id_medicion' => $id_medicion]);

        // BLINDAJE: si no cambió ninguna fila → ya estaba activa o no existe
        if ($stmt->rowCount() === 0) {
            $this->agregarError('reactivacion', 'La medición ya está activa o no existe.');
            $this->pdo->rollBack();
            return false;
        }

        $sqlAlertas = "UPDATE alertas_biologicas SET activo = 1
                       WHERE modulo_origen = 'ANTROPOMETRÍA' AND id_registro_origen = :id";
        $this->pdo->prepare($sqlAlertas)->execute([':id' => $id_medicion]);

        $this->pdo->commit();
        return true;
    } catch (PDOException $e) {
        $this->pdo->rollBack();
        error_log("Error transaccional en ejecutarReactivacionBD: " . $e->getMessage());
        return false;
    }
}

  

/* private function insertarMedicionBD(): bool {
        try {
            $this->pdo->beginTransaction();

            $sqlAnt = "SELECT peso_kg FROM mediciones_antropometricas 
                       WHERE id_atleta = :id_atleta AND deleted_at IS NULL
                       ORDER BY fecha DESC LIMIT 1";
            $stmtAnt = $this->pdo->prepare($sqlAnt);
            $stmtAnt->execute([':id_atleta' => $this->datos['id_atleta']]);
            $anterior = $stmtAnt->fetch(PDO::FETCH_ASSOC);

            $sqlInsert = "INSERT INTO mediciones_antropometricas 
                            (id_atleta, fecha, peso_kg, talla_cm, envergadura_cm, 
                             perimetro_abdominal_cm, imc, porcentaje_grasa, responsable) 
                        VALUES 
                            (:id_atleta, :fecha, :peso_kg, :talla_cm, :envergadura_cm,
                             :perimetro_abdominal_cm, :imc, :porcentaje_grasa, :responsable)";
            $stmtIn = $this->pdo->prepare($sqlInsert);
            $mapa = [
                ':id_atleta'              => ['id_atleta', PDO::PARAM_INT],
                ':fecha'                  => ['fecha', PDO::PARAM_STR],
                ':peso_kg'                => ['peso_kg', PDO::PARAM_STR],
                ':talla_cm'               => ['talla_cm', PDO::PARAM_STR],
                ':envergadura_cm'         => ['envergadura_cm', PDO::PARAM_STR],
                ':perimetro_abdominal_cm' => ['perimetro_abdominal_cm', PDO::PARAM_STR],
                ':imc'                    => ['imc', PDO::PARAM_STR],
                ':porcentaje_grasa'       => ['porcentaje_grasa', PDO::PARAM_STR],
                ':responsable'            => ['responsable', PDO::PARAM_STR],
            ];
            $this->autoBind($stmtIn, $mapa, $this->datos);
            $stmtIn->execute();
            
            $id_medicion = $this->pdo->lastInsertId();

            if ($anterior) {
                $pesoNuevo = (float)$this->datos['peso_kg'];
                $pesoViejo = (float)$anterior['peso_kg'];
                $variacion = (($pesoNuevo - $pesoViejo) / $pesoViejo) * 100;

                if ($variacion <= -2.0) {
                    $mensaje = "Pérdida de peso crítica detectada: " . round($variacion, 2) . "% respecto a la medición anterior.";
                    
                    $sqlAlert = "INSERT INTO alertas_biologicas 
                                 (id_atleta, modulo_origen, id_registro_origen, tipo_alerta, gravedad, mensaje, activo) 
                                 VALUES (:id, 'ANTROPOMETRÍA', :id_reg, 'PÉRDIDA_PESO_SEVERA', 3, :mensaje, 1)";
                    $stmtAlert = $this->pdo->prepare($sqlAlert);
                    $stmtAlert->execute([
                        ':id'      => $this->datos['id_atleta'],
                        ':id_reg'  => $id_medicion,
                        ':mensaje' => $mensaje
                    ]);

                    $this->alertaGenerada = [
                        'mensaje' => $mensaje,
                        'id_medicion' => $id_medicion
                    ];
                }
            }

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error transaccional en insertarMedicionBD: " . $e->getMessage());
            return false;
        }
    }



    private function actualizarMedicionBD(): bool {
        try {
            $this->pdo->beginTransaction();

            $sql = "UPDATE mediciones_antropometricas SET
                        fecha = :fecha,
                        peso_kg = :peso_kg,
                        talla_cm = :talla_cm,
                        envergadura_cm = :envergadura_cm,
                        perimetro_abdominal_cm = :perimetro_abdominal_cm,
                        imc = :imc, 
                        porcentaje_grasa = :porcentaje_grasa, 
                        responsable = :responsable
                    WHERE id_medicion = :id_medicion";
            $stmt = $this->pdo->prepare($sql);
            
            $mapa = [
                ':fecha' => ['fecha', PDO::PARAM_STR],
                ':peso_kg' => ['peso_kg', PDO::PARAM_STR],
                ':talla_cm' => ['talla_cm', PDO::PARAM_STR], 
                ':envergadura_cm' => ['envergadura_cm', PDO::PARAM_STR],
                ':perimetro_abdominal_cm' => ['perimetro_abdominal_cm', PDO::PARAM_STR], 
                ':imc' => ['imc', PDO::PARAM_STR],
                ':porcentaje_grasa' => ['porcentaje_grasa', PDO::PARAM_STR], 
                ':responsable' => ['responsable', PDO::PARAM_STR],
                ':id_medicion' => ['id_medicion', PDO::PARAM_INT]
            ];
            $this->autoBind($stmt, $mapa, $this->datos);
            $stmt->execute();

            $sqlDesact = "UPDATE alertas_biologicas SET activo = 0 
                          WHERE modulo_origen = 'ANTROPOMETRÍA' AND id_registro_origen = :id";
            $stmtDesact = $this->pdo->prepare($sqlDesact);
            $stmtDesact->execute([':id' => $this->datos['id_medicion']]);

            $sqlAnt = "SELECT peso_kg FROM mediciones_antropometricas 
                       WHERE id_atleta = :id_atleta AND fecha < :fecha AND deleted_at IS NULL
                       ORDER BY fecha DESC LIMIT 1";
            $stmtAnt = $this->pdo->prepare($sqlAnt);
            $stmtAnt->execute([
                ':id_atleta' => $this->datos['id_atleta'],
                ':fecha' => $this->datos['fecha']
            ]);
            $anterior = $stmtAnt->fetch(PDO::FETCH_ASSOC);

            if ($anterior) {
                $pesoNuevo = (float)$this->datos['peso_kg'];
                $pesoViejo = (float)$anterior['peso_kg'];
                $variacion = (($pesoNuevo - $pesoViejo) / $pesoViejo) * 100;

                if ($variacion <= -2.0) {
                    $mensaje = "Actualización: Pérdida de peso crítica confirmada (" . round($variacion, 2) . "%).";
                    
                    $sqlAlert = "INSERT INTO alertas_biologicas 
                                 (id_atleta, modulo_origen, id_registro_origen, tipo_alerta, gravedad, mensaje, activo) 
                                 VALUES (:id, 'ANTROPOMETRÍA', :id_reg, 'PÉRDIDA_PESO_SEVERA', 3, :mensaje, 1)";
                    $stmtAlert = $this->pdo->prepare($sqlAlert);
                    $stmtAlert->execute([
                        ':id' => $this->datos['id_atleta'],
                        ':id_reg' => $this->datos['id_medicion'],
                        ':mensaje' => $mensaje
                    ]);

                    $this->alertaGenerada = ['mensaje' => $mensaje, 'id_medicion' => $this->datos['id_medicion']];
                }
            }

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log("Error en actualizarMedicionBD: " . $e->getMessage());
            return false;
        }
    } */

   
  
   
    private function ejecutarConsultaDetalle(): ?array {
        try {
            $sqlBase = "SELECT m.*, CONCAT(a.nombres, ' ', a.apellidos) AS nombre_atleta, a.cedula
                        FROM mediciones_antropometricas m
                        INNER JOIN atletas a ON m.id_atleta = a.id_atleta
                        WHERE m.id_medicion = :id_medicion";
            
            $stmtBase = $this->pdo->prepare($sqlBase);
            $stmtBase->bindValue(':id_medicion', $this->datos['id_medicion'], PDO::PARAM_INT);
            $stmtBase->execute();
            $medicion = $stmtBase->fetch(PDO::FETCH_ASSOC);

            if (!$medicion) return null;

            $sqlHistorial = "SELECT fecha, peso_kg, talla_cm, imc, porcentaje_grasa
                             FROM mediciones_antropometricas
                             WHERE id_atleta = :id_atleta
                             ORDER BY fecha ASC";
            
            $stmtHistorial = $this->pdo->prepare($sqlHistorial);
            $stmtHistorial->bindValue(':id_atleta', (int)$medicion['id_atleta'], PDO::PARAM_INT);
            $stmtHistorial->execute();

            $medicion['historial_evolucion'] = $stmtHistorial->fetchAll(PDO::FETCH_ASSOC);
            return $medicion;
        } catch (PDOException $e) {
            error_log("Error en ejecutarConsultaDetalle: " . $e->getMessage());
            return null;
        }
    }




    private function ejecutarConsultaDashboard(int $id_atleta = 0, int $id_usuario = 0, string $rol = ''): array {
    try {
        $sql = "SELECT a.id_atleta, a.nombres, a.apellidos, a.cedula,
                       c.nombre AS categoria,
                       m.id_medicion,
                       m.fecha AS ultima_fecha,
                       m.peso_kg AS peso, 
                       m.talla_cm AS talla, 
                       m.imc, m.porcentaje_grasa, m.responsable,
                       m.deleted_at,
                       DATEDIFF(CURRENT_DATE, m.fecha) AS dias_sin_evaluacion
                FROM atletas a
                LEFT JOIN categorias_feveda c ON a.id_categoria = c.id_categoria
                LEFT JOIN mediciones_antropometricas m
                    ON m.id_atleta = a.id_atleta
                    AND m.fecha = (
                        SELECT MAX(fecha)
                        FROM mediciones_antropometricas
                        WHERE id_atleta = a.id_atleta
                        AND deleted_at IS NULL
                    )
                    AND m.deleted_at IS NULL
                WHERE a.estado = 'Activo'";

        if ($id_atleta > 0) {
            $sql .= " AND a.id_atleta = :id_atleta";
        }

        if (strpos($rol, 'Atleta') !== false) {
            $sql .= " AND a.id_usuario = :id_usuario_seguridad";
        } elseif (strpos($rol, 'Representante') !== false) {
            $sql .= " AND a.id_atleta IN (
                          SELECT ar.id_atleta 
                          FROM atleta_representante ar 
                          JOIN representantes r ON ar.id_representante = r.id_representante 
                          WHERE r.id_usuario = :id_usuario_seguridad
                      )";
        }

        $sql .= " ORDER BY dias_sin_evaluacion DESC, a.nombres ASC";

        $stmt = $this->pdo->prepare($sql);
        
        if ($id_atleta > 0) {
            $stmt->bindValue(':id_atleta', $id_atleta, PDO::PARAM_INT);
        }
        if (strpos($rol, 'Atleta') !== false || strpos($rol, 'Representante') !== false) {
            $stmt->bindValue(':id_usuario_seguridad', $id_usuario, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en ejecutarConsultaDashboard: " . $e->getMessage());
        return [];
    }
}

/* 
public function anularMedicion(int $id_medicion, string $motivo): bool {
        try {
            $this->pdo->beginTransaction();
            $sql = "UPDATE mediciones_antropometricas SET deleted_at = NOW(), motivo_eliminacion = :motivo WHERE id_medicion = :id_medicion";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id_medicion' => $id_medicion, ':motivo' => $motivo]);

            $sqlAlertas = "UPDATE alertas_biologicas SET activo = 0 WHERE modulo_origen = 'ANTROPOMETRÍA' AND id_registro_origen = :id";
            $this->pdo->prepare($sqlAlertas)->execute([':id' => $id_medicion]);

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    }

    public function reactivarMedicion(int $id_medicion): bool {
        try {
            $this->pdo->beginTransaction();
            $sql = "UPDATE mediciones_antropometricas SET deleted_at = NULL, motivo_eliminacion = NULL WHERE id_medicion = :id_medicion";
            $this->pdo->prepare($sql)->execute([':id_medicion' => $id_medicion]);

            $sqlAlertas = "UPDATE alertas_biologicas SET activo = 1 WHERE modulo_origen = 'ANTROPOMETRÍA' AND id_registro_origen = :id";
            $this->pdo->prepare($sqlAlertas)->execute([':id' => $id_medicion]);

            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            return false;
        }
    } */


public function listarMediciones(int $id_atleta = 0, string $fecha_inicio = '', string $fecha_fin = '', string $modo = 'activos'): array {
    $this->datos['filtro_id_atleta'] = $id_atleta > 0 ? $id_atleta : 0;
    $this->datos['filtro_fecha_inicio'] = $fecha_inicio;
    $this->datos['filtro_fecha_fin'] = $fecha_fin;
    $this->datos['filtro_modo'] = $modo; // 'activos' o 'papelera'
    return $this->ejecutarConsultaListadoConPapelera();
}

private function ejecutarConsultaListadoConPapelera(): array {
    try {
        $sql = "SELECT m.id_medicion, m.fecha, m.peso_kg, m.talla_cm,
                       m.envergadura_cm, m.perimetro_abdominal_cm, 
                       m.imc, m.porcentaje_grasa, m.responsable,
                       m.deleted_at, m.motivo_eliminacion,
                       CONCAT(a.nombres, ' ', a.apellidos) AS nombre_atleta, 
                       a.cedula, a.id_atleta
                FROM mediciones_antropometricas m
                INNER JOIN atletas a ON m.id_atleta = a.id_atleta
                WHERE 1=1";

        if ($this->datos['filtro_modo'] === 'activos') {
            $sql .= " AND m.deleted_at IS NULL";
        } else {
            $sql .= " AND m.deleted_at IS NOT NULL";
        }

        if ($this->datos['filtro_id_atleta'] > 0) {
            $sql .= " AND m.id_atleta = :id_atleta";
        }
        if ($this->datos['filtro_fecha_inicio'] !== '') {
            $sql .= " AND m.fecha >= :fecha_inicio";
        }
        if ($this->datos['filtro_fecha_fin'] !== '') {
            $sql .= " AND m.fecha <= :fecha_fin";
        }
        $sql .= " ORDER BY m.fecha DESC";

        $stmt = $this->pdo->prepare($sql);

        if ($this->datos['filtro_id_atleta'] > 0) {
            $stmt->bindValue(':id_atleta', $this->datos['filtro_id_atleta'], PDO::PARAM_INT);
        }
        if ($this->datos['filtro_fecha_inicio'] !== '') {
            $stmt->bindValue(':fecha_inicio', $this->datos['filtro_fecha_inicio'], PDO::PARAM_STR);
        }
        if ($this->datos['filtro_fecha_fin'] !== '') {
            $stmt->bindValue(':fecha_fin', $this->datos['filtro_fecha_fin'], PDO::PARAM_STR);
        }

        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en ejecutarConsultaListadoConPapelera: " . $e->getMessage());
        return [];
    }
}


public function obtenerKPIs(): array {
    try {
        $sqlPendientes = "SELECT COUNT(*) as total 
                          FROM atletas a
                          LEFT JOIN (
                              SELECT id_atleta, MAX(fecha) as ultima_fecha
                              FROM mediciones_antropometricas
                              WHERE deleted_at IS NULL
                              GROUP BY id_atleta
                          ) m ON a.id_atleta = m.id_atleta
                          WHERE a.estado = 'Activo'
                          AND (m.ultima_fecha IS NULL OR DATEDIFF(CURDATE(), m.ultima_fecha) > 84)";
        $stmt = $this->pdo->prepare($sqlPendientes);
        $stmt->execute();
        $pendientes = (int)$stmt->fetchColumn();

        $sqlImc = "SELECT AVG(m.imc) as promedio
                   FROM atletas a
                   LEFT JOIN (
                       SELECT id_atleta, imc, fecha
                       FROM mediciones_antropometricas
                       WHERE deleted_at IS NULL
                       ORDER BY fecha DESC
                   ) m ON a.id_atleta = m.id_atleta
                   WHERE a.estado = 'Activo'";
        $stmt = $this->pdo->prepare($sqlImc);
        $stmt->execute();
        $imc_promedio = (float)$stmt->fetchColumn() ?? null;

        $sqlMes = "SELECT COUNT(*) as total 
                   FROM mediciones_antropometricas
                   WHERE deleted_at IS NULL
                   AND fecha >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
        $stmt = $this->pdo->prepare($sqlMes);
        $stmt->execute();
        $mediciones_mes = (int)$stmt->fetchColumn();

        $sqlCobertura = "SELECT 
                            COUNT(*) as total_activos,
                            SUM(CASE WHEN m.ultima_fecha IS NOT NULL AND DATEDIFF(CURDATE(), m.ultima_fecha) <= 90 THEN 1 ELSE 0 END) as medidos
                         FROM atletas a
                         LEFT JOIN (
                             SELECT id_atleta, MAX(fecha) as ultima_fecha
                             FROM mediciones_antropometricas
                             WHERE deleted_at IS NULL
                             GROUP BY id_atleta
                         ) m ON a.id_atleta = m.id_atleta
                         WHERE a.estado = 'Activo'";
        $stmt = $this->pdo->prepare($sqlCobertura);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)$row['total_activos'];
        $medidos = (int)$row['medidos'];
        $cobertura = $total > 0 ? round(($medidos / $total) * 100, 1) : 0;

        return [
            'pendientes' => $pendientes,
            'imc_promedio' => $imc_promedio,
            'mediciones_mes' => $mediciones_mes,
            'cobertura' => $cobertura
        ];
    } catch (PDOException $e) {
        error_log("Error en obtenerKPIs: " . $e->getMessage());
        return ['pendientes' => 0, 'imc_promedio' => null, 'mediciones_mes' => 0, 'cobertura' => 0];
    }
}


public function listarAlertas(): array {
    try {
        $sql = "SELECT a.id_atleta, a.nombres, a.apellidos, c.nombre AS categoria,
                       MAX(m.fecha) AS ultima_fecha,
                       DATEDIFF(CURDATE(), MAX(m.fecha)) AS dias_sin_evaluacion
                FROM atletas a
                LEFT JOIN categorias_feveda c ON a.id_categoria = c.id_categoria
                LEFT JOIN mediciones_antropometricas m ON a.id_atleta = m.id_atleta AND m.deleted_at IS NULL
                WHERE a.estado = 'Activo'
                GROUP BY a.id_atleta
                HAVING dias_sin_evaluacion > 84 OR MAX(m.fecha) IS NULL
                ORDER BY dias_sin_evaluacion DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en listarAlertas: " . $e->getMessage());
        return [];
    }
}


public function obtenerAlertasActivas(): array {
    try {
        $sql = "SELECT ab.*, a.nombres, a.apellidos 
                FROM alertas_biologicas ab
                INNER JOIN atletas a ON ab.id_atleta = a.id_atleta
                WHERE ab.modulo_origen = 'ANTROPOMETRÍA' 
                  AND ab.activo = TRUE 
                ORDER BY ab.gravedad DESC, ab.fecha_creacion DESC 
                LIMIT 5"; 
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error en obtenerAlertasActivas: " . $e->getMessage());
        return [];
    }
}

  private function ejecutarConsultaListado(): array {
        try {
            $sql = "SELECT m.id_medicion, m.fecha, m.peso_kg, m.talla_cm,
                           m.envergadura_cm, m.perimetro_abdominal_cm, 
                           m.imc, m.porcentaje_grasa, m.responsable,
                           CONCAT(a.nombres, ' ', a.apellidos) AS nombre_atleta, a.cedula
                    FROM mediciones_antropometricas m
                    INNER JOIN atletas a ON m.id_atleta = a.id_atleta
                    WHERE 1 = 1";

            if ($this->datos['filtro_id_atleta'] > 0) {
                $sql .= " AND m.id_atleta = :id_atleta";
            }
            if ($this->datos['filtro_fecha_inicio'] !== '') {
                $sql .= " AND m.fecha >= :fecha_inicio";
            }
            if ($this->datos['filtro_fecha_fin'] !== '') {
                $sql .= " AND m.fecha <= :fecha_fin";
            }
            $sql .= " ORDER BY m.fecha DESC";

            $stmt = $this->pdo->prepare($sql);

            if ($this->datos['filtro_id_atleta'] > 0) {
                $stmt->bindValue(':id_atleta', $this->datos['filtro_id_atleta'], PDO::PARAM_INT);
            }
            if ($this->datos['filtro_fecha_inicio'] !== '') {
                $stmt->bindValue(':fecha_inicio', $this->datos['filtro_fecha_inicio'], PDO::PARAM_STR);
            }
            if ($this->datos['filtro_fecha_fin'] !== '') {
                $stmt->bindValue(':fecha_fin', $this->datos['filtro_fecha_fin'], PDO::PARAM_STR);
            }

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error en ejecutarConsultaListado: " . $e->getMessage());
            return [];
        }
    }




}

