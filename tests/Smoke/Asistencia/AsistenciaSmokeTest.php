<?php

namespace Tests\Smoke\Asistencia;

use GrupoProyecto\SisBiomec\modelo\Asistencia;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class AsistenciaSmokeTest extends TestCase
{
    private ?\PDO $pdo = null;
    private int $idSesionTest = 0;
    private int $idAtletaTest = 0;
    private int $idUsuarioTest = 0;
    private array $fixturesCreados = [];
    private array $datosPrueba = [];

    private function conectarBd(string $dbName): \PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $pdo = new \PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        return $pdo;
    }

    // 🔧 FIX (Gemini v2): si Conexion cachea el PDO como singleton estático,
    // forzar $_ENV en setUp no basta: el singleton ya está creado con la BD
    // de un test anterior. Esto lo resetea de forma defensiva.
    private function resetConexionSingleton(): void
    {
        $clases = [
            \GrupoProyecto\SisBiomec\modelo\Conexion::class,
            
        ];

        foreach ($clases as $cls) {
            if (!class_exists($cls)) {
                continue;
            }
            // 1) Si expone un método de reset explícito, usarlo
            foreach (['reset', 'resetear', 'reiniciar', 'close', 'desconectar'] as $m) {
                if (method_exists($cls, $m)) {
                    $cls::$m();
                    continue 2;
                }
            }
            // 2) Si no, vaciar propiedades estáticas por reflexión
            $ref = new \ReflectionClass($cls);
            foreach ($ref->getProperties(\ReflectionProperty::IS_STATIC) as $prop) {
                $prop->setAccessible(true);
                $prop->setValue(null, null);
            }
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        // 🔧 FIX (Gemini): forzar SIEMPRE el entorno de test, sin importar
        // qué dejó un test anterior de la suite en $_ENV / putenv.
        $_ENV['DB_NAME_NATACION']  = 'sis_natacion_test';
        $_ENV['DB_NAME_SEGURIDAD'] = 'sis_seguridad_test';
        putenv('DB_NAME_NATACION=sis_natacion_test');
        putenv('DB_NAME_SEGURIDAD=sis_seguridad_test');

        // 🔧 FIX (Gemini v2): si el modelo usa un singleton estático,
        // resetearlo DESPUÉS de forzar el env y ANTES de instanciar Asistencia.
        $this->resetConexionSingleton();

        $dbNegocio   = $_ENV['DB_NAME_NATACION'];
        $dbSeguridad = $_ENV['DB_NAME_SEGURIDAD'];

        if ($dbNegocio !== 'sis_natacion_test') {
            $this->fail("Abortado: SmokeTest debe ejecutarse en 'sis_natacion_test', no en '{$dbNegocio}'.");
        }

        $this->fixturesCreados = [];
        $this->pdo = $this->conectarBd($dbNegocio);

        // 1. Obtener dinámicamente un id_usuario válido desde sis_seguridad_test
        $pdoSeg = $this->conectarBd($dbSeguridad);
        $idUsuario = $pdoSeg->query("SELECT id_usuario FROM usuarios WHERE activo = 1 ORDER BY id_usuario ASC LIMIT 1")->fetchColumn();
        if (!$idUsuario) {
            $idUsuario = $pdoSeg->query("SELECT id_usuario FROM usuarios ORDER BY id_usuario ASC LIMIT 1")->fetchColumn();
        }
        $this->idUsuarioTest = $idUsuario ? (int)$idUsuario : 2;

        // 2. Obtener o crear una categoría válida en sis_natacion_test
        $idCat = $this->pdo->query("SELECT id_categoria FROM categorias_feveda LIMIT 1")->fetchColumn();
        if (!$idCat) {
            $this->pdo->exec("INSERT INTO categorias_feveda (nombre, edad_minima, edad_maxima, activa) VALUES ('Cat Smoke Asis', 8, 99, 1)");
            $idCat = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['categoria'] = $idCat;
        }

        // 3. Crear entrenador temporal vinculado al id_usuario dinámico
        $cedEnt = 'V-' . random_int(70000000, 79999999);
        $stmtEnt = $this->pdo->prepare("
            INSERT INTO entrenador (id_usuario, cedula, nombres, apellidos, fecha_nacimiento, genero, correo, telefono, direccion, estado)
            VALUES (?, ?, 'Entrenador', 'Smoke Asis', '1990-01-01', 'M', ?, '04140000002', 'Barquisimeto', 'Activo')
        ");
        $stmtEnt->execute([$this->idUsuarioTest, $cedEnt, "ent.{$cedEnt}@test.com"]);
        $idEntrenador = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['entrenador'] = $idEntrenador;

        // 4. Crear grupo temporal del entrenador
        $stmtGrp = $this->pdo->prepare("
            INSERT INTO grupos_entrenamiento (nombre, descripcion, id_entrenador, activo)
            VALUES (?, 'Fixture temporal Smoke Asistencia', ?, 1)
        ");
        $stmtGrp->execute(['Grupo Smoke ' . uniqid(), $idEntrenador]);
        $idGrupo = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['grupo'] = $idGrupo;

        // 5. Crear atleta temporal y asignarlo al grupo
        $cedAtl = 'V-' . random_int(80000000, 89999999);
        $stmtAtl = $this->pdo->prepare("
            INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
            VALUES (?, 'Atleta', 'Smoke Asis', '2008-03-10', 'M', ?, '04140000003', 'Piscina Bolivariana', 'Activo', ?)
        ");
        $stmtAtl->execute([$cedAtl, "atl.{$cedAtl}@test.com", (int)$idCat]);
        $this->idAtletaTest = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['atleta'] = $this->idAtletaTest;

        $stmtGa = $this->pdo->prepare("INSERT INTO grupo_atleta (id_grupo, id_atleta) VALUES (?, ?)");
        $stmtGa->execute([$idGrupo, $this->idAtletaTest]);
        $this->fixturesCreados['grupo_atleta'] = [$idGrupo, $this->idAtletaTest];

        // 6. Crear sesión temporal del entrenador y grupo
        $stmtSes = $this->pdo->prepare("
            INSERT INTO sesiones (id_grupo, fecha, tipo_sesion, duracion_minutos, estado, id_entrenador)
            VALUES (?, ?, 'Velocidad', 90, 'Planificada', ?)
        ");
        $stmtSes->execute([$idGrupo, date('Y-m-d'), $idEntrenador]);
        $this->idSesionTest = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['sesion'] = $this->idSesionTest;

        // 🔧 FIX: limpiar cualquier asistencia huérfana del mismo par (sesión, atleta)
        // antes de empezar el flujo CRUD. Defensa contra "basura" de runs anteriores.
        $stmtDel = $this->pdo->prepare("DELETE FROM asistencia WHERE id_sesion = ? AND id_atleta = ?");
        $stmtDel->execute([$this->idSesionTest, $this->idAtletaTest]);

        $this->datosPrueba = [
            'id_sesion'         => $this->idSesionTest,
            'id_atleta'         => $this->idAtletaTest,
            'estado_asistencia' => 'Presente',
            'justificacion'     => 'No aplica',
            'tipo'              => 'Manual',
            'id_usuario'        => $this->idUsuarioTest
        ];
    }

    #[TestDox('CP-HUM-03.01: Flujo CRUD completo de Asistencias')]
    public function test_CP_HUM_03_01_flujo_crud_completo(): void
    {
        $asistencia = new Asistencia();

        // 1. CREATE
        $asistencia->setDatos($this->datosPrueba);
        $creado = $asistencia->RegistrarManual();

        if (!$creado) {
            $errores = $asistencia->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($creado, 'FALLO en CREATE');

        // 2. READ (con validación de ownership: id_sesion + id_usuario)
        $listaAtletas = $asistencia->obtenerAtletasPorSesion($this->idSesionTest, $this->idUsuarioTest);
        $atletaEncontrado = null;
        foreach ($listaAtletas as $a) {
            if ((int)$a['id_atleta'] === $this->idAtletaTest) {
                $atletaEncontrado = $a;
                break;
            }
        }
        $this->assertNotNull($atletaEncontrado, 'FALLO en READ: No se encontró al atleta.');
        $this->assertEquals('Presente', $atletaEncontrado['estado']);

        // 3. UPDATE (Upsert a Justificado)
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['estado_asistencia'] = 'Justificado';
        $datosActualizacion['justificacion'] = 'Reposo por lesión muscular';

        $asistenciaActualizar = new Asistencia();
        $asistenciaActualizar->setDatos($datosActualizacion);
        $actualizado = $asistenciaActualizar->RegistrarManual();

        // 🔧 FIX: mostrar obtenerErrores() también en UPDATE si falla
        if (!$actualizado) {
            $erroresUpd = $asistenciaActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores: ' . json_encode($erroresUpd, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: No se pudo actualizar.');

        // 🔧 FIX (diagnóstico): verificar DIRECTAMENTE en $this->pdo qué quedó
        // en la BD del test, sin pasar por el modelo.
        $stmtDiag = $this->pdo->prepare(
            "SELECT id_asistencia, estado, justificacion
             FROM asistencia
             WHERE id_sesion = ? AND id_atleta = ?
             ORDER BY id_asistencia"
        );
        $stmtDiag->execute([$this->idSesionTest, $this->idAtletaTest]);
        $filas = $stmtDiag->fetchAll(\PDO::FETCH_ASSOC);

        // Solo imprime a STDERR cuando algo está mal (no ensucia la corrida feliz)
        if (count($filas) !== 1) {
            $dbActual = $this->pdo->query('SELECT DATABASE()')->fetchColumn();
            fwrite(STDERR, "\n[DIAG Asistencia] BD del test: {$dbActual}\n");
            fwrite(STDERR, "[DIAG Asistencia] Filas en asistencia (sesion={$this->idSesionTest}, atleta={$this->idAtletaTest}):\n");
            fwrite(STDERR, print_r($filas, true));
        }

        // 🔧 FIX: primero aseguramos que el "upsert" no duplicó
        $this->assertCount(
            1,
            $filas,
            'Debe haber EXACTAMENTE 1 fila de asistencia (¿el upsert está insertando en vez de actualizar?)'
        );

        // 4. READ tras UPDATE
        $listaActualizada = $asistenciaActualizar->obtenerAtletasPorSesion($this->idSesionTest, $this->idUsuarioTest);
        $atletaActualizado = null;
        foreach ($listaActualizada as $a) {
            if ((int)$a['id_atleta'] === $this->idAtletaTest) {
                $atletaActualizado = $a;
                break;
            }
        }
        $this->assertNotNull($atletaActualizado, 'FALLO en READ tras UPDATE: No se encontró al atleta.');
        $this->assertEquals('Justificado', $atletaActualizado['estado']);
        $this->assertEquals('Reposo por lesión muscular', $atletaActualizado['justificacion']);
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            try {
                if ($this->idSesionTest > 0 && $this->idAtletaTest > 0) {
                    $stmt = $this->pdo->prepare("DELETE FROM asistencia WHERE id_sesion = ? AND id_atleta = ?");
                    $stmt->execute([$this->idSesionTest, $this->idAtletaTest]);
                }
                if (isset($this->fixturesCreados['sesion'])) {
                    $this->pdo->exec("DELETE FROM sesiones WHERE id_sesion = " . (int)$this->fixturesCreados['sesion']);
                }
                if (isset($this->fixturesCreados['grupo_atleta'])) {
                    [$g, $a] = $this->fixturesCreados['grupo_atleta'];
                    $this->pdo->exec("DELETE FROM grupo_atleta WHERE id_grupo = " . (int)$g . " AND id_atleta = " . (int)$a);
                }
                if (isset($this->fixturesCreados['atleta'])) {
                    $this->pdo->exec("DELETE FROM atletas WHERE id_atleta = " . (int)$this->fixturesCreados['atleta']);
                }
                if (isset($this->fixturesCreados['grupo'])) {
                    $this->pdo->exec("DELETE FROM grupos_entrenamiento WHERE id_grupo = " . (int)$this->fixturesCreados['grupo']);
                }
                if (isset($this->fixturesCreados['entrenador'])) {
                    $this->pdo->exec("DELETE FROM entrenador WHERE id_entrenador = " . (int)$this->fixturesCreados['entrenador']);
                }
                if (isset($this->fixturesCreados['categoria'])) {
                    $this->pdo->exec("DELETE FROM categorias_feveda WHERE id_categoria = " . (int)$this->fixturesCreados['categoria']);
                }
            } catch (\Throwable $e) {
                // Limpieza silenciosa
            }
        }
        parent::tearDown();
    }
}
/*
namespace Tests\Smoke\Asistencia;

use GrupoProyecto\SisBiomec\modelo\Asistencia;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

class AsistenciaSmokeTest extends TestCase
{
    private ?\PDO $pdo = null;
    private int $idSesionTest = 0;
    private int $idAtletaTest = 0;
    private int $idUsuarioTest = 0;
    private array $fixturesCreados = [];
    private array $datosPrueba = [];

    private function conectarBd(string $dbName): \PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $pdo = new \PDO("mysql:host={$host};dbname={$dbName};charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        return $pdo;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $dbNegocio   = $_ENV['DB_NAME_NATACION'] ?? $_ENV['DB_NAME'] ?? 'sis_natacion_test';
        $dbSeguridad = $_ENV['DB_NAME_SEGURIDAD'] ?? $_ENV['DB_SEGURIDAD'] ?? 'sis_seguridad_test';

        if ($dbNegocio !== 'sis_natacion_test') {
            $this->fail("Abortado: SmokeTest debe ejecutarse en 'sis_natacion_test', no en '{$dbNegocio}'.");
        }

        $this->fixturesCreados = [];
        $this->pdo = $this->conectarBd($dbNegocio);

        // 1. Obtener dinámicamente un id_usuario válido desde sis_seguridad_test
        $pdoSeg = $this->conectarBd($dbSeguridad);
       // $idUsuario = $pdoSeg->query("SELECT id_usuario FROM usuarios WHERE estado = 'Activo' ORDER BY id_usuario ASC LIMIT 1")->fetchColumn();
       $idUsuario = $pdoSeg->query("SELECT id_usuario FROM usuarios WHERE activo = 1 ORDER BY id_usuario ASC LIMIT 1")->fetchColumn();
        if (!$idUsuario) {
            $idUsuario = $pdoSeg->query("SELECT id_usuario FROM usuarios ORDER BY id_usuario ASC LIMIT 1")->fetchColumn();
        }
        $this->idUsuarioTest = $idUsuario ? (int)$idUsuario : 2;

        // 2. Obtener o crear una categoría válida en sis_natacion_test
        $idCat = $this->pdo->query("SELECT id_categoria FROM categorias_feveda LIMIT 1")->fetchColumn();
        if (!$idCat) {
            $this->pdo->exec("INSERT INTO categorias_feveda (nombre, edad_minima, edad_maxima, activa) VALUES ('Cat Smoke Asis', 8, 99, 1)");
            $idCat = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['categoria'] = $idCat;
        }

        // 3. Crear entrenador temporal vinculado al id_usuario dinámico
        $cedEnt = 'V-' . random_int(70000000, 79999999);
        $stmtEnt = $this->pdo->prepare("
            INSERT INTO entrenador (id_usuario, cedula, nombres, apellidos, fecha_nacimiento, genero, correo, telefono, direccion, estado)
            VALUES (?, ?, 'Entrenador', 'Smoke Asis', '1990-01-01', 'M', ?, '04140000002', 'Barquisimeto', 'Activo')
        ");
        $stmtEnt->execute([$this->idUsuarioTest, $cedEnt, "ent.{$cedEnt}@test.com"]);
        $idEntrenador = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['entrenador'] = $idEntrenador;

        // 4. Crear grupo temporal del entrenador
        $stmtGrp = $this->pdo->prepare("
            INSERT INTO grupos_entrenamiento (nombre, descripcion, id_entrenador, activo)
            VALUES (?, 'Fixture temporal Smoke Asistencia', ?, 1)
        ");
        $stmtGrp->execute(['Grupo Smoke ' . uniqid(), $idEntrenador]);
        $idGrupo = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['grupo'] = $idGrupo;

        // 5. Crear atleta temporal y asignarlo al grupo
        $cedAtl = 'V-' . random_int(80000000, 89999999);
        $stmtAtl = $this->pdo->prepare("
            INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
            VALUES (?, 'Atleta', 'Smoke Asis', '2008-03-10', 'M', ?, '04140000003', 'Piscina Bolivariana', 'Activo', ?)
        ");
        $stmtAtl->execute([$cedAtl, "atl.{$cedAtl}@test.com", (int)$idCat]);
        $this->idAtletaTest = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['atleta'] = $this->idAtletaTest;

        $stmtGa = $this->pdo->prepare("INSERT INTO grupo_atleta (id_grupo, id_atleta) VALUES (?, ?)");
        $stmtGa->execute([$idGrupo, $this->idAtletaTest]);
        $this->fixturesCreados['grupo_atleta'] = [$idGrupo, $this->idAtletaTest];

        // 6. Crear sesión temporal del entrenador y grupo
        $stmtSes = $this->pdo->prepare("
            INSERT INTO sesiones (id_grupo, fecha, tipo_sesion, duracion_minutos, estado, id_entrenador)
            VALUES (?, ?, 'Velocidad', 90, 'Planificada', ?)
        ");
        $stmtSes->execute([$idGrupo, date('Y-m-d'), $idEntrenador]);
        $this->idSesionTest = (int)$this->pdo->lastInsertId();
        $this->fixturesCreados['sesion'] = $this->idSesionTest;

        $this->datosPrueba = [
            'id_sesion'         => $this->idSesionTest,
            'id_atleta'         => $this->idAtletaTest,
            'estado_asistencia' => 'Presente',
            'justificacion'     => 'No aplica',
            'tipo'              => 'Manual',
            'id_usuario'        => $this->idUsuarioTest
        ];
    }

    #[TestDox('CP-HUM-03.01: Flujo CRUD completo de Asistencias')]
    public function test_CP_HUM_03_01_flujo_crud_completo(): void
    {
        $asistencia = new Asistencia();

        // 1. CREATE
        $asistencia->setDatos($this->datosPrueba);
        $creado = $asistencia->RegistrarManual();

        if (!$creado) {
            $errores = $asistencia->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($creado, 'FALLO en CREATE');

        // 2. READ (con validación de ownership: id_sesion + id_usuario)
        $listaAtletas = $asistencia->obtenerAtletasPorSesion($this->idSesionTest, $this->idUsuarioTest);
        $atletaEncontrado = null;
        foreach ($listaAtletas as $a) {
            if ((int)$a['id_atleta'] === $this->idAtletaTest) {
                $atletaEncontrado = $a;
                break;
            }
        }
        $this->assertNotNull($atletaEncontrado, 'FALLO en READ: No se encontró al atleta.');
        $this->assertEquals('Presente', $atletaEncontrado['estado']);

        // 3. UPDATE (Upsert a Justificado)
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['estado_asistencia'] = 'Justificado';
        $datosActualizacion['justificacion'] = 'Reposo por lesión muscular';

        $asistenciaActualizar = new Asistencia();
        $asistenciaActualizar->setDatos($datosActualizacion);
        $actualizado = $asistenciaActualizar->RegistrarManual();

        $this->assertTrue($actualizado, 'FALLO en UPDATE: No se pudo actualizar.');

        $listaActualizada = $asistenciaActualizar->obtenerAtletasPorSesion($this->idSesionTest, $this->idUsuarioTest);
        $atletaActualizado = null;
        foreach ($listaActualizada as $a) {
            if ((int)$a['id_atleta'] === $this->idAtletaTest) {
                $atletaActualizado = $a;
                break;
            }
        }
        $this->assertNotNull($atletaActualizado, 'FALLO en READ tras UPDATE: No se encontró al atleta.');
        $this->assertEquals('Justificado', $atletaActualizado['estado']);
        $this->assertEquals('Reposo por lesión muscular', $atletaActualizado['justificacion']);
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            try {
                if ($this->idSesionTest > 0 && $this->idAtletaTest > 0) {
                    $stmt = $this->pdo->prepare("DELETE FROM asistencia WHERE id_sesion = ? AND id_atleta = ?");
                    $stmt->execute([$this->idSesionTest, $this->idAtletaTest]);
                }
                if (isset($this->fixturesCreados['sesion'])) {
                    $this->pdo->exec("DELETE FROM sesiones WHERE id_sesion = " . (int)$this->fixturesCreados['sesion']);
                }
                if (isset($this->fixturesCreados['grupo_atleta'])) {
                    [$g, $a] = $this->fixturesCreados['grupo_atleta'];
                    $this->pdo->exec("DELETE FROM grupo_atleta WHERE id_grupo = " . (int)$g . " AND id_atleta = " . (int)$a);
                }
                if (isset($this->fixturesCreados['atleta'])) {
                    $this->pdo->exec("DELETE FROM atletas WHERE id_atleta = " . (int)$this->fixturesCreados['atleta']);
                }
                if (isset($this->fixturesCreados['grupo'])) {
                    $this->pdo->exec("DELETE FROM grupos_entrenamiento WHERE id_grupo = " . (int)$this->fixturesCreados['grupo']);
                }
                if (isset($this->fixturesCreados['entrenador'])) {
                    $this->pdo->exec("DELETE FROM entrenador WHERE id_entrenador = " . (int)$this->fixturesCreados['entrenador']);
                }
                if (isset($this->fixturesCreados['categoria'])) {
                    $this->pdo->exec("DELETE FROM categorias_feveda WHERE id_categoria = " . (int)$this->fixturesCreados['categoria']);
                }
            } catch (\Throwable $e) {
                // Limpieza silenciosa
            }
        }
        parent::tearDown();
    }
}    3    */
/*namespace Tests\Smoke\Asistencia;

use GrupoProyecto\SisBiomec\modelo\Asistencia;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;

class AsistenciaSmokeTest extends TestCase
{
    private ?\PDO $pdo = null;
    private int $idSesionTest = 0;
    private int $idAtletaTest = 0;
    private int $idUsuarioTest = 2;
    private array $fixturesCreados = [];
    private array $datosPrueba = [];

    private function conectarBdTest(): \PDO
    {
        $host = $_ENV['DB_HOST'] ?? 'localhost';
        $db   = $_ENV['DB_NAME_NATACION'] ?? 'sis_natacion_test';
        $user = $_ENV['DB_USER'] ?? 'root';
        $pass = $_ENV['DB_PASS'] ?? '';

        $pdo = new \PDO("mysql:host={$host};dbname={$db};charset=utf8mb4", $user, $pass);
        $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
        return $pdo;
    }

    protected function setUp(): void
    {
        $this->fixturesCreados = [];
        $this->pdo = $this->conectarBdTest();

        // Buscar una combinación real válida (sesión + grupo + atleta activo + entrenador con id_usuario)
        $sql = "
            SELECT s.id_sesion, ga.id_atleta, e.id_usuario
            FROM sesiones s
            INNER JOIN entrenador e ON s.id_entrenador = e.id_entrenador
            INNER JOIN grupo_atleta ga ON s.id_grupo = ga.id_grupo
            INNER JOIN atletas a ON ga.id_atleta = a.id_atleta
            WHERE a.estado = 'Activo' AND e.id_usuario IS NOT NULL
            LIMIT 1
        ";
        $fila = $this->pdo->query($sql)->fetch(\PDO::FETCH_ASSOC);

        if ($fila) {
            $this->idSesionTest  = (int)$fila['id_sesion'];
            $this->idAtletaTest  = (int)$fila['id_atleta'];
            $this->idUsuarioTest = (int)$fila['id_usuario'];
        } else {
            // Crear fixture autocontenido en sis_natacion_test
            $idCat = $this->pdo->query("SELECT id_categoria FROM categorias_feveda LIMIT 1")->fetchColumn();
            if (!$idCat) {
                $this->pdo->exec("INSERT INTO categorias_feveda (nombre, edad_minima, edad_maxima, activa) VALUES ('Cat Smoke Asis', 8, 99, 1)");
                $idCat = (int)$this->pdo->lastInsertId();
                $this->fixturesCreados['categoria'] = $idCat;
            }

            $cedEnt = 'V-' . random_int(70000000, 79999999);
            $stmtEnt = $this->pdo->prepare("
                INSERT INTO entrenador (id_usuario, cedula, nombres, apellidos, fecha_nacimiento, genero, correo, telefono, direccion, estado)
                VALUES (2, ?, 'Entrenador', 'Smoke Asis', '1990-01-01', 'M', 'ent.smoke@test.com', '04140000002', 'Barquisimeto', 'Activo')
            ");
            $stmtEnt->execute([$cedEnt]);
            $idEntrenador = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['entrenador'] = $idEntrenador;

            $stmtGrp = $this->pdo->prepare("
                INSERT INTO grupos_entrenamiento (nombre, descripcion, id_entrenador, activo)
                VALUES ('Grupo Smoke Asis', 'Fixture temporal', ?, 1)
            ");
            $stmtGrp->execute([$idEntrenador]);
            $idGrupo = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['grupo'] = $idGrupo;

            $cedAtl = 'V-' . random_int(80000000, 89999999);
            $stmtAtl = $this->pdo->prepare("
                INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
                VALUES (?, 'Atleta', 'Smoke Asis', '2008-03-10', 'M', 'atl.asis@test.com', '04140000003', 'Piscina Bolivariana', 'Activo', ?)
            ");
            $stmtAtl->execute([$cedAtl, (int)$idCat]);
            $this->idAtletaTest = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['atleta'] = $this->idAtletaTest;

            $stmtGa = $this->pdo->prepare("INSERT INTO grupo_atleta (id_grupo, id_atleta) VALUES (?, ?)");
            $stmtGa->execute([$idGrupo, $this->idAtletaTest]);
            $this->fixturesCreados['grupo_atleta'] = [$idGrupo, $this->idAtletaTest];

            $stmtSes = $this->pdo->prepare("
                INSERT INTO sesiones (id_grupo, fecha, tipo_sesion, duracion_minutos, estado, id_entrenador)
                VALUES (?, ?, 'Velocidad', 90, 'Planificada', ?)
            ");
            $stmtSes->execute([$idGrupo, date('Y-m-d'), $idEntrenador]);
            $this->idSesionTest = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['sesion'] = $this->idSesionTest;
            $this->idUsuarioTest = 2;
        }

        // Asegurar que no exista asistencia previa para esta sesión y atleta
        $stmtDel = $this->pdo->prepare("DELETE FROM asistencia WHERE id_sesion = ? AND id_atleta = ?");
        $stmtDel->execute([$this->idSesionTest, $this->idAtletaTest]);

        $this->datosPrueba = [
            'id_sesion'         => $this->idSesionTest,
            'id_atleta'         => $this->idAtletaTest,
            'estado_asistencia' => 'Presente',
            'justificacion'     => 'No aplica',
            'tipo'              => 'Manual',
            'id_usuario'        => $this->idUsuarioTest
        ];
    }

    #[TestDox('CP-HUM-03.01: Flujo CRUD completo de Asistencias')]
    public function test_CP_HUM_03_01_flujo_crud_completo(): void
    {
        $asistencia = new Asistencia();

        // 1. CREATE
        $asistencia->setDatos($this->datosPrueba);
        $creado = $asistencia->RegistrarManual();

        if (!$creado) {
            $errores = $asistencia->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($creado, 'FALLO en CREATE');

        // 2. READ
        $listaAtletas = $asistencia->obtenerAtletasPorSesion($this->idSesionTest);
        $atletaEncontrado = null;
        foreach ($listaAtletas as $a) {
            if ((int)$a['id_atleta'] === $this->idAtletaTest) {
                $atletaEncontrado = $a;
                break;
            }
        }
        $this->assertNotNull($atletaEncontrado, 'FALLO en READ: No se encontró al atleta.');
        $this->assertEquals('Presente', $atletaEncontrado['estado']);

        // 3. UPDATE (Upsert a Justificado)
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['estado_asistencia'] = 'Justificado';
        $datosActualizacion['justificacion'] = 'Reposo por lesión muscular';

        $asistenciaActualizar = new Asistencia();
        $asistenciaActualizar->setDatos($datosActualizacion);
        $actualizado = $asistenciaActualizar->RegistrarManual();

        $this->assertTrue($actualizado, 'FALLO en UPDATE: No se pudo actualizar.');

        $listaActualizada = $asistenciaActualizar->obtenerAtletasPorSesion($this->idSesionTest);
        $atletaActualizado = null;
        foreach ($listaActualizada as $a) {
            if ((int)$a['id_atleta'] === $this->idAtletaTest) {
                $atletaActualizado = $a;
                break;
            }
        }
        $this->assertEquals('Justificado', $atletaActualizado['estado']);
        $this->assertEquals('Reposo por lesión muscular', $atletaActualizado['justificacion']);
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            try {
                if ($this->idSesionTest > 0 && $this->idAtletaTest > 0) {
                    $stmt = $this->pdo->prepare("DELETE FROM asistencia WHERE id_sesion = ? AND id_atleta = ?");
                    $stmt->execute([$this->idSesionTest, $this->idAtletaTest]);
                }
                if (isset($this->fixturesCreados['sesion'])) {
                    $this->pdo->exec("DELETE FROM sesiones WHERE id_sesion = " . (int)$this->fixturesCreados['sesion']);
                }
                if (isset($this->fixturesCreados['grupo_atleta'])) {
                    [$g, $a] = $this->fixturesCreados['grupo_atleta'];
                    $this->pdo->exec("DELETE FROM grupo_atleta WHERE id_grupo = " . (int)$g . " AND id_atleta = " . (int)$a);
                }
                if (isset($this->fixturesCreados['atleta'])) {
                    $this->pdo->exec("DELETE FROM atletas WHERE id_atleta = " . (int)$this->fixturesCreados['atleta']);
                }
                if (isset($this->fixturesCreados['grupo'])) {
                    $this->pdo->exec("DELETE FROM grupos_entrenamiento WHERE id_grupo = " . (int)$this->fixturesCreados['grupo']);
                }
                if (isset($this->fixturesCreados['entrenador'])) {
                    $this->pdo->exec("DELETE FROM entrenador WHERE id_entrenador = " . (int)$this->fixturesCreados['entrenador']);
                }
                if (isset($this->fixturesCreados['categoria'])) {
                    $this->pdo->exec("DELETE FROM categorias_feveda WHERE id_categoria = " . (int)$this->fixturesCreados['categoria']);
                }
            } catch (\Throwable $e) {
                // Limpieza silenciosa
            }
        }
    }
}*/
/*namespace Tests\Smoke\Asistencia;

use GrupoProyecto\SisBiomec\modelo\Asistencia;
use PHPUnit\Framework\TestCase;

class AsistenciaSmokeTest extends TestCase
{
    private static $idSesionTest = 9; // Asegúrate de que esta sesión exista en tu BD
    private static $idAtletaTest = 13; // Asegúrate de que este atleta exista y esté activo
    private $datosPrueba = [];

    protected function setUp(): void
    {
        // Definimos el payload válido para interactuar con el modelo
        $this->datosPrueba = [
            'id_sesion'         => self::$idSesionTest, 
            'id_atleta'         => self::$idAtletaTest, 
            'estado_asistencia' => 'Presente',
            'justificacion'     => 'No aplica',
            'tipo'              => 'Manual',
            'id_usuario'        => 2 // ID del entrenador logueado
        ];
    }

       public function test_CP_HUM_03_01_flujo_crud_completo(): void
    {
        $asistencia = new Asistencia();
        
        // 1. CREATE
        $asistencia->setDatos($this->datosPrueba);
        $creado = $asistencia->RegistrarManual();
        
        if (!$creado) {
            $errores = $asistencia->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($creado, 'FALLO en CREATE');

        // 2. READ
        $listaAtletas = $asistencia->obtenerAtletasPorSesion(self::$idSesionTest);
        $atletaEncontrado = null;
        foreach ($listaAtletas as $a) {
            if ($a['id_atleta'] == self::$idAtletaTest) { $atletaEncontrado = $a; break; }
        }
        $this->assertNotNull($atletaEncontrado, 'FALLO en READ: No se encontró al atleta.');
        $this->assertEquals('Presente', $atletaEncontrado['estado']);

        // 3. UPDATE (Cambiamos a Justificado para probar que guarde la justificación)
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['estado_asistencia'] = 'Justificado';
        $datosActualizacion['justificacion'] = 'Reposo por lesión muscular';

        $asistenciaActualizar = new Asistencia();
        $asistenciaActualizar->setDatos($datosActualizacion);
        $actualizado = $asistenciaActualizar->RegistrarManual();
        
        $this->assertTrue($actualizado, 'FALLO en UPDATE: No se pudo actualizar.');

        // Verificamos el cambio
        $listaActualizada = $asistenciaActualizar->obtenerAtletasPorSesion(self::$idSesionTest);
        $atletaActualizado = null;
        foreach ($listaActualizada as $a) {
            if ($a['id_atleta'] == self::$idAtletaTest) { $atletaActualizado = $a; break; }
        }
        $this->assertEquals('Justificado', $atletaActualizado['estado']);
        $this->assertEquals('Reposo por lesión muscular', $atletaActualizado['justificacion']);
    }
    
    protected function tearDown(): void
    {
        // 🧹 LIMPIEZA TOTAL: Borramos físicamente el registro para no dejar basura en la BD.
        // Usamos la misma lógica de tu prueba de Marcas.
        try {
            $pdo = new \PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
            $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
            
            $stmt = $pdo->prepare("DELETE FROM asistencia WHERE id_sesion = ? AND id_atleta = ?");
            $stmt->execute([self::$idSesionTest, self::$idAtletaTest]);
            
        } catch (\Exception $e) {
            // Silencioso, solo es limpieza
        }
    }
}*/