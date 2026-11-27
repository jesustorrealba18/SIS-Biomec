<?php
/**
 * Stage 04 - Convierte resultados-ui.json (salida de selenium_ui_tests.py) a formato JUnit XML
 * (junit-ui.xml) para que Jenkins lo publique junto al resto de suites.
 */
$entrada = 'C:/xampp/htdocs/SIS-Biomec/docs/qa-evidencia/Interfaz-Selenium/resultados-ui.json';
$salida = 'C:/xampp/htdocs/SIS-Biomec/docs/qa-pipeline/resultados/junit-ui.xml';

if (!is_file($entrada)) {
    fwrite(STDERR, "No existe $entrada — ¿corrio selenium_ui_tests.py?" . PHP_EOL);
    exit(1);
}
$datos = json_decode(file_get_contents($entrada), true);
if (!is_array($datos) || !isset($datos['resultados'])) {
    fwrite(STDERR, "JSON invalido en $entrada" . PHP_EOL);
    exit(1);
}

$total = 0; $fallos = 0; $casos = '';
foreach ($datos['resultados'] as $r) {
    $total++;
    $fallo = ($r['resultado'] === 'DEFECTO');
    if ($fallo) { $fallos++; }
    $id = htmlspecialchars($r['id'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $nombre = htmlspecialchars($r['prueba'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $detalle = htmlspecialchars($r['detalle'] ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $evid = htmlspecialchars(basename($r['evidencia'] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $casos .= "    <testcase classname=\"SISBiomec.Interfaz.Selenium\" name=\"[{$id}] {$nombre}\" time=\"0\">\n";
    if ($fallo) {
        $casos .= "      <failure message=\"{$detalle}\" type=\"AssertionError\">Evidencia: {$evid}</failure>\n";
    } else {
        $casos .= "      <system-out>OK: {$detalle} | Evidencia: {$evid}</system-out>\n";
    }
    $casos .= "    </testcase>\n";
}

$xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
     . "<testsuites name=\"SISBiomec-UI-Selenium\" tests=\"{$total}\" failures=\"{$fallos}\" errors=\"0\" time=\"0\">\n"
     . "  <testsuite name=\"InterfazSelenium\" tests=\"{$total}\" failures=\"{$fallos}\" errors=\"0\" skipped=\"0\">\n"
     . $casos
     . "  </testsuite>\n"
     . "</testsuites>\n";

if (!is_dir(dirname($salida))) { mkdir(dirname($salida), 0777, true); }
file_put_contents($salida, $xml);
echo "junit-ui.xml generado: {$total} pruebas, {$fallos} fallos" . PHP_EOL;
exit(0);
