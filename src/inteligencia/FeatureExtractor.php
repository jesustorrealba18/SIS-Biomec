<?php

namespace GrupoProyecto\SisBiomec\inteligencia;

use PDO;
use PDOException;
use GrupoProyecto\SisBiomec\modelo\Conexion;

/**
 * FeatureExtractor del Sistema Experto.
 *
 * Construye el payload de features normalizadas por atleta (contrato del
 * microservicio) a partir de las tablas operativas de sis_natacion.
 * Todas las ventanas de tiempo son parametrizables ($fechaRef) para
 * permitir backfill historico.
 *
 * Features no extraidas aun (documentadas, llegan como null y las reglas
 * que las usan simplemente no disparan): mejora_marca_fase,
 * desviacion_marca_control.
 */
class FeatureExtractor extends Conexion {

    /**
     * Facts de un atleta hasta la fecha de referencia (por defecto hoy).
     * @return array payload compatible con FactsAtleta del microservicio.
     */
    public function obtenerFacts(int $idAtleta, ?string $fechaRef = null): array {
        $ref = $fechaRef ?? date('Y-m-d');

        $rpe3        = $this->promedioColumna('rpe', 3, $idAtleta, $ref);
        $sueno3      = $this->promedioColumna('horas_sueno', 3, $idAtleta, $ref);
        $srpeSemana  = $this->sumaSrpe(7, $idAtleta, $ref);
        $srpe28      = $this->sumaSrpe(28, $idAtleta, $ref);

        $acwr = null;
        if ($srpeSemana !== null && $srpe28 !== null && $srpe28 > 0) {
            $agudo   = $srpeSemana / 7.0;
            $cronico = $srpe28 / 28.0;
            if ($cronico > 0) {
                $acwr = round($agudo / $cronico, 2);
            }
        }

        $info = $this->infoAtleta($idAtleta);

        return [
            'id_atleta'                  => $idAtleta,
            'nombre'                     => $info['nombre'] ?? ('Atleta ' . $idAtleta),
            'categoria'                  => $info['categoria'],

            'acwr'                       => $acwr,
            'rpe_promedio_3'             => $rpe3 !== null ? round($rpe3, 2) : null,
            'srpe_promedio_semanal'      => $srpeSemana,
            'horas_sueno_promedio'       => $sueno3 !== null ? round($sueno3, 2) : null,
            'lesion_activa'              => $this->tieneLesionActiva($idAtleta, $ref),
            'sesiones_consecutivas'      => $this->sesionesConsecutivas($idAtleta, $ref),

            'fase_actual'                => $this->faseActual($idAtleta, $ref),
            'mejora_marca_fase'          => null,
            'desviacion_marca_control'   => null,

            'crecimiento_estatura_6m'    => $this->crecimientoEstatura($idAtleta, $ref),
            'variacion_peso_30d'         => $this->variacionPeso($idAtleta, $ref),

            'desviacion_volumen'         => null,
            'sesiones_desviacion'        => null,
            'inasistencias_consecutivas' => null,
            'inasistencias_justificadas' => null,
            'dias_para_competencia'      => null,
        ];
    }

