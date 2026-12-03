<?php


namespace Tests\Smoke\Marcas;

use GrupoProyecto\SisBiomec\modelo\Marca;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\TestDox;

class MarcasSmokeTest extends TestCase
{
    private static $idMarcaCreada = null;
    private ?\PDO $pdo = null;
    private int $idAtletaTest = 0;
    private int $idSesionTest = 0;
    private string $fechaSesionTest = '';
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
        self::$idMarcaCreada = null;
        $this->fixturesCreados = [];
        $this->pdo = $this->conectarBdTest();

        // Buscar una sesión reciente (<= 30 días) donde exista un atleta activo 'Presente'
        $hace25Dias = date('Y-m-d', strtotime('-25 days'));
        $hoy = date('Y-m-d');

        $stmt = $this->pdo->prepare("
            SELECT ast.id_atleta, ast.id_sesion, s.fecha
            FROM asistencia ast
            INNER JOIN sesiones s ON ast.id_sesion = s.id_sesion
            INNER JOIN atletas a ON ast.id_atleta = a.id_atleta
            WHERE ast.estado = 'Presente'
              AND a.estado = 'Activo'
              AND s.fecha BETWEEN ? AND ?
            LIMIT 1
        ");
        $stmt->execute([$hace25Dias, $hoy]);
        $fila = $stmt->fetch(\PDO::FETCH_ASSOC);

        if ($fila) {
            $this->idAtletaTest    = (int)$fila['id_atleta'];
            $this->idSesionTest    = (int)$fila['id_sesion'];
            $this->fechaSesionTest = $fila['fecha'];
        } else {
            // Crear fixture completo con sesión de hoy y asistencia 'Presente'
            $idCat = $this->pdo->query("SELECT id_categoria FROM categorias_feveda LIMIT 1")->fetchColumn();
            if (!$idCat) {
                $this->pdo->exec("INSERT INTO categorias_feveda (nombre, edad_minima, edad_maxima, activa) VALUES ('Cat Smoke Marcas', 8, 99, 1)");
                $idCat = (int)$this->pdo->lastInsertId();
                $this->fixturesCreados['categoria'] = $idCat;
            }

            $cedEnt = 'V-' . random_int(70000000, 79999999);
            $stmtEnt = $this->pdo->prepare("
                INSERT INTO entrenador (id_usuario, cedula, nombres, apellidos, fecha_nacimiento, genero, correo, telefono, direccion, estado)
                VALUES (2, ?, 'Entrenador', 'Smoke Marcas', '1990-01-01', 'M', 'ent.marcas@test.com', '04140000006', 'Barquisimeto', 'Activo')
            ");
            $stmtEnt->execute([$cedEnt]);
            $idEntrenador = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['entrenador'] = $idEntrenador;

            $stmtGrp = $this->pdo->prepare("
                INSERT INTO grupos_entrenamiento (nombre, descripcion, id_entrenador, activo)
                VALUES ('Grupo Smoke Marcas', 'Fixture temporal', ?, 1)
            ");
            $stmtGrp->execute([$idEntrenador]);
            $idGrupo = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['grupo'] = $idGrupo;

            $cedAtl = 'V-' . random_int(80000000, 89999999);
            $stmtAtl = $this->pdo->prepare("
                INSERT INTO atletas (cedula, nombres, apellidos, fecha_nacimiento, sexo, correo, telefono, direccion, estado, id_categoria)
                VALUES (?, 'Atleta', 'Smoke Marcas', '2006-07-15', 'M', 'atl.marcas@test.com', '04140000007', 'Piscina Bolivariana', 'Activo', ?)
            ");
            $stmtAtl->execute([$cedAtl, (int)$idCat]);
            $this->idAtletaTest = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['atleta'] = $this->idAtletaTest;

            $stmtGa = $this->pdo->prepare("INSERT INTO grupo_atleta (id_grupo, id_atleta) VALUES (?, ?)");
            $stmtGa->execute([$idGrupo, $this->idAtletaTest]);
            $this->fixturesCreados['grupo_atleta'] = [$idGrupo, $this->idAtletaTest];

            $this->fechaSesionTest = $hoy;
            $stmtSes = $this->pdo->prepare("
                INSERT INTO sesiones (id_grupo, fecha, tipo_sesion, duracion_minutos, estado, id_entrenador)
                VALUES (?, ?, 'Velocidad', 90, 'Finalizada', ?)
            ");
            $stmtSes->execute([$idGrupo, $this->fechaSesionTest, $idEntrenador]);
            $this->idSesionTest = (int)$this->pdo->lastInsertId();
            $this->fixturesCreados['sesion'] = $this->idSesionTest;

            $stmtAsis = $this->pdo->prepare("
                INSERT INTO asistencia (id_atleta, id_sesion, fecha, tipo, estado, justificacion)
                VALUES (?, ?, ?, 'Manual', 'Presente', 'Smoke Test')
            ");
            $stmtAsis->execute([$this->idAtletaTest, $this->idSesionTest, $this->fechaSesionTest]);
            $this->fixturesCreados['asistencia'] = [$this->idAtletaTest, $this->idSesionTest];
        }

        $this->datosPrueba = [
            'id_atleta'        => $this->idAtletaTest,
            'id_sesion'        => $this->idSesionTest,
            'id_evento'        => null,
            'estilo'           => 'Libre',
            'distancia_m'      => 100,
            'tipo_piscina'     => '50m',
            'tiempo_final_seg' => '60.00',
            'fecha'            => $this->fechaSesionTest,
            'splits'           => [25 => '15.00', 50 => '15.00', 75 => '15.00', 100 => '15.00'],
            'virajes'          => [],
            'observaciones'    => 'Prueba de humo automatizada SGRD'
        ];
    }

    #[TestDox('CP-HUM-06.01: Flujo CRUD completo del módulo de Marcas')]
    public function test_CP_HUM_06_01_flujo_crud_completo(): void
    {
        $marca = new Marca();

        // 1. CREATE
        $marca->setAtributos($this->datosPrueba);
        $creado = $marca->getRegistrarMarca();

        if (!$creado) {
            $errores = $marca->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertTrue($creado, 'FALLO en CREATE: No se pudo registrar la marca inicial.');

        self::$idMarcaCreada = $marca->getCampo('id_marca');
        $this->assertNotNull(self::$idMarcaCreada, 'FALLO: No se retornó un ID de marca válido.');

        // 2. READ
        $marcaLeida = new Marca();
        $detalle = $marcaLeida->obtenerDetallePorId((int)self::$idMarcaCreada);

        $this->assertNotNull($detalle, 'FALLO en READ: No se encontró la marca recién creada.');
        $this->assertEquals('60.00', $detalle['tiempo_final_seg'], 'FALLO en READ: El tiempo no coincide.');
        $this->assertCount(4, $detalle['splits'], 'FALLO en READ: No se guardaron los 4 splits.');

        // 3. UPDATE
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_marca'] = self::$idMarcaCreada;
        $datosActualizacion['tiempo_final_seg'] = '58.50';
        $datosActualizacion['splits'] = [25 => '14.50', 50 => '14.50', 75 => '14.50', 100 => '15.00'];

        $marcaActualizar = new Marca();
        $marcaActualizar->setAtributos($datosActualizacion);
        $actualizado = $marcaActualizar->getActualizarMarca();

        if (!$actualizado) {
            $errores = $marcaActualizar->obtenerErrores();
            $this->fail('FALLO en UPDATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }
        $this->assertTrue($actualizado, 'FALLO en UPDATE: No se pudo actualizar la marca.');

        $marcaVerificar = new Marca();
        $detalleActualizado = $marcaVerificar->obtenerDetallePorId((int)self::$idMarcaCreada);
        $this->assertEquals('58.50', $detalleActualizado['tiempo_final_seg'], 'FALLO en UPDATE: El tiempo no se modificó en la BD.');

        // 4. DELETE (Archivar / Borrado Lógico)
        $marcaEliminar = new Marca();
        $marcaEliminar->setAtributos([
            'id_marca'           => self::$idMarcaCreada,
            'motivo_eliminacion' => 'Prueba de humo: limpieza de datos'
        ]);
        $eliminado = $marcaEliminar->getEliminarMarca();

        $this->assertTrue($eliminado, 'FALLO en DELETE: No se pudo archivar la marca.');

        $marcaVerificarBorrado = new Marca();
        $detalleBorrado = $marcaVerificarBorrado->obtenerDetallePorId((int)self::$idMarcaCreada);
        $this->assertEquals('Inactivo', $detalleBorrado['estado'], 'FALLO en DELETE: La marca no pasó a estado Inactivo.');
    }

    protected function tearDown(): void
    {
        if ($this->pdo) {
            try {
                if (self::$idMarcaCreada) {
                    $this->pdo->exec("DELETE FROM marcas_splits WHERE id_marca = " . (int)self::$idMarcaCreada);
                    $this->pdo->exec("DELETE FROM marcas_swolf WHERE id_marca = " . (int)self::$idMarcaCreada);
                    $this->pdo->exec("DELETE FROM marcas WHERE id_marca = " . (int)self::$idMarcaCreada);
                }
                if (isset($this->fixturesCreados['asistencia'])) {
                    [$a, $s] = $this->fixturesCreados['asistencia'];
                    $this->pdo->exec("DELETE FROM asistencia WHERE id_atleta = " . (int)$a . " AND id_sesion = " . (int)$s);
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
}
/*
namespace Tests\Smoke\Marcas;

use GrupoProyecto\SisBiomec\modelo\Marca;
use PHPUnit\Framework\TestCase;

class MarcasSmokeTest extends TestCase
{
    private static $idMarcaCreada = null;
    private $datosPrueba = [];

    protected function setUp(): void
    {
        // Definimos un payload válido para crear la marca (usando IDs que existan en tu BD)
        // Nota: Si los IDs 1 no existen en tu BD, cambia estos valores por unos reales.
        $this->datosPrueba = [
            'id_atleta'        => 9, 
            'id_sesion'        => 8, // Debe existir y el atleta debe estar 'Presente'
            'id_evento'        => null,
            'estilo'           => 'Libre',
            'distancia_m'      => 100,
            'tipo_piscina'     => '50m',
            'tiempo_final_seg' => '60.00',
            'fecha'            => '2026-11-09',//Fecha de la sesion o evento
            'splits'           => [25 => '15.00', 50 => '15.00', 75 => '15.00', 100 => '15.00'],
            'virajes'          => [],
            'observaciones'    => 'Prueba de humo automatizada SGRD'
        ];
    }

    public function test_CP_HUM_06_01_flujo_crud_completo(): void
    {
        $marca = new Marca();
        
        // ==========================================
        // 1. CREATE (Registrar)
        // ==========================================
        $marca->setAtributos($this->datosPrueba);
        $creado = $marca->getRegistrarMarca();
        
         if (!$creado) {
            $errores = $marca->obtenerErrores();
            $this->fail('FALLO en CREATE. Errores del modelo: ' . json_encode($errores, JSON_UNESCAPED_UNICODE));
        }

        $this->assertTrue($creado, 'FALLO en CREATE: No se pudo registrar la marca inicial.');
        
        // Guardamos el ID para las siguientes fases
        self::$idMarcaCreada = $marca->getCampo('id_marca');
        $this->assertNotNull(self::$idMarcaCreada, 'FALLO: No se retornó un ID de marca válido.');

        // ==========================================
        // 2. READ (Leer / Consultar)
        // ==========================================
        $marcaLeida = new Marca();
        $detalle = $marcaLeida->obtenerDetallePorId(self::$idMarcaCreada);
        
        $this->assertNotNull($detalle, 'FALLO en READ: No se encontró la marca recién creada.');
        $this->assertEquals('60.00', $detalle['tiempo_final_seg'], 'FALLO en READ: El tiempo no coincide.');
        $this->assertCount(4, $detalle['splits'], 'FALLO en READ: No se guardaron los 4 splits.');

        // ==========================================
        // 3. UPDATE (Actualizar)
        // ==========================================
        $datosActualizacion = $this->datosPrueba;
        $datosActualizacion['id_marca'] = self::$idMarcaCreada;
        $datosActualizacion['tiempo_final_seg'] = '58.50'; // Mejoramos el tiempo
        $datosActualizacion['splits'] = [25 => '14.50', 50 => '14.50', 75 => '14.50', 100 => '15.00']; // Ajustamos splits

        $marcaActualizar = new Marca();
        $marcaActualizar->setAtributos($datosActualizacion);
        $actualizado = $marcaActualizar->getActualizarMarca();
        
        $this->assertTrue($actualizado, 'FALLO en UPDATE: No se pudo actualizar la marca.');

        // Verificamos que el cambio se haya guardado
        $marcaVerificar = new Marca();
        $detalleActualizado = $marcaVerificar->obtenerDetallePorId(self::$idMarcaCreada);
        $this->assertEquals('58.50', $detalleActualizado['tiempo_final_seg'], 'FALLO en UPDATE: El tiempo no se modificó en la BD.');

        // ==========================================
        // 4. DELETE (Archivar / Borrado Lógico)
        // ==========================================
        $marcaEliminar = new Marca();
        $marcaEliminar->setAtributos([
            'id_marca' => self::$idMarcaCreada,
            'motivo_eliminacion' => 'Prueba de humo: limpieza de datos'
        ]);
        $eliminado = $marcaEliminar->getEliminarMarca();
        
        $this->assertTrue($eliminado, 'FALLO en DELETE: No se pudo archivar la marca.');

        // Verificamos que el registro ahora esté Inactivo
        $marcaVerificarBorrado = new Marca();
        $detalleBorrado = $marcaVerificarBorrado->obtenerDetallePorId(self::$idMarcaCreada);
        $this->assertEquals('Inactivo', $detalleBorrado['estado'], 'FALLO en DELETE: La marca no pasó a estado Inactivo.');
    }

    protected function tearDown(): void
    {
        // 🧹 LIMPIEZA TOTAL: Si por alguna razón el test falló antes del DELETE,
        // nos aseguramos de borrar físicamente el registro de la BD para no dejar basura.
        if (self::$idMarcaCreada) {
            try {
                // Como la prueba unitaria no tiene el objeto PDO expuesto, hacemos una conexión rápida
                $pdo = new \PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8', 'root', '');
                $pdo->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
                
                $pdo->exec("DELETE FROM marcas_splits WHERE id_marca = " . (int)self::$idMarcaCreada);
                $pdo->exec("DELETE FROM marcas_swolf WHERE id_marca = " . (int)self::$idMarcaCreada);
                $pdo->exec("DELETE FROM marcas WHERE id_marca = " . (int)self::$idMarcaCreada);
            } catch (\Exception $e) {
                // Silencioso, solo es limpieza
            }
        }
    }
}*/