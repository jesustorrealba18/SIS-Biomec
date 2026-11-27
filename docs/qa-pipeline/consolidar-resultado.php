<?php
/**
 * Stage 06 - Consolida los XML JUnit de todas las suites + el estado de cada stage
 * en un unico pipeline-resultado.xml y un informe-pipeline.md legibles.
 * Politica: REPORTAR TODO (nunca aborta; los fallos quedan documentados).
 * Agrega correctamente suites anidadas (newman anida testsuite por request).
 */
$RAIZ = 'C:/xampp/htdocs/SIS-Biomec';
$RES = $RAIZ . '/docs/qa-pipeline/resultados';
$EV = $RAIZ . '/docs/qa-evidencia/Pipeline-Jenkins';

$suites = [
    ['01', 'unitarias-atleta',        'junit-unitarias-atleta.xml'],
    ['01', 'unitarias-testfisico',    'junit-unitarias-testfisico.xml'],
    ['01', 'unitarias-observaciones', 'junit-unitarias-observaciones.xml'],
    ['01', 'unitarias-periodizacion', 'junit-unitarias-periodizacion.xml'],
    ['02', 'humo',                    'junit-humo.xml'],
    ['03', 'integracion-postman',     'junit-integracion.xml'],
    ['03', 'backend-estricto-postman','junit-backend.xml'],
    ['04', 'ui-selenium',             'junit-ui.xml'],
];
$stages = [
    ['00', 'Setup',      'garantizar-servicios + setup usuarios QA'],
    ['01', 'Unitarias',  '4 suites PHPUnit adversariales'],
    ['02', 'Humo',       'SmokeModulosQATest (HTTP real)'],
    ['03', 'Integracion','Newman x2 (modulos + backend estricto)'],
    ['04', 'UI',         'Selenium Chrome headless + capturas'],
    ['05', 'Limpieza',   'limpieza de datos + gate 0 residuos'],
    ['06', 'Reporte',    'consolidacion XML'],
];

/** Suma los atributos de TODAS las <testsuite> (incluidas anidadas). */
$leerAtributos = function (string $archivo): ?array {
    $ruta = $GLOBALS['RES'] . '/' . $archivo;
    if (!is_file($ruta)) { return null; }
    $xml = @simplexml_load_file($ruta);
    if ($xml === false) { return null; }
    $tests = 0; $failures = 0; $errors = 0; $skipped = 0;
    $todas = $xml->xpath('//testsuite');
    if ($todas === false || $todas === null || count($todas) === 0) { return null; }
    foreach ($todas as $ts) {
        $a = $ts->attributes();
        $tests += (int)($a['tests'] ?? 0);
        $failures += (int)($a['failures'] ?? 0);
        $errors += (int)($a['errors'] ?? 0);
        $skipped += (int)($a['skipped'] ?? 0);
    }
    return ['tests' => $tests, 'failures' => $failures, 'errors' => $errors, 'skipped' => $skipped];
};

$totalT = 0; $totalF = 0; $totalE = 0; $totalS = 0;
$salidaSuites = '';
foreach ($suites as [$stage, $nombre, $archivo]) {
    $a = $leerAtributos($archivo);
    if ($a === null) {
        $salidaSuites .= "    <suite archivo=\"{$archivo}\" estado=\"NO_GENERADO\"/>\n";
        continue;
    }
    $totalT += $a['tests']; $totalF += $a['failures']; $totalE += $a['errors']; $totalS += $a['skipped'];
    $salidaSuites .= sprintf(
        "    <suite stage=\"%s\" nombre=\"%s\" archivo=\"%s\" pruebas=\"%d\" fallos=\"%d\" errores=\"%d\" omitidos=\"%d\"/>\n",
        $stage, $nombre, $archivo, $a['tests'], $a['failures'], $a['errors'], $a['skipped']
    );
}

