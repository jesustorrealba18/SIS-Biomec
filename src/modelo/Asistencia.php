<?php
namespace GrupoProyecto\SisBiomec\modelo;

use PDO;
use PDOException;

class Asistencia extends Conexion {
    use ValidacionesTrait;
    use AutoBinderTrait;

   
    private array $datos = [];

    // Lista blanca para evitar inyecciones masivas por POST
    private array $camposPermitidos = [
        'id_sesion', 'id_atleta', 'estado_asistencia', 'justificacion','token_qr','tipo', 'id_usuario'
    ];

    
    /* public function setDatos(array $datos): self {
        foreach ($datos as $clave => $valor) {
            if (in_array($clave, $this->camposPermitidos)) {
                $this->datos[$clave] = is_string($valor) ? trim($valor) : $valor;
            }
        }
        return $this;
    } */

    public function setDatos(array $datos): self {
        foreach ($datos as $clave => $valor) {
            if (in_array($clave, $this->camposPermitidos)) {
                // BLINDAJE: Si es un array, lo ignoramos o guardamos null para que falle la validación lógica luego
                if (is_array($valor)) {
                    $this->datos[$clave] = null; 
                    continue;
                }
                $this->datos[$clave] = is_string($valor) ? trim($valor) : $valor;
            }
        }
        return $this;
    }

    public function getCampo(string $clave, $default = null) {
        return $this->datos[$clave] ?? $default;
    }

    
    private function validarDatos(): bool {
        $this->resetearErrores();

        $id_sesion = $this->datos['id_sesion'] ?? '';
        $id_atleta = $this->datos['id_atleta'] ?? '';
        $estado    = $this->datos['estado_asistencia'] ?? '';
        $justif    = $this->datos['justificacion'] ?? '';
        $tipo      = $this->datos['tipo'] ?? 'Manual';
        $token     = $this->datos['token_qr'] ?? '';

        // Validar Sesión y Atleta
        $this->requerido((string)$id_sesion, 'id_sesion');
        $this->soloNumeros((string)$id_sesion, 'id_sesion');
        
        $this->requerido((string)$id_atleta, 'id_atleta');
        $this->soloNumeros((string)$id_atleta, 'id_atleta');

        if (!is_numeric($id_sesion) || (int)$id_sesion <= 0) {
            $this->agregarError('id_sesion', 'El identificador de la sesión debe ser un entero positivo mayor a 0.');
        }
        if (!is_numeric($id_atleta) || (int)$id_atleta <= 0) {
            $this->agregarError('id_atleta', 'El identificador del atleta debe ser un entero positivo mayor a 0.');
        }

        // Validar Estado contra el diccionario permitido (Lista Blanca Absoluta)
        $estadosPermitidos = ['Presente', 'Ausente', 'Justificado', 'Retardo'];
        if (!in_array($estado, $estadosPermitidos, true)) {
            $this->agregarError('estado_asistencia', 'Violación: El estado de asistencia no es válido.');
        }

        // Condicional: Si es justificado, DEBE tener una justificación
       if ($estado === 'Justificado') {
            $this->requerido($justif, 'justificacion');
            $this->longitud($justif, 'justificacion', 5, 255);
        } else {
            // Si es 'Presente', 'Ausente' o 'Retardo', limpiamos la base de datos automáticamente
            $this->datos['justificacion'] = 'No aplica'; 
        }

        // Validar Tipo (Protección contra manipulación del DOM)
        $tiposPermitidos = ['Manual', 'QR'];
        if (!in_array($tipo, $tiposPermitidos, true)) {
            $this->agregarError('tipo', 'Violación: Tipo de registro no autorizado.');
        }

        if ($tipo === 'QR' && empty($token)) {
            $this->agregarError('token_qr', 'Violación: Tipo QR requiere validación por token.');
        }

        if ($estado === 'Justificado') {
            // Reemplazamos los espacios duros (NBSP) por espacios normales, y luego quitamos espacios
            $justifLimpia = preg_replace('/[\s\p{Z}\x{00A0}]+/u', ' ', $justif);
            $justifLimpia = trim($justifLimpia);

            // 👇 NUEVO: Eliminamos cualquier etiqueta HTML que intente inyectar el usuario
            $justifLimpia = strip_tags($justifLimpia);

            $this->requerido($justifLimpia, 'justificacion');
            $this->longitud($justifLimpia, 'justificacion', 5, 255);
        } else {
            $this->datos['justificacion'] = 'No aplica'; 
        }

        

        return empty($this->obtenerErrores());
    }

