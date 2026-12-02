<?php

namespace Tests\Selenium\Horarios;

if (!class_exists(\Tests\Selenium\BaseSeleniumTestCase::class)) {
    require_once __DIR__ . '/../BaseSeleniumTestCase.php';
}
if (!class_exists(\Tests\Selenium\Pages\HorariosPage::class)) {
    require_once __DIR__ . '/../Pages/HorariosPage.php';
}

use PDO;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\Selenium\BaseSeleniumTestCase;
use Tests\Selenium\Pages\HorariosPage;

#[TestDox('Horarios Caja Negra (Tests\Selenium\Horarios\HorarioCajaNegra)')]
class HorarioCajaNegraTest extends BaseSeleniumTestCase
{
    private HorariosPage $page;
    private static string $tablaHorario = 'bloques_horarios';
    private static string $columnaPk = 'id_bloque_horario';
    private static int $maxIdHorarioInicial = 0;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        try {
            $pdo = self::conectarBdHorarios();

            $tabla = $pdo->query("
                SELECT TABLE_NAME
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND COLUMN_NAME = 'dia_semana'
                LIMIT 1
            ")->fetchColumn();

            if (!$tabla) {
                $tabla = $pdo->query("
                    SELECT TABLE_NAME
                    FROM INFORMATION_SCHEMA.TABLES
                    WHERE TABLE_SCHEMA = DATABASE()
                      AND TABLE_TYPE = 'BASE TABLE'
                      AND TABLE_NAME LIKE '%horario%'
                    LIMIT 1
                ")->fetchColumn();
            }

            if ($tabla) {
                self::$tablaHorario = (string) $tabla;
            }

            $stmtPk = $pdo->prepare("
                SELECT COLUMN_NAME
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :tabla
                  AND COLUMN_KEY = 'PRI'
                LIMIT 1
            ");
            $stmtPk->execute([':tabla' => self::$tablaHorario]);
            $pk = $stmtPk->fetchColumn();
            if ($pk) {
                self::$columnaPk = (string) $pk;
            }

            self::$maxIdHorarioInicial = (int) $pdo
                ->query("SELECT COALESCE(MAX(`" . self::$columnaPk . "`), 0) FROM `" . self::$tablaHorario . "`")
                ->fetchColumn();
        } catch (\Throwable $e) {
            self::$maxIdHorarioInicial = 0;
        }
    }

    private static function conectarBdHorarios(): PDO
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
        $this->page = new HorariosPage($this->driver, self::$config['base_url'], $this->wait);
        $this->page->abrir();
    }

    protected function tearDown(): void
    {
        try {
            $pdo = self::conectarBdHorarios();
            $tabla = self::$tablaHorario;
            $pk = self::$columnaPk;

            $stmt = $pdo->prepare("DELETE FROM `{$tabla}` WHERE `{$pk}` > :maxId");
            $stmt->execute([':maxId' => self::$maxIdHorarioInicial]);
        } catch (\Throwable $e) {
            // No bloquear el cierre del navegador si falla la limpieza
        }

        parent::tearDown();
    }

    /**
     * Busca una combinación día + franja horaria libre en BD dentro de los días disponibles en el formulario.
     *
     * @param string[] $diasDisponibles
     * @return array{dia: string, inicio: string, fin: string}
     */
    private function buscarFranjaLibre(PDO $pdo, array $diasDisponibles): array
    {
        $tabla = self::$tablaHorario;

        $stmtCol = $pdo->prepare("
            SELECT COUNT(*)
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = :tabla
              AND COLUMN_NAME = 'activo'
        ");
        $stmtCol->execute([':tabla' => $tabla]);
        $tieneActivo = ((int) $stmtCol->fetchColumn()) > 0;

        $sql = $tieneActivo
            ? "SELECT dia_semana, hora_inicio, hora_fin FROM `{$tabla}` WHERE activo = 1"
            : "SELECT dia_semana, hora_inicio, hora_fin FROM `{$tabla}`";
        $existentes = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $franjasCandidatas = [
            ['10:00', '11:30'],
            ['11:30', '13:00'],
            ['14:00', '15:30'],
            ['15:30', '17:00'],
            ['17:00', '18:30'],
            ['07:00', '08:30'],
            ['08:30', '10:00'],
            ['18:30', '20:00'],
        ];

        $diasOrdenados = !empty($diasDisponibles) ? $diasDisponibles : ['Martes'];

        foreach ($diasOrdenados as $dia) {
            foreach ($franjasCandidatas as [$inicio, $fin]) {
                $solapa = false;
                foreach ($existentes as $fila) {
                    if (mb_strtolower(trim((string) $fila['dia_semana'])) !== mb_strtolower(trim($dia))) {
                        continue;
                    }
                    $regInicio = substr((string) $fila['hora_inicio'], 0, 5);
                    $regFin = substr((string) $fila['hora_fin'], 0, 5);

                    if ($inicio < $regFin && $fin > $regInicio) {
                        $solapa = true;
                        break;
                    }
                }

                if (!$solapa) {
                    return [
                        'dia'    => $dia,
                        'inicio' => $inicio,
                        'fin'    => $fin,
                    ];
                }
            }
        }

        return [
            'dia'    => $diasOrdenados[0],
            'inicio' => '21:00',
            'fin'    => '22:00',
        ];
    }

    #[Test]
    #[TestDox('CP-CN-05.01: Abrir modal de registro de horario despliega día y horas de inicio/fin')]
    public function cp_cn_05_01_modal_registro_despliega_campos(): void
    {
        $this->page->abrirModalNuevoHorario();

        $this->assertTrue($this->page->modalHorarioVisible(), 'El modal #modalHorario debe abrirse');

        $noVisibles = $this->page->obtenerCamposNoVisibles();
        $this->assertSame(
            [],
            $noVisibles,
            'Los siguientes campos no están visibles en #modalHorario: ' . implode(', ', $noVisibles)
        );
    }

    #[Test]
    #[TestDox('CP-CN-05.02: Registrar bloque horario sin solapamiento muestra confirmación exitosa y persiste en BD')]
    public function cp_cn_05_02_registrar_horario_exitoso(): void
    {
        $pdo = self::conectarBdHorarios();

        $this->page->abrirModalNuevoHorario();
        $diasDisponibles = $this->page->obtenerDiasDisponibles();
        $franja = $this->buscarFranjaLibre($pdo, $diasDisponibles);

        $this->page->llenarFormularioHorario($franja['dia'], $franja['inicio'], $franja['fin']);
        $this->page->guardarHorario();

        $alerta = $this->page->obtenerAlertaSwal();
        $this->assertMatchesRegularExpression(
            '/Transacción Exitosa|Correcto|Éxito/i',
            $alerta['titulo'],
            "Se esperaba alerta de éxito y se obtuvo: [{$alerta['titulo']}] - {$alerta['mensaje']}"
        );

        $this->page->cerrarAlertaSwal();

        $tabla = self::$tablaHorario;
        $pk = self::$columnaPk;
        $maxActual = (int) $pdo
            ->query("SELECT COALESCE(MAX(`{$pk}`), 0) FROM `{$tabla}`")
            ->fetchColumn();

        $this->assertGreaterThan(
            self::$maxIdHorarioInicial,
            $maxActual,
            "No se detectó nuevo registro en `{$tabla}` (inicial: " . self::$maxIdHorarioInicial . ", actual: {$maxActual})."
        );
    }
}