    /**
     * Facts completos para un lote de atletas (agrupa las consultas por
     * tabla en lugar de por atleta).
     */
    public function obtenerFactsBatch(array $idsAtletas, ?string $fechaRef = null): array {
        $ref = $fechaRef ?? date('Y-m-d');
        $ids = array_values(array_unique(array_map('intval', $idsAtletas)));
        if (empty($ids)) {
            return [];
        }

        $marcadores = implode(',', array_fill(0, count($ids), '?'));
        $factsPorAtleta = [];
        foreach ($ids as $id) {
            $factsPorAtleta[$id] = $this->plantillaFacts($id);
        }

        // --- Contexto de atletas -----------------------------------
        $sql = "SELECT a.id_atleta,
                       CONCAT(a.nombres, ' ', a.apellidos) AS nombre,
                       c.nombre AS categoria
                FROM atletas a
                LEFT JOIN categorias_feveda c ON c.id_categoria = a.id_categoria
                WHERE a.id_atleta IN ($marcadores)";
        $this->llenarSimple($sql, $ids, $factsPorAtleta, function (array &$destino, array $fila) {
            $destino['nombre']    = $fila['nombre'];
            $destino['categoria'] = $fila['categoria'];
        });

        // --- RPE / sueno (3 dias) ----------------------------------
        $sql = "SELECT id_atleta,
                       AVG(rpe) AS rpe_prom,
                       AVG(horas_sueno) AS sueno_prom
                FROM registro_rpe
                WHERE deleted_at IS NULL
                  AND fecha > DATE_SUB(?, INTERVAL 3 DAY)
                  AND fecha <= ?
                  AND id_atleta IN ($marcadores)
                GROUP BY id_atleta";
        $this->llenarSimple($sql, array_merge([$ref, $ref], $ids), $factsPorAtleta, function (array &$destino, array $fila) {
            if ($fila['rpe_prom'] !== null) {
                $destino['rpe_promedio_3'] = round((float)$fila['rpe_prom'], 2);
            }
            if ($fila['sueno_prom'] !== null) {
                $destino['horas_sueno_promedio'] = round((float)$fila['sueno_prom'], 2);
            }
        });

        // --- sRPE 7 y 28 dias (ACWR) --------------------------------
        $sql = "SELECT id_atleta,
                       SUM(CASE WHEN fecha > DATE_SUB(?, INTERVAL 7 DAY) THEN srpe ELSE 0 END) AS srpe7,
                       SUM(srpe) AS srpe28
                FROM registro_rpe
                WHERE deleted_at IS NULL
                  AND fecha > DATE_SUB(?, INTERVAL 28 DAY)
                  AND fecha <= ?
                  AND id_atleta IN ($marcadores)
                GROUP BY id_atleta";
        $this->llenarSimple($sql, array_merge([$ref, $ref, $ref], $ids), $factsPorAtleta, function (array &$destino, array $fila) {
            $srpe7 = $fila['srpe7'] !== null ? (int)$fila['srpe7'] : null;
            $srpe28 = $fila['srpe28'] !== null ? (int)$fila['srpe28'] : null;
            if ($srpe7 !== null) {
                $destino['srpe_promedio_semanal'] = $srpe7;
            }
            if ($srpe7 !== null && $srpe28 !== null && $srpe28 > 0) {
                $cronico = $srpe28 / 28.0;
                if ($cronico > 0) {
                    $destino['acwr'] = round(($srpe7 / 7.0) / $cronico, 2);
                }
            }
        });

        // --- Lesiones activas ---------------------------------------
        $sql = "SELECT id_atleta, COUNT(*) AS n
                FROM lesiones
                WHERE activo = 1
                  AND estado IN ('Activa','EnRehabilitacion','Cronica')
                  AND fecha_inicio <= ?
                  AND id_atleta IN ($marcadores)
                GROUP BY id_atleta";
        $this->llenarSimple($sql, array_merge([$ref], $ids), $factsPorAtleta, function (array &$destino, array $fila) {
            $destino['lesion_activa'] = ((int)$fila['n']) > 0;
        });

        // --- Sesiones consecutivas (dias con RPE sin huecos) --------
        $sql = "SELECT id_atleta, fecha
                FROM registro_rpe
                WHERE deleted_at IS NULL
                  AND fecha <= ?
                  AND fecha > DATE_SUB(?, INTERVAL 40 DAY)
                  AND id_atleta IN ($marcadores)
                GROUP BY id_atleta, fecha
                ORDER BY id_atleta, fecha DESC";
        $this->llenarAgrupado($sql, array_merge([$ref, $ref], $ids), $factsPorAtleta,
            function (array $fechas) use ($ref): int {
                return $this->contarConsecutivosHasta($fechas, $ref);
            },
            'sesiones_consecutivas'
        );

        // --- Asistencias (ultimas 10 por atleta) --------------------
        $sql = "SELECT a.id_atleta, a.fecha, a.estado
                FROM asistencia a
                JOIN (SELECT id_atleta, MAX(fecha) AS ultima FROM asistencia WHERE id_atleta IN ($marcadores) GROUP BY id_atleta) u
                  ON u.id_atleta = a.id_atleta
                WHERE a.fecha > DATE_SUB(u.ultima, INTERVAL 10 DAY)
                  AND a.fecha <= ?
                ORDER BY a.id_atleta, a.fecha DESC";
        $this->llenarAgrupado($sql, array_merge($ids, [$ref]), $factsPorAtleta,
            function (array $filas): array {
                $consecutivas = 0;
                $justificadas = false;
                foreach ($filas as $f) { // ordenada DESC (mas reciente primero)
                    if ($f['estado'] === 'Ausente') {
                        $consecutivas++;
                        continue;
                    }
                    if ($f['estado'] === 'Justificado') {
                        $justificadas = true;
                        continue;
                    }
                    break;
                }
                return ['inasistencias_consecutivas' => $consecutivas, 'inasistencias_justificadas' => $justificadas];
            }
        );

        // --- Competencia proxima inscrita ---------------------------
        $sql = "SELECT ei.id_atleta, MIN(DATEDIFF(e.fecha_inicio, ?)) AS dias
                FROM evento_inscripcion ei
                JOIN eventos e ON e.id_evento = ei.id_evento
                WHERE e.fecha_inicio >= ?
                  AND e.estado <> 'Cancelada'
                  AND ei.id_atleta IN ($marcadores)
                GROUP BY ei.id_atleta";
        $this->llenarSimple($sql, array_merge([$ref, $ref], $ids), $factsPorAtleta, function (array &$destino, array $fila) {
            if ($fila['dias'] !== null) {
                $destino['dias_para_competencia'] = (int)$fila['dias'];
            }
        });

        // --- Antropometria: estiron y peso ---------------------------
        $sql = "SELECT m.id_atleta, m.fecha, m.peso_kg, m.talla_cm
                FROM mediciones_antropometricas m
                WHERE m.deleted_at IS NULL
                  AND m.fecha <= ?
                  AND m.id_atleta IN ($marcadores)
                ORDER BY m.id_atleta, m.fecha DESC";
        $this->llenarAgrupado($sql, array_merge([$ref], $ids), $factsPorAtleta,
            function (array $filas): array {
                $salida = ['crecimiento_estatura_6m' => null, 'variacion_peso_30d' => null];
                if (empty($filas)) {
                    return $salida;
                }
                $reciente = $filas[0];
                foreach ($filas as $f) {
                    $dias = (strtotime($reciente['fecha']) - strtotime($f['fecha'])) / 86400;
                    if ($reciente['talla_cm'] !== null && $f['talla_cm'] !== null && $dias >= 150) {
                        $salida['crecimiento_estatura_6m'] = round((float)$reciente['talla_cm'] - (float)$f['talla_cm'], 1);
                        break;
                    }
                }
                foreach ($filas as $f) {
                    $dias = (strtotime($reciente['fecha']) - strtotime($f['fecha'])) / 86400;
                    if ($reciente['peso_kg'] !== null && $f['peso_kg'] !== null && (float)$f['peso_kg'] > 0 && $dias >= 20 && $dias <= 60) {
                        $salida['variacion_peso_30d'] = round(((float)$reciente['peso_kg'] - (float)$f['peso_kg']) / (float)$f['peso_kg'] * 100, 1);
                        break;
                    }
                }
                return $salida;
            }
        );

        return array_values($factsPorAtleta);
    }