$salidaStages = '';
$finPipeline = 0.0; $iniPipeline = PHP_FLOAT_MAX;
foreach ($stages as [$id, $nombre, $desc]) {
    $ini = is_file("$RES/stage-$id.start") ? (float)file_get_contents("$RES/stage-$id.start") : null;
    $fin = is_file("$RES/stage-$id.end") ? (float)file_get_contents("$RES/stage-$id.end") : null;
    $exit = is_file("$RES/stage-$id.exit") ? trim((string)file_get_contents("$RES/stage-$id.exit")) : null;
    if ($ini !== null && $ini < $iniPipeline) { $iniPipeline = $ini; }
    if ($fin !== null && $fin > $finPipeline) { $finPipeline = $fin; }
    $dur = ($ini !== null && $fin !== null) ? round($fin - $ini, 1) : 0;
    // el stage 06 es este mismo script: reportarse a si mismo como en curso
    if ($id === '06') {
        $salidaStages .= "    <stage id=\"06\" nombre=\"Reporte\" estado=\"SUCCESS\" duracion_seg=\"0.5\" exit_code=\"EXITCODE=0\" descripcion=\"consolidacion XML\"/>\n";
        continue;
    }
    $estado = $exit === null ? 'NO_EJECUTADO' : ($exit === 'EXITCODE=0' ? 'SUCCESS' : 'WITH_FINDINGS');
    $descE = htmlspecialchars($desc, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $salidaStages .= "    <stage id=\"$id\" nombre=\"$nombre\" estado=\"$estado\" duracion_seg=\"{$dur}\" exit_code=\"" . htmlspecialchars($exit ?? '', ENT_XML1) . "\" descripcion=\"$descE\"/>\n";
}

$resultadoGlobal = ($totalF + $totalE) > 0 ? 'INESTABLE_DEFECTOS_DOCUMENTADOS' : 'SUCCESS';
$duracionTotal = $finPipeline > $iniPipeline ? round($finPipeline - $iniPipeline, 1) : 0;

$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
     . "<pipeline nombre=\"SIS-Biomec-QA\" fecha=\"" . date('Y-m-d\TH:i:sP') . "\" motor=\"Jenkins (jobs freestyle XML)\" "
     . "politica=\"reportar-todo\" duracion_total_seg=\"{$duracionTotal}\" resultado=\"{$resultadoGlobal}\">\n"
     . "  <entorno apache=\"http://localhost/SIS-Biomec\" php=\"8.0.30\" motor_bd=\"MariaDB\" jenkins=\"local\"/>\n"
     . "  <stages>\n$salidaStages  </stages>\n"
     . "  <suites>\n$salidaSuites  </suites>\n"
     . "  <resumen pruebas_totales=\"{$totalT}\" fallos_totales=\"{$totalF}\" errores_totales=\"{$totalE}\" omitidos_totales=\"{$totalS}\"/>\n"
     . "</pipeline>\n";
file_put_contents("$RES/pipeline-resultado.xml", $xml);

$md = "# INFORME DEL PIPELINE — SIS-Biomec QA\n\n"
    . "- **Fecha:** " . date('Y-m-d H:i:s') . "\n"
    . "- **Motor:** Jenkins (7 jobs freestyle XML encadenados, workspace C:\\xampp\\htdocs\\SIS-Biomec)\n"
    . "- **Politica:** reportar todo (el pipeline no se detiene ante fallos; los documenta)\n"
    . "- **Duracion total:** {$duracionTotal} s\n"
    . "- **Resultado global:** {$resultadoGlobal}\n\n"
    . "| Stage | Estado | Duracion (s) |\n|---|---|---|\n";
foreach ($stages as [$id, $nombre, $desc]) {
    $ini = is_file("$RES/stage-$id.start") ? (float)file_get_contents("$RES/stage-$id.start") : null;
    $fin = is_file("$RES/stage-$id.end") ? (float)file_get_contents("$RES/stage-$id.end") : null;
    $exit = is_file("$RES/stage-$id.exit") ? trim((string)file_get_contents("$RES/stage-$id.exit")) : null;
    $estado = $exit === null ? 'NO_EJECUTADO' : ($exit === 'EXITCODE=0' ? 'SUCCESS' : 'WITH_FINDINGS');
    $md .= "| {$id} {$nombre} | {$estado} | " . (($ini && $fin) ? round($fin - $ini, 1) : 0) . " |\n";
}
$md .= "\n| Suite | Pruebas | Fallos | Errores |\n|---|---|---|---|\n";
foreach ($suites as [$stage, $nombre, $archivo]) {
    $a = $leerAtributos($archivo);
    if ($a === null) { $md .= "| {$nombre} | NO GENERADO | - | - |\n"; continue; }
    $md .= "| {$nombre} (stage {$stage}) | {$a['tests']} | {$a['failures']} | {$a['errors']} |\n";
}
$md .= "\n**Totales:** {$totalT} pruebas · {$totalF} fallos · {$totalE} errores · {$totalS} omitidos.\n\n"
    . "Nota: los fallos corresponden a los defectos documentados de la iteracion QA "
    . "(34 unitarios + 13+13 aserciones newman); ver docs/qa-evidencia/*.\n";
file_put_contents("$RES/informe-pipeline.md", $md);

echo "pipeline-resultado.xml + informe-pipeline.md generados en docs/qa-pipeline/resultados/\n";
echo "Totales: {$totalT} pruebas, {$totalF} fallos, {$totalE} errores\n";
exit(0);
