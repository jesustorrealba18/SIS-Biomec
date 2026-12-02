<?php

namespace GrupoProyecto\SisBiomec\inteligencia;

use PDO;
use PDOException;
use GrupoProyecto\SisBiomec\modelo\Conexion;

/**
 * Persistencia de las evaluaciones del Sistema Experto.
 *
 * - evaluaciones_experto: historico por atleta (alimenta feed y grafica,
 *   y acumula el dataset para el futuro motor hibrido).
 * - reglas_log: log de disparos con los valores de hechos (features)
 *   que activaron cada regla.
 */
class RepositorioEvaluaciones extends Conexion {

    /**
     * Guarda el resultado de un atleta devuelto por el microservicio.
     * $resultado es un elemento de EvaluacionResponse.resultados.
     */
    public function guardarEvaluacion(array $resultado, ?string $fechaRef = null): void {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO evaluaciones_experto (id_atleta, indice_riesgo, motor, respuesta, fecha_evaluacion)
                 VALUES (:id_atleta, :indice, :motor, :respuesta, ' . ($fechaRef ? ':fecha' : 'NOW()') . ')'
            );
            $stmt->bindValue(':id_atleta', (int)($resultado['id_atleta'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':indice', (int)($resultado['indice_riesgo'] ?? 0), PDO::PARAM_INT);
            $stmt->bindValue(':motor', (string)($resultado['motor'] ?? 'simbolico'), PDO::PARAM_STR);
            $stmt->bindValue(':respuesta', json_encode($resultado, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
            if ($fechaRef) {
                $stmt->bindValue(':fecha', $fechaRef . ' 07:00:00', PDO::PARAM_STR);
            }
            $stmt->execute();
        } catch (PDOException $e) {
            error_log('RepositorioEvaluaciones::guardarEvaluacion: ' . $e->getMessage());
        }
    }

    /**
     * Registra el disparo de una regla con sus hechos (dataset hibrido futuro).
     */
    public function logDisparo(?int $idRegla, int $idAtleta, array $facts, string $recomendacion): void {
        if ($idRegla === null || $idRegla <= 0) {
            return; // reglas de resguardo sin id en BD
        }
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO reglas_log (id_regla, id_atleta, valores_hechos, recomendacion_generada)
                 VALUES (:id_regla, :id_atleta, :hechos, :recomendacion)'
            );
            $stmt->bindValue(':id_regla', $idRegla, PDO::PARAM_INT);
            $stmt->bindValue(':id_atleta', $idAtleta, PDO::PARAM_INT);
            $stmt->bindValue(':hechos', json_encode($facts, JSON_UNESCAPED_UNICODE), PDO::PARAM_STR);
            $stmt->bindValue(':recomendacion', $recomendacion, PDO::PARAM_STR);
            $stmt->execute();
        } catch (PDOException $e) {
            error_log('RepositorioEvaluaciones::logDisparo: ' . $e->getMessage());
        }
    }

    /**
     * Ultima evaluacion por atleta (feed del modulo).
     * @return array filas con id_atleta, fecha_evaluacion, indice_riesgo,
     *               y el JSON decodificado en 'datos'.
     */
    public function feedUltimo(): array {
        try {
            $sql = "SELECT e.id_atleta, e.fecha_evaluacion, e.indice_riesgo, e.motor, e.respuesta
                    FROM evaluaciones_experto e
                    JOIN (
                        SELECT id_atleta, MAX(id_evaluacion) AS id_max
                        FROM evaluaciones_experto
                        GROUP BY id_atleta
                    ) ult ON ult.id_max = e.id_evaluacion
                    JOIN atletas a ON a.id_atleta = e.id_atleta AND a.estado = 'Activo'
                    ORDER BY e.indice_riesgo DESC, e.fecha_evaluacion DESC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($filas as &$fila) {
                $fila['datos'] = json_decode($fila['respuesta'] ?? '', true);
                unset($fila['respuesta']);
            }
            return $filas;
        } catch (PDOException $e) {
            error_log('RepositorioEvaluaciones::feedUltimo: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Historico de indice de riesgo (para la grafica de 8 semanas).
     * @return array filas: id_atleta, fecha (Y-m-d), indice.
     */
    public function historico(int $dias = 70): array {
        try {
            $stmt = $this->pdo->prepare(
                'SELECT id_atleta, DATE(fecha_evaluacion) AS fecha, indice_riesgo AS indice
                 FROM evaluaciones_experto
                 WHERE fecha_evaluacion >= DATE_SUB(CURDATE(), INTERVAL :dias DAY)
                 ORDER BY fecha_evaluacion ASC'
            );
            $stmt->bindValue(':dias', $dias, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log('RepositorioEvaluaciones::historico: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Atletas activos para los selects del modulo.
     */
    public function atletasSelect(): array {
        try {
            $stmt = $this->pdo->query(
                "SELECT a.id_atleta AS id,
                        CONCAT(a.nombres, ' ', a.apellidos) AS nombre,
                        c.nombre AS categoria
                 FROM atletas a
                 LEFT JOIN categorias_feveda c ON c.id_categoria = a.id_categoria
                 WHERE a.estado = 'Activo'
                 ORDER BY a.nombres, a.apellidos"
            );
            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (PDOException $e) {
            error_log('RepositorioEvaluaciones::atletasSelect: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ids de todos los atletas activos (para la evaluacion batch).
     * @return int[]
     */
    public function idsAtletasActivos(): array {
        try {
            $stmt = $this->pdo->query("SELECT id_atleta FROM atletas WHERE estado = 'Activo' ORDER BY id_atleta");
            return $stmt ? array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)) : [];
        } catch (PDOException $e) {
            error_log('RepositorioEvaluaciones::idsAtletasActivos: ' . $e->getMessage());
            return [];
        }
    }
}