    // =================================================================
    // Helpers privados
    // =================================================================

    private function plantillaFacts(int $id): array {
        return [
            'id_atleta' => $id, 'nombre' => "Atleta $id", 'categoria' => null,
            'acwr' => null, 'rpe_promedio_3' => null, 'srpe_promedio_semanal' => null,
            'horas_sueno_promedio' => null,
            // Ausencia de registros = condicion verificada como negativa
            'lesion_activa' => false,
            'sesiones_consecutivas' => null,
            'fase_actual' => null, 'mejora_marca_fase' => null, 'desviacion_marca_control' => null,
            'crecimiento_estatura_6m' => null, 'variacion_peso_30d' => null,
            'desviacion_volumen' => null, 'sesiones_desviacion' => null,
            'inasistencias_consecutivas' => 0,
            'inasistencias_justificadas' => false,
            'dias_para_competencia' => null,
        ];
    }

    private function llenarSimple(string $sql, array $params, array &$facts, callable $aplicar): void {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $id = (int)$fila['id_atleta'];
                if (isset($facts[$id])) {
                    $aplicar($facts[$id], $fila);
                }
            }
        } catch (PDOException $e) {
            error_log('FeatureExtractor::llenarSimple: ' . $e->getMessage());
        }
    }

    /**
     * Agrupa filas por id_atleta y aplica el resultado del callback.
     * Si el callback devuelve array, fusiona claves => valor en los facts.
     */
    private function llenarAgrupado(string $sql, array $params, array &$facts, callable $calcular, ?string $claveEscalar = null): void {
        try {
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $porAtleta = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $fila) {
                $porAtleta[(int)$fila['id_atleta']][] = $fila;
            }
            foreach ($porAtleta as $id => $filas) {
                if (!isset($facts[$id])) {
                    continue;
                }
                $res = $calcular($filas);
                if (is_array($res)) {
                    foreach ($res as $k => $v) {
                        $facts[$id][$k] = $v;
                    }
                } elseif ($claveEscalar !== null) {
                    $facts[$id][$claveEscalar] = $res;
                }
            }
        } catch (PDOException $e) {
            error_log('FeatureExtractor::llenarAgrupado: ' . $e->getMessage());
        }
    }

    private function contarConsecutivosHasta(array $fechasDesc, string $ref): int {
        // $fechasDesc: fechas DISTINCT ordenadas DESC que ya incluyen la mas reciente <= ref
        $limite = date('Y-m-d', strtotime($ref));
        $esperada = null;
        $racha = 0;
        foreach ($fechasDesc as $f) {
            $fecha = $f['fecha'] ?? $f;
            if ($esperada === null) {
                if ($fecha !== $limite && $fecha !== date('Y-m-d', strtotime("$limite -1 day"))) {
                    return 0; // la ultima sesion es muy antigua
                }
                $esperada = $fecha;
                $racha = 1;
                continue;
            }
            $anteriorEsperada = date('Y-m-d', strtotime("$esperada -1 day"));
            if ($fecha === $anteriorEsperada) {
                $racha++;
                $esperada = $fecha;
            } else {
                break;
            }
        }
        return $racha;
    }

    // ------- consultas individuales (usadas por obtenerFacts) -------

    private function infoAtleta(int $idAtleta): ?array {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT CONCAT(a.nombres, ' ', a.apellidos) AS nombre, c.nombre AS categoria
                 FROM atletas a LEFT JOIN categorias_feveda c ON c.id_categoria = a.id_categoria
                 WHERE a.id_atleta = ?"
            );
            $stmt->execute([$idAtleta]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::infoAtleta: ' . $e->getMessage());
            return null;
        }
    }

    private function promedioColumna(string $columna, int $dias, int $idAtleta, string $ref): ?float {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT AVG($columna) AS prom FROM registro_rpe
                 WHERE id_atleta = ? AND deleted_at IS NULL AND $columna IS NOT NULL
                   AND fecha > DATE_SUB(?, INTERVAL ? DAY) AND fecha <= ?"
            );
            $stmt->execute([$idAtleta, $ref, $dias, $ref]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res && $res['prom'] !== null ? (float)$res['prom'] : null;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::promedioColumna: ' . $e->getMessage());
            return null;
        }
    }

    private function sumaSrpe(int $dias, int $idAtleta, string $ref): ?int {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT SUM(srpe) AS total FROM registro_rpe
                 WHERE id_atleta = ? AND deleted_at IS NULL
                   AND fecha > DATE_SUB(?, INTERVAL ? DAY) AND fecha <= ?"
            );
            $stmt->execute([$idAtleta, $ref, $dias, $ref]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res && $res['total'] !== null ? (int)$res['total'] : null;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::sumaSrpe: ' . $e->getMessage());
            return null;
        }
    }

    private function tieneLesionActiva(int $idAtleta, string $ref): ?bool {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT COUNT(*) AS n FROM lesiones
                 WHERE id_atleta = ? AND activo = 1
                   AND estado IN ('Activa','EnRehabilitacion','Cronica')
                   AND fecha_inicio <= ?"
            );
            $stmt->execute([$idAtleta, $ref]);
            $res = $stmt->fetch(PDO::FETCH_ASSOC);
            return $res && ((int)$res['n']) > 0;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::tieneLesionActiva: ' . $e->getMessage());
            return null;
        }
    }

    private function sesionesConsecutivas(int $idAtleta, string $ref): ?int {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT DISTINCT fecha FROM registro_rpe
                 WHERE id_atleta = ? AND deleted_at IS NULL
                   AND fecha <= ? AND fecha > DATE_SUB(?, INTERVAL 40 DAY)
                 ORDER BY fecha DESC LIMIT 40"
            );
            $stmt->execute([$idAtleta, $ref, $ref]);
            return $this->contarConsecutivosHasta($stmt->fetchAll(PDO::FETCH_COLUMN), $ref);
        } catch (PDOException $e) {
            error_log('FeatureExtractor::sesionesConsecutivas: ' . $e->getMessage());
            return null;
        }
    }

    private function faseActual(int $idAtleta, string $ref): ?string {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT fp.nombre_fase
                 FROM sesiones s
                 JOIN grupo_atleta ga ON ga.id_grupo = s.id_grupo AND ga.id_atleta = ?
                 JOIN fases_periodizacion fp ON fp.id_fase = s.id_fase_actual
                 WHERE s.fecha <= ? AND s.id_fase_actual IS NOT NULL
                 ORDER BY s.fecha DESC LIMIT 1"
            );
            $stmt->execute([$idAtleta, $ref]);
            $res = $stmt->fetch(PDO::FETCH_COLUMN);
            return $res ?: null;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::faseActual: ' . $e->getMessage());
            return null;
        }
    }

    private function crecimientoEstatura(int $idAtleta, string $ref): ?float {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT fecha, talla_cm FROM mediciones_antropometricas
                 WHERE id_atleta = ? AND deleted_at IS NULL AND talla_cm IS NOT NULL AND fecha <= ?
                 ORDER BY fecha DESC"
            );
            $stmt->execute([$idAtleta, $ref]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($filas) < 2) {
                return null;
            }
            $reciente = $filas[0];
            foreach ($filas as $f) {
                $dias = (strtotime($reciente['fecha']) - strtotime($f['fecha'])) / 86400;
                if ($dias >= 150) {
                    return round((float)$reciente['talla_cm'] - (float)$f['talla_cm'], 1);
                }
            }
            return null;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::crecimientoEstatura: ' . $e->getMessage());
            return null;
        }
    }

    private function variacionPeso(int $idAtleta, string $ref): ?float {
        try {
            $stmt = $this->pdo->prepare(
                "SELECT fecha, peso_kg FROM mediciones_antropometricas
                 WHERE id_atleta = ? AND deleted_at IS NULL AND peso_kg IS NOT NULL AND fecha <= ?
                 ORDER BY fecha DESC"
            );
            $stmt->execute([$idAtleta, $ref]);
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            if (empty($filas)) {
                return null;
            }
            $reciente = $filas[0];
            foreach ($filas as $f) {
                $dias = (strtotime($reciente['fecha']) - strtotime($f['fecha'])) / 86400;
                if ($dias >= 20 && $dias <= 60 && (float)$f['peso_kg'] > 0) {
                    return round(((float)$reciente['peso_kg'] - (float)$f['peso_kg']) / (float)$f['peso_kg'] * 100, 1);
                }
            }
            return null;
        } catch (PDOException $e) {
            error_log('FeatureExtractor::variacionPeso: ' . $e->getMessage());
            return null;
        }
    }
}