 /*    private function validarSesionEntrenador(): bool {
        $id_usuario = $this->datos['id_usuario'] ?? 0;
        $id_sesion = $this->datos['id_sesion'] ?? 0;

        $sqlOwner = "SELECT s.id_sesion 
                    FROM sesiones s
                    INNER JOIN entrenador e ON s.id_entrenador = e.id_entrenador
                    WHERE s.id_sesion = :id_sesion AND e.id_usuario = :id_usuario";
                    
                   
        $stmtOwner = $this->pdo->prepare($sqlOwner);
        $stmtOwner->execute([':id_sesion' => $id_sesion, ':id_usuario' => $id_usuario]);

        if (!$stmtOwner->fetch()) {
            $this->agregarError('ownership', 'Acción denegada: La sesión no pertenece a tu cuenta de entrenador.');
            return false;
        }
        return true;
    } */

    private function validarSesionEntrenador(?int $id_sesion_param = null, ?int $id_usuario_param = null): bool {
        // Si vienen parámetros (GET), los usamos. Si no, usamos los del POST ($this->datos)
        $id_usuario = $id_usuario_param ?? ($this->datos['id_usuario'] ?? 0);
        $id_sesion = $id_sesion_param ?? ($this->datos['id_sesion'] ?? 0);

        $sqlOwner = "SELECT s.id_sesion 
                    FROM sesiones s
                    INNER JOIN entrenador e ON s.id_entrenador = e.id_entrenador
                    WHERE s.id_sesion = :id_sesion AND e.id_usuario = :id_usuario";
                    
        $stmtOwner = $this->pdo->prepare($sqlOwner);
        $stmtOwner->execute([':id_sesion' => $id_sesion, ':id_usuario' => $id_usuario]);

        if (!$stmtOwner->fetch()) {
            $this->agregarError('ownership', 'Acción denegada: La sesión no pertenece a tu cuenta de entrenador.');
            return false;
        }
        return true;
    }




    public function RegistrarManual(): bool {
        if (!$this->validarDatos()) {
            return false;
        }

        // 2. Validamos el Ownership contra la Base de Datos (Pruebas de Integración)
        if (!$this->validarSesionEntrenador()) {
            return false;
        }

        return $this->guardar();
    }
    
  

    public function RegistrarPorQR(): array {
        $this->resetearErrores();
        
        $id_sesion = $this->datos['id_sesion'] ?? '';
        $token = $this->datos['token_qr'] ?? '';

        if (empty($id_sesion) || empty($token)) {
            return ['exito' => false, 'mensaje' => 'Falta el token o la sesión.'];
        }

        $tokenLimpio = preg_replace('/^token/', '', trim($token));

        // Validación de Negocio Estricta: ¿El atleta existe Y pertenece a esta sesión?
        $atleta = $this->verificarAtletaEnSesionPorToken($tokenLimpio, (int)$id_sesion);

        if (!$atleta) {
            return ['exito' => false, 'mensaje' => 'Acceso denegado: El atleta no pertenece al grupo de entrenamiento de esta sesión.'];
        }

        // Cargamos los datos limpios y validados al atributo $this->datos para las operaciones atómicas
        $this->datos['id_atleta'] = $atleta['id_atleta'];
        $this->datos['estado_asistencia'] = 'Presente';
        $this->datos['justificacion'] = 'Validación Biométrica QR';
        $this->datos['tipo'] = 'QR';

        $nombreCompleto = $atleta['nombres'] . ' ' . $atleta['apellidos'];

        // Llamamos al método privado que solo hace operaciones atómicas
        return $this->procesarAsistenciaQR($nombreCompleto);
    }


