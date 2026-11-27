<?php
/**
 * Stage 05 - Verifica que no queden residuos de pruebas en la BD (gate de higiene).
 * Exit 0 = limpio; exit 1 = residuos encontrados (se listan).
 */
$checks = [
    ['atletas QA',        "SELECT COUNT(*) FROM atletas WHERE correo LIKE 'qaat%' OR correo LIKE 'qapm%' OR correo LIKE 'qabe%' OR correo LIKE 'qase%'"],
    ['registros_test QA', "SELECT COUNT(*) FROM registros_test WHERE observaciones LIKE 'QATF%' OR observaciones LIKE 'QAPM%' OR observaciones LIKE 'QABE%' OR observaciones LIKE 'QASE%'"],
    ['observaciones QA',  "SELECT COUNT(*) FROM observaciones_tecnicas WHERE observacion_texto LIKE 'QAOT%' OR observacion_texto LIKE 'QAPM%' OR observacion_texto LIKE 'QABE%' OR observacion_texto LIKE 'QASE%'"],
    ['macrociclos QA',    "SELECT COUNT(*) FROM macrociclos WHERE nombre LIKE 'QAPER-%' OR nombre LIKE 'QAPM-%' OR nombre LIKE 'QABE-%' OR nombre LIKE 'QASE-%'"],
    ['valores huerfanos', 'SELECT COUNT(*) FROM valores_test vt LEFT JOIN registros_test rt ON rt.id_registro_test = vt.id_registro_test WHERE rt.id_registro_test IS NULL AND vt.id_registro_test > 170'],
];
$sucio = 0;
try {
    $pdo = new PDO('mysql:host=localhost;dbname=sis_natacion', 'root', '');
    foreach ($checks as [$nombre, $sql]) {
        $n = (int)$pdo->query($sql)->fetchColumn();
        echo str_pad($nombre, 20) . ": {$n}" . PHP_EOL;
        if ($n > 0) { $sucio += $n; }
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'FALLO BD: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
$victima = 'C:/xampp/htdocs/SIS-Biomec/docs/qa-evidencia/Backend-Postman/victima-borrar.txt';
echo str_pad('victima restaurada', 20) . ': ' . (is_file($victima) ? 'SI' : 'NO') . PHP_EOL;
echo $sucio === 0 ? "GATE LIMPIEZA: APROBADO (0 residuos)" . PHP_EOL : "GATE LIMPIEZA: REPROBADO ({$sucio} residuos)" . PHP_EOL;
exit($sucio === 0 ? 0 : 1);
