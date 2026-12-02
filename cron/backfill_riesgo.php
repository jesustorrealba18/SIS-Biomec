<?php
// cron/backfill_riesgo.php
// Genera el historico de evaluaciones del Sistema Experto (8 semanas)
// evaluando los datos existentes "as of" cada semana pasada.
//
// Uso:
//   php cron/backfill_riesgo.php           -> agrega evaluaciones semanales
//   php cron/backfill_riesgo.php --reset   -> borra evaluaciones/log previos y regenera
require_once __DIR__ . '/../vendor/autoload.php';

use Dotenv\Dotenv;
use GrupoProyecto\SisBiomec\inteligencia\ExpertoCliente;
use GrupoProyecto\SisBiomec\inteligencia\FeatureExtractor;
use GrupoProyecto\SisBiomec\inteligencia\RepositorioEvaluaciones;

$dotenv = Dotenv::createImmutable(__DIR__ . '/../');
$dotenv->load();

$reset = in_array('--reset', $argv ?? [], true);

$repo = new RepositorioEvaluaciones();
$extractor = new FeatureExtractor();
$cliente = new ExpertoCliente();

if (!$cliente->disponible()) {
    exit("[backfill] El microservicio Sistema Experto no responde. Levantalo con C:\\xampp\\servicio-experto\\start-experto.bat\n");
}

if ($reset) {
    $pdo = $repo->getConex1();
    $pdo->exec('DELETE FROM evaluaciones_experto');
    $pdo->exec('DELETE FROM reglas_log');
    echo "[backfill] Evaluaciones y log previos eliminados.\n";
}

$ids = $repo->idsAtletasActivos();
if (empty($ids)) {
    exit("[backfill] No hay atletas activos.\n");
}
echo '[backfill] Evaluando ' . count($ids) . " atletas...\n";

$semanas = [7, 6, 5, 4, 3, 2, 1];
foreach ($semanas as $w) {
    $dias = $w * 7;
    $ref = date('Y-m-d', strtotime("-{$dias} days"));
    $facts = $extractor->obtenerFactsBatch($ids, $ref);
    if (empty($facts)) {
        echo "[backfill] S-$w: sin features, omitido\n";
        continue;
    }
    $respuesta = $cliente->evaluar($facts);
    $disparos = 0;
    foreach ($respuesta['resultados'] as $resultado) {
        $repo->guardarEvaluacion($resultado, $ref);
        $disparos += count($resultado['recomendaciones'] ?? []);
    }
    echo "[backfill] S-$w ($ref): " . count($respuesta['resultados']) . " atletas, $disparos disparos\n";
}

// Evaluacion de hoy (fecha actual)
$facts = $extractor->obtenerFactsBatch($ids);
$respuesta = $cliente->evaluar($facts);
$disparos = 0;
foreach ($respuesta['resultados'] as $resultado) {
    $repo->guardarEvaluacion($resultado);
    foreach ($resultado['recomendaciones'] ?? [] as $rec) {
        $factsAtleta = null;
        foreach ($facts as $f) {
            if ((int)$f['id_atleta'] === (int)$resultado['id_atleta']) {
                $factsAtleta = $f;
                break;
            }
        }
        $repo->logDisparo($rec['id_regla'] ?? null, (int)$resultado['id_atleta'], $factsAtleta ?? [], (string)($rec['descripcion'] ?? ''));
    }
    $disparos += count($resultado['recomendaciones'] ?? []);
}
echo "[backfill] Hoy: " . count($respuesta['resultados']) . " atletas, $disparos disparos\n";
echo "[backfill] Historico completo: " . count($repo->historico(70)) . " evaluaciones en 70 dias\n";
