<?php
/**
 * Gate de residuos: verifica que las campañas de pruebas no dejaron filas en las BD.
 * Exit 0 = limpio; exit 1 = residuos encontrados (se listan).
 */
$checks = [
    ['atletas QA [DEV]',        'sis_natacion',       "SELECT COUNT(*) FROM atletas WHERE correo LIKE 'TESTPRUEBA%' OR correo LIKE 'qaatleta%' OR correo LIKE 'qaat%' OR correo LIKE 'qapm%' OR correo LIKE 'qabe%' OR correo LIKE 'qase%' OR nombres LIKE 'QA Cadena%'"],
    ['registros_test QA [DEV]', 'sis_natacion',       "SELECT COUNT(*) FROM registros_test WHERE observaciones LIKE 'QATF%' OR observaciones LIKE 'QAPM%' OR observaciones LIKE 'QABE%' OR observaciones LIKE 'QASE%'"],
    ['observaciones QA [DEV]',  'sis_natacion',       "SELECT COUNT(*) FROM observaciones_tecnicas WHERE observacion_texto LIKE 'QAOT%' OR observacion_texto LIKE 'QAPM%' OR observacion_texto LIKE 'QABE%' OR observacion_texto LIKE 'QASE%'"],
    ['macrociclos QA [DEV]',    'sis_natacion',       "SELECT COUNT(*) FROM macrociclos WHERE nombre LIKE 'QAPER-%' OR nombre LIKE 'QAPM-%' OR nombre LIKE 'QABE-%' OR nombre LIKE 'QASE-%'"],
    ['eventos QA [DEV]',        'sis_natacion',       "SELECT COUNT(*) FROM eventos WHERE nombre LIKE 'TESTPRUEBA%' OR nombre LIKE 'QAPM%'"],
    ['tipos/personalizados [DEV]', 'sis_natacion',    "SELECT COUNT(*) FROM tipos_test_predefinidos WHERE nombre LIKE 'TESTPRUEBA%' OR nombre LIKE 'QATF%'"],
    ['usuarios QA [SEG]',       'sis_seguridad',      "SELECT COUNT(*) FROM usuarios WHERE correo LIKE 'TESTPRUEBA%' OR nombres LIKE 'TESTPRUEBA%'"],
    ['atletas QA [TEST]',       'sis_natacion_test',  "SELECT COUNT(*) FROM atletas WHERE correo LIKE 'TESTPRUEBA%' OR nombres LIKE 'QA Cadena%'"],
    ['registros QA [TEST]',     'sis_natacion_test',  "SELECT COUNT(*) FROM registros_test WHERE observaciones LIKE 'QATF%' OR observaciones LIKE 'QAPM%' OR observaciones LIKE 'QABE%' OR observaciones LIKE 'QASE%'"],
    ['usuarios QA [SEG TEST]',  'sis_seguridad_test', "SELECT COUNT(*) FROM usuarios WHERE correo LIKE 'TESTPRUEBA%' OR nombres LIKE 'TESTPRUEBA%'"],
];
$sucio = 0;
try {
    foreach ($checks as [$nombre, $db, $sql]) {
        $pdo = new PDO("mysql:host=localhost;dbname=$db", 'root', '');
        $n = (int)$pdo->query($sql)->fetchColumn();
        echo str_pad($nombre, 26) . ": {$n}" . PHP_EOL;
        $sucio += $n;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'FALLO BD: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
echo $sucio === 0 ? "GATE RESIDUOS: APROBADO (0 residuos)" . PHP_EOL : "GATE RESIDUOS: REPROBADO ({$sucio} residuos)" . PHP_EOL;
exit($sucio === 0 ? 0 : 1);
