<?php
ob_start();

use GrupoProyecto\SisBiomec\modelo\Atleta;
use GrupoProyecto\SisBiomec\seguridad\Autorizacion;
use GrupoProyecto\SisBiomec\inteligencia\ExpertoCliente;
use GrupoProyecto\SisBiomec\inteligencia\ExpertoException;
use GrupoProyecto\SisBiomec\inteligencia\FeatureExtractor;
use GrupoProyecto\SisBiomec\inteligencia\RepositorioEvaluaciones;

/*
 * Sistema Experto (Componente Inteligente)
 * Vista + acciones JSON que integran el monolito con el microservicio
 * de IA simbolica (servicio-experto, Python/FastAPI):
 *   GET  ?p=sistemaExperto&accion=estadoInicial  -> feed, KPIs e historico
 *   POST ?p=sistemaExperto&accion=evaluar        -> ejecuta el motor y persiste
 */

if (empty($_SESSION['id'])) {
    if (empty($_GET['accion'])) {
        header('Location: ?p=login');
        exit;
    }
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sesion no iniciada.']);
    exit;
}

$accion = $_GET['accion'] ?? '';

/**
 * Construye el payload completo del modulo (feed, KPIs, historico, selects).
 */
function sistemaExpertoEstadoInicial(RepositorioEvaluaciones $repo, ExpertoCliente $cliente): array {
    $feed = [];
    foreach ($repo->feedUltimo() as $fila) {
        $datos = is_array($fila['datos'] ?? null) ? $fila['datos'] : null;
        if ($datos === null) {
            continue;
        }
        $feed[] = [
            'id_atleta'       => (int)$fila['id_atleta'],
            'nombre'          => $datos['nombre'] ?? ('Atleta ' . $fila['id_atleta']),
            'categoria'       => $datos['categoria'] ?? null,
            'indice_riesgo'   => (int)$fila['indice_riesgo'],
            'fecha'           => $fila['fecha_evaluacion'],
            'motor'           => $fila['motor'],
            'recomendaciones' => $datos['recomendaciones'] ?? [],
        ];
    }

    // KPIs derivados del feed
    $alertas = 0;
    $avisos = 0;
    $infos = 0;
    $atletasEnRiesgo = 0;
    foreach ($feed as $f) {
        if ($f['indice_riesgo'] >= 34) {
            $atletasEnRiesgo++;
        }
        foreach ($f['recomendaciones'] as $r) {
            if (($r['severidad'] ?? '') === 'alerta') $alertas++;
            elseif (($r['severidad'] ?? '') === 'aviso') $avisos++;
            else $infos++;
        }
    }

    // Indice de equipo + variacion vs semana previa (desde historico)
    $historico = $repo->historico(70);
    $indiceEquipo = null;
    $deltaSemana = null;
    $recientes = [];
    $previos = [];
    $hoyTs = strtotime(date('Y-m-d'));
    foreach ($historico as $h) {
        $edadDias = ($hoyTs - strtotime($h['fecha'])) / 86400;
        if ($edadDias <= 7) {
            $recientes[] = (int)$h['indice'];
        } elseif ($edadDias <= 14) {
            $previos[] = (int)$h['indice'];
        }
    }
    if (!empty($recientes)) {
        $indiceEquipo = (int)round(array_sum($recientes) / count($recientes));
    }
    if (!empty($recientes) && !empty($previos)) {
        $previo = array_sum($previos) / count($previos);
        if ($previo > 0) {
            $deltaSemana = (int)round(((array_sum($recientes) / count($recientes)) - $previo) / $previo * 100, 0);
            $deltaSemana = max(-100, min(100, $deltaSemana));
        }
    }

    return [
        'ok' => true,
        'servicio_online' => $cliente->disponible(),
        'atletas' => $repo->atletasSelect(),
        'feed' => $feed,
        'kpis' => [
            'alertas_activas' => $alertas,
            'atletas_en_riesgo' => $atletasEnRiesgo,
            'recomendaciones_vigentes' => $alertas + $avisos + $infos,
            'detalle' => "{$alertas} alertas · {$avisos} avisos · {$infos} infos",
            'indice_equipo' => $indiceEquipo,
            'delta_semana' => $deltaSemana,
        ],
        'historico' => $historico,
    ];
}

/**
 * Ejecuta una evaluacion batch contra el microservicio y persiste todo.
 */
function sistemaExpertoEvaluar(RepositorioEvaluaciones $repo, FeatureExtractor $extractor, ExpertoCliente $cliente, ?string $fechaRef = null): array {
    $ids = $repo->idsAtletasActivos();
    if (empty($ids)) {
        throw new ExpertoException('No hay atletas activos para evaluar.');
    }

    $facts = $extractor->obtenerFactsBatch($ids, $fechaRef);
    if (empty($facts)) {
        throw new ExpertoException('No se pudieron extraer features de los atletas.');
    }

    $respuesta = $cliente->evaluar($facts);

    foreach ($respuesta['resultados'] as $resultado) {
        $repo->guardarEvaluacion($resultado, $fechaRef);
        $factsAtleta = null;
        foreach ($facts as $f) {
            if ((int)$f['id_atleta'] === (int)$resultado['id_atleta']) {
                $factsAtleta = $f;
                break;
            }
        }
        foreach ($resultado['recomendaciones'] ?? [] as $rec) {
            $repo->logDisparo(
                isset($rec['id_regla']) ? (int)$rec['id_regla'] : null,
                (int)$resultado['id_atleta'],
                $factsAtleta ?? [],
                (string)($rec['descripcion'] ?? '')
            );
        }
    }

    return $respuesta;
}

// =====================================================================
// RUTAS JSON (patron de los demas controladores del sistema)
// =====================================================================
if ($accion === 'estadoInicial') {
    header('Content-Type: application/json');
    $repo = new RepositorioEvaluaciones();
    $cliente = new ExpertoCliente();
    echo json_encode(sistemaExpertoEstadoInicial($repo, $cliente), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($accion === 'evaluar') {
    header('Content-Type: application/json');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'Metodo no permitido.']);
        exit;
    }
    if (!Autorizacion::verificar('sistemaExperto', 'ver')) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'No tienes permiso para ejecutar el motor.']);
        exit;
    }

    $repo = new RepositorioEvaluaciones();
    $extractor = new FeatureExtractor();
    $cliente = new ExpertoCliente();

    try {
        $respuesta = sistemaExpertoEvaluar($repo, $extractor, $cliente);
        $estado = sistemaExpertoEstadoInicial($repo, $cliente);
        $estado['evaluacion'] = [
            'motor' => $respuesta['motor'] ?? 'simbolico',
            'fuente_reglas' => $respuesta['fuente_reglas'] ?? null,
            'total_reglas' => $respuesta['total_reglas'] ?? 0,
            'reglas_disparadas' => $respuesta['reglas_disparadas'] ?? 0,
            'atletas_evaluados' => count($respuesta['resultados'] ?? []),
        ];
        echo json_encode($estado, JSON_UNESCAPED_UNICODE);
    } catch (ExpertoException $e) {
        http_response_code(503);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// =====================================================================
// VISTA (pagina completa)
// =====================================================================
$objAtleta = new Atleta();
$atletas = $objAtleta->listar();

require_once 'vista/sistemaExperto.php';
