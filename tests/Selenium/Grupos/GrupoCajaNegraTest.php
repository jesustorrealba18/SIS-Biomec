<?php

namespace Tests\Selenium\Grupos;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\GruposPage::class)) {
    require_once __DIR__ . '/../Pages/GruposPage.php';
}

use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\GruposPage;

#[TestDox('Grupos Caja Negra (Tests\Selenium\Grupos\GrupoCajaNegra)')]
class GrupoCajaNegraTest extends BaseSeleniumTestCase
{
    private GruposPage $page;
    private static int $maxIdGrupoInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            self::$maxIdGrupoInicial = (int) self::conectarBdGrupos()
                ->query('SELECT COALESCE(MAX(id_grupo), 0) FROM grupos_entrenamiento')
                ->fetchColumn();
        } catch (\Throwable $e) {
            self::$maxIdGrupoInicial = 0;
        }
    }

    private static function conectarBdGrupos(): PDO
    {
        $db = self::$config['db'];
        return new PDO(
            "mysql:host={$db['host']};dbname={$db['name']};charset=utf8mb4",
            $db['user'],
            $db['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->page = new GruposPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

    protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBdGrupos();

            if (self::$maxIdGrupoInicial > 0) {
                $stmtRel = $pdo->prepare('DELETE FROM grupo_atleta WHERE id_grupo > :maxId');
                $stmtRel->execute([':maxId' => self::$maxIdGrupoInicial]);

                $stmtGrp = $pdo->prepare('DELETE FROM grupos_entrenamiento WHERE id_grupo > :maxId');
                $stmtGrp->execute([':maxId' => self::$maxIdGrupoInicial]);
            }

            $pdo->exec("
                DELETE ga FROM grupo_atleta ga
                INNER JOIN grupos_entrenamiento g ON ga.id_grupo = g.id_grupo
                WHERE g.nombre LIKE 'Grupo Test %'
            ");
            $pdo->exec("DELETE FROM grupos_entrenamiento WHERE nombre LIKE 'Grupo Test %'");
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        parent::tearDown();
    }

    #[Test]
    #[TestDox('CP-CN-01.01: Registrar grupo de entrenamiento muestra confirmación exitosa y persiste en BD')]
    public function cp_cn_01_01_crear_grupo_entrenamiento_exitoso(): void
    {
        $nombreGrupo = 'Grupo Test ' . date('His') . random_int(10, 99);

        $this->page->abrirModalNuevoGrupo();
        $this->assertTrue($this->page->modalGrupoVisible(), 'El modal #modalGrupo debe abrirse');

        $this->page->llenarFormularioGrupo($nombreGrupo, 'Grupo de prueba Selenium.');
        $this->page->guardarGrupo();

        $alerta = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Transacción Exitosa|Correcto|Éxito/i',
            $alerta['titulo'],
            "Se esperaba alerta de éxito y se obtuvo: [{$alerta['titulo']}] - {$alerta['mensaje']}"
        );
        $this->page->cerrarAlertaSwal();

        $stmt = self::conectarBdGrupos()->prepare(
            'SELECT COUNT(*) FROM grupos_entrenamiento WHERE nombre = :nombre AND activo = 1'
        );
        $stmt->execute([':nombre' => $nombreGrupo]);
        $this->assertSame(
            1,
            (int) $stmt->fetchColumn(),
            "El grupo '{$nombreGrupo}' debe persistir activo en grupos_entrenamiento"
        );
    }

    #[Test]
    #[TestDox('CP-CN-01.02: Crear grupo y asignar atleta disponible desde la tabla vincula al atleta en BD')]
    public function cp_cn_01_02_crear_grupo_y_asignar_atleta(): void
    {
        $nombreGrupo = 'Grupo Test ' . date('His') . random_int(10, 99);

        // 1. Crear el grupo
        $this->page->abrirModalNuevoGrupo();
        $this->page->llenarFormularioGrupo($nombreGrupo, 'Grupo de prueba Selenium con atleta.');
        $this->page->guardarGrupo();

        $alertaCreacion = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Transacción Exitosa|Correcto|Éxito/i',
            $alertaCreacion['titulo'],
            "Fallo al crear el grupo: [{$alertaCreacion['titulo']}] - {$alertaCreacion['mensaje']}"
        );
        $this->page->cerrarAlertaSwal();

        // 2. Abrir modal de asignación de atletas para el grupo creado y vincular el primer atleta libre
        $this->page->abrirModalAsignacionParaGrupo($nombreGrupo);
        $idAtletaSeleccionado = $this->page->seleccionarPrimerAtletaDisponible();
        $this->page->guardarAsignacion();

        $alertaAsignacion = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Asignación Exitosa|Transacción Exitosa|Correcto|Éxito/i',
            $alertaAsignacion['titulo'],
            "Se esperaba alerta de asignación exitosa y se obtuvo: [{$alertaAsignacion['titulo']}] - {$alertaAsignacion['mensaje']}"
        );
        $this->page->cerrarAlertaSwal();

        // 3. Verificar en BD la relación en grupo_atleta
        $stmt = self::conectarBdGrupos()->prepare("
            SELECT COUNT(*)
            FROM grupo_atleta ga
            INNER JOIN grupos_entrenamiento g ON ga.id_grupo = g.id_grupo
            WHERE g.nombre = :nombre AND ga.id_atleta = :id_atleta
        ");
        $stmt->execute([
            ':nombre'    => $nombreGrupo,
            ':id_atleta' => (int) $idAtletaSeleccionado,
        ]);

        $this->assertSame(
            1,
            (int) $stmt->fetchColumn(),
            "El atleta ID {$idAtletaSeleccionado} debe quedar vinculado al grupo '{$nombreGrupo}' en grupo_atleta"
        );
    }
}