    /**
     * Operación Atómica de BD: Verifica que el token pertenezca a un atleta 
     * que esté inscrito en el grupo de la sesión seleccionada (Regla JOIN).
     */
    private function verificarAtletaEnSesionPorToken(string $token, int $id_sesion): ?array {
        $sql = "SELECT a.id_atleta, a.nombres, a.apellidos 
                FROM atletas a
                INNER JOIN grupo_atleta ga ON a.id_atleta = ga.id_atleta
                INNER JOIN sesiones s ON ga.id_grupo = s.id_grupo
                WHERE a.token_asistencia = :token 
                  AND s.id_sesion = :id_sesion 
                  AND a.estado = 'Activo'";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':token', $token, PDO::PARAM_STR);
        $stmt->bindValue(':id_sesion', $id_sesion, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Operación Atómica: Verifica duplicidad y guarda.
     * Cumple con la regla de consumir estrictamente $this->datos.
     */
    private function procesarAsistenciaQR(string $nombreCompleto): array {
        try {
            $id_sesion = $this->datos['id_sesion'];
            $id_atleta = $this->datos['id_atleta'];

            // Verificamos si el atleta ya tenía un registro de asistencia en la BD
            $sqlCheck = "SELECT estado, tipo FROM asistencia WHERE id_sesion = :id_sesion AND id_atleta = :id_atleta";
            $stmtCheck = $this->pdo->prepare($sqlCheck);
            $stmtCheck->execute([':id_sesion' => $id_sesion, ':id_atleta' => $id_atleta]);
            $registroPrevio = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if ($registroPrevio && $registroPrevio['estado'] === 'Presente') {
                return [
                    'exito' => false, 
                    'status_http' => 'info', 
                    'nombre_atleta' => $nombreCompleto,
                    'mensaje' => "¡Ya estaba presente! Registrado vía {$registroPrevio['tipo']}."
                ];
            }

            // Invocamos el método guardar (que ya tienes programado y usa $this->datos)
            $exito = $this->guardar();

            if ($exito) {
                return [
                    'exito' => true,
                    'status_http' => 'success',
                    'nombre_atleta' => $nombreCompleto,
                    'mensaje' => 'Asistencia registrada exitosamente.'
                ];
            } else {
                $errores = $this->obtenerErrores();
                $mensajeFinal = !empty($errores) ? reset($errores) : 'Error de integridad al guardar.';
                return ['exito' => false, 'mensaje' => $mensajeFinal];
            }

        } catch (PDOException $e) {
            return ['exito' => false, 'mensaje' => 'Error BD: ' . $e->getMessage()];
        }
    }

  
    /**
     * Trae todos los atletas y cruza su estado actual de asistencia en la sesión
     */
   public function obtenerAtletasPorSesion(int $id_sesion, int $id_usuario = 0): array {
       if ($id_usuario > 0 && !$this->validarSesionEntrenador($id_sesion, $id_usuario)) {
            return []; // Retornamos vacío, pero el controlador leerá el error
        }


        try {
           
            $sql = "SELECT a.id_atleta, a.cedula, a.nombres, a.apellidos, 
                           c.nombre AS categoria_nombre, 
                           ast.estado, ast.justificacion, ast.tipo
                    FROM sesiones s
                    -- . Conectamos la sesión con el grupo planificado
                    INNER JOIN grupo_atleta ga ON s.id_grupo = ga.id_grupo
                    -- . Conectamos el grupo con los atletas que pertenecen a él
                    INNER JOIN atletas a ON ga.id_atleta = a.id_atleta
                    -- . Traemos la categoría federativa del atleta si posee
                    LEFT JOIN categorias_feveda c ON a.id_categoria = c.id_categoria
                    -- . LEFT JOIN crítico: Muestra el estado de asistencia si ya fue capturado
                    LEFT JOIN asistencia ast ON a.id_atleta = ast.id_atleta AND ast.id_sesion = s.id_sesion
                    WHERE s.id_sesion = :id_sesion 
                      AND a.estado = 'Activo'
                    ORDER BY a.nombres ASC";

            $stmt = $this->pdo->prepare($sql);
            
            $stmt->bindValue(':id_sesion', $id_sesion, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error Modelo Asistencia (Listar Convocados): " . $e->getMessage());
            return [];
        }
    }

   

    /**
     * Extrae las sesiones aptas para el registro de asistencia (Planificadas y Parciales)
     * Filtradas exclusivamente para el entrenador logueado.
     */
     public function obtenerSesionesActivas(int $id_usuario): array {
        try {
            // Hacemos INNER JOIN con entrenadores para cruzar el id_entrenador de la sesión
            // con el id_usuario proveniente de sis_seguridad
            $sql = "SELECT s.id_sesion, g.nombre AS grupo_nombre, s.fecha, s.estado 
                    FROM sesiones s 
                    INNER JOIN grupos_entrenamiento g ON s.id_grupo = g.id_grupo 
                    INNER JOIN entrenador e ON s.id_entrenador = e.id_entrenador
                    WHERE s.estado IN ('Planificada', 'Parcial') 
                      AND DATE(s.fecha) = CURDATE() 
                      AND e.id_usuario = :id_usuario
                    ORDER BY s.fecha ASC";

            $stmt = $this->pdo->prepare($sql);
            // Inyectamos el ID del usuario de forma segura
            $stmt->bindValue(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            error_log("Error Modelo Asistencia (Listar Sesiones Activas): " . $e->getMessage());
            return [];
        }
    } 



   
    private function guardar(): bool {
        try {

        $this->pdo->beginTransaction();

          

            $this->validarInmutabilidadQR($this->datos['id_sesion'], $this->datos['id_atleta']);

            $id_sesion = $this->datos['id_sesion'] ?? null;
            $id_atleta = $this->datos['id_atleta'] ?? null;
            $estado = $this->datos['estado_asistencia'] ?? null;
            $justif = $this->datos['justificacion'] ?? 'Sin justificación';
            $tipo = $this->datos['tipo'] ?? 'Manual';
            $id_usuario = $this->datos['id_usuario'] ?? null;

            if (!$id_sesion || !$id_atleta || !$estado) return false;

            
            $sql = "INSERT INTO asistencia (id_sesion, id_atleta, estado, justificacion, tipo, id_usuario, fecha) 
                    VALUES (:id_sesion, :id_atleta, :estado, :justificacion, :tipo, :id_usuario, NOW())
                    ON DUPLICATE KEY UPDATE 
                    estado = VALUES(estado), 
                    justificacion = VALUES(justificacion), 
                    tipo = IF(asistencia.estado = 'Presente' AND VALUES(estado) = 'Presente' AND asistencia.tipo = 'QR', 'QR', VALUES(tipo)),
                    id_usuario = VALUES(id_usuario), 
                    fecha = NOW()";
                    
            $stmt = $this->pdo->prepare($sql);
            
            $stmt->bindValue(':id_sesion', $id_sesion, PDO::PARAM_INT);
            $stmt->bindValue(':id_atleta', $id_atleta, PDO::PARAM_INT);
            $stmt->bindValue(':estado', $estado, PDO::PARAM_STR);
            $stmt->bindValue(':justificacion', $justif, PDO::PARAM_STR);
            $stmt->bindValue(':tipo', $tipo, PDO::PARAM_STR);
             $stmt->bindValue(':id_usuario', $id_usuario, PDO::PARAM_INT);

            $stmt->execute();

            $this->pdo->commit();
            return true;

        } catch (PDOException $e) {
          

           if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

             if ($e->getCode() == 23000) {
                $this->agregarError('integridad', 'Los datos vinculados (Atleta o Sesión) fueron alterados y no existen en el sistema.');
                return false;
            }


            error_log("Error de Transacción en Asistencia (Guardar): " . $e->getMessage());
            $this->agregarError('bd', 'Error interno al procesar la asistencia.');
            return false;
        }catch (\RuntimeException $e) {
            $this->pdo->rollBack();     
            $this->agregarError('estado_asistencia', $e->getMessage());
            return false;               
        }
    }

    private function validarInmutabilidadQR(int $id_sesion, int $id_atleta): void {
    $sql = "SELECT estado, tipo FROM asistencia WHERE id_sesion = :id_sesion AND id_atleta = :id_atleta";
    $stmt = $this->pdo->prepare($sql);
    $stmt->execute([':id_sesion' => $id_sesion, ':id_atleta' => $id_atleta]);
    $previo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($previo && $previo['tipo'] === 'QR' && $previo['estado'] === 'Presente') {
        throw new \RuntimeException('Acción denegada: Este atleta ya validó su presencia mediante el Escáner QR de forma inmutable.');
    }
    }
}