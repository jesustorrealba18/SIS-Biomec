<?php

/* namespace GrupoProyecto\SisBiomec\modelo;

use PDO;
use PDOException;
use GrupoProyecto\SisBiomec\seguridad\ConexionException;

class Conexion {
    
    private string $host;
    private string $user;
    private string $pass;

    protected ?PDO $pdo = null;

    public function __construct(?string $baseDatos = null) {
        
        $this->host = $_ENV['DB_HOST'];
        $this->user = $_ENV['DB_USER'];
        $this->pass = $_ENV['DB_PASS'];

        $dbPermitidas = [$_ENV['DB_NAME_NATACION'], $_ENV['DB_NAME_SEGURIDAD']];
        $database = $baseDatos ?? $_ENV['DB_NAME_NATACION'];

        if (!in_array($database, $dbPermitidas)) {
            error_log("ALERTA DE SEGURIDAD: Intento de conexión a BD no autorizada -> " . $database);
            throw new ConexionException("Error interno del servidor.", 'seguridad');
        }

        try {
            $dsn = "mysql:host={$this->host};dbname={$database};charset=utf8mb4";
            
            $this->pdo = new PDO($dsn, $this->user, $this->pass);
            
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
            
        } catch (PDOException $e) {
            error_log("Fallo crítico de infraestructura en la BD [{$database}]: " . $e->getMessage());
            throw new ConexionException("No se pudo establecer conexión con la base de datos.", 'db', 0, $e);
        }
    }

    public function getConex1(): ?PDO {
        return $this->pdo;
    }
}
 */


namespace GrupoProyecto\SisBiomec\modelo;

use PDO;
use PDOException;
use GrupoProyecto\SisBiomec\seguridad\ConexionException;

class Conexion {

    private string $host;
    private string $user;
    private string $pass;

    protected ?PDO $pdo = null;
    protected ?PDO $conex1 = null;

    public function __construct(?string $baseDatos = null) {
        $this->host = $_ENV['DB_HOST'] ?? 'localhost';
        $this->user = $_ENV['DB_USER'] ?? 'root';
        $this->pass = $_ENV['DB_PASS'] ?? '';

        $dbNatacion  = $_ENV['DB_NAME_NATACION'] ?? 'sis_natacion';
        $dbSeguridad = $_ENV['DB_NAME_SEGURIDAD'] ?? 'sis_seguridad';

        // Si alguna clase (como Notificacion) pasa el nombre literal,
        // lo redirigimos al esquema configurado en el entorno activo (.env o phpunit.xml)
        if ($baseDatos === 'sis_natacion') {
            $baseDatos = $dbNatacion;
        } elseif ($baseDatos === 'sis_seguridad') {
            $baseDatos = $dbSeguridad;
        }

        $dbPermitidas = [$dbNatacion, $dbSeguridad];
        $database = $baseDatos ?? $dbNatacion;

        if (!in_array($database, $dbPermitidas, true)) {
            error_log("ALERTA DE SEGURIDAD: Intento de conexión a BD no autorizada -> " . $database);
            throw new ConexionException("Error interno del servidor.", 'seguridad');
        }

        try {
            $dsn = "mysql:host={$this->host};dbname={$database};charset=utf8mb4";

            $conexion = new PDO($dsn, $this->user, $this->pass);
            $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

            // Enlazamos ambas propiedades por referencia para mantener compatibilidad
            // con los tests que inyectan SQLite en $conex1 mediante Reflection
            $this->conex1 = $conexion;
            $this->pdo =& $this->conex1;

        } catch (PDOException $e) {
            error_log("Fallo crítico de infraestructura en la BD [{$database}]: " . $e->getMessage());
            throw new ConexionException("No se pudo establecer conexión con la base de datos.", 'db', 0, $e);
        }
    }

    public function getConex1(): ?PDO {
        return $this->pdo ?? $this->conex1;
    }
}