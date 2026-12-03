<?php
/**
 * LIMPIADOR de residuos QA (prefijos de campañas) en dev y test.
 * Solo borra filas con los prefijos de prueba documentados; nunca datos reales.
 * Uso: php docs/qa-pipeline/limpiar-residuos.php
 */
$borrados = 0;
function borrar(PDO $pdo, string $db, string $sql, array $params = []): void {
    global $borrados;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $borrados += $stmt->rowCount();
    } catch (Throwable $e) {
        echo "AVISO [$db]: " . substr($e->getMessage(), 0, 100) . "\n";
    }
}

foreach (['sis_natacion', 'sis_natacion_test'] as $db) {
    $p = new PDO("mysql:host=localhost;dbname=$db", 'root', '');
    // hijos antes que padres
    borrar($p, $db, "DELETE FROM valores_test WHERE id_registro_test IN (SELECT id_registro_test FROM registros_test WHERE observaciones LIKE 'QATF%' OR observaciones LIKE 'QAOT%' OR observaciones LIKE 'QAPM%' OR observaciones LIKE 'QABE%' OR observaciones LIKE 'QASE%' OR id_atleta = 99999999)");
    borrar($p, $db, "DELETE FROM registros_test WHERE observaciones LIKE 'QATF%' OR observaciones LIKE 'QAOT%' OR observaciones LIKE 'QAPM%' OR observaciones LIKE 'QABE%' OR observaciones LIKE 'QASE%' OR id_atleta = 99999999");
    borrar($p, $db, "DELETE FROM observaciones_tecnicas WHERE id_atleta = 99999999 OR observacion_texto LIKE 'QAOT%' OR observacion_texto LIKE 'QAPM%' OR observacion_texto LIKE 'QABE%' OR observacion_texto LIKE 'QASE%'");
    borrar($p, $db, "DELETE FROM macrociclos WHERE nombre LIKE 'QAPER-%' OR nombre LIKE 'QAPM-%' OR nombre LIKE 'QABE-%' OR nombre LIKE 'QASE-%' OR nombre LIKE 'TESTPRUEBA%'");
    borrar($p, $db, "DELETE FROM eventos WHERE nombre LIKE 'TESTPRUEBA%' OR nombre LIKE 'QAPM%'");
    borrar($p, $db, "DELETE FROM aspectos_tecnicos WHERE nombre LIKE 'TESTPRUEBA%'");
    borrar($p, $db, "DELETE FROM variables_test WHERE id_tipo_test IN (SELECT id_tipo_test FROM tipos_test_predefinidos WHERE nombre LIKE 'TESTPRUEBA%' OR nombre LIKE 'QATF%')");
    borrar($p, $db, "DELETE FROM tipos_test_predefinidos WHERE nombre LIKE 'TESTPRUEBA%' OR nombre LIKE 'QATF%'");
    borrar($p, $db, "DELETE FROM tests_personalizados WHERE nombre LIKE 'TESTPRUEBA%' OR nombre LIKE 'QATF%'");
    // atletas QA (datos medicos por CASCADE)
    borrar($p, $db, "DELETE FROM atletas WHERE correo LIKE 'TESTPRUEBA%' OR correo LIKE 'qaatleta%' OR correo LIKE 'qaat%' OR correo LIKE 'qapm%' OR correo LIKE 'qabe%' OR correo LIKE 'qase%' OR nombres LIKE 'QA Cadena%' OR nombres = 'QA'");
    echo "[$db] filas borradas: {$borrados}\n";
    $borrados = 0;
}
foreach (['sis_seguridad', 'sis_seguridad_test'] as $db) {
    $p = new PDO("mysql:host=localhost;dbname=$db", 'root', '');
    borrar($p, $db, "DELETE FROM usuarios WHERE correo LIKE 'TESTPRUEBA%' OR nombres LIKE 'TESTPRUEBA%'");
    echo "[$db] usuarios borrados: {$borrados}\n";
    $borrados = 0;
}

// ---------------------------------------------------------------------
// BD de prueba: atletas QA huérfanos (primero sus hijos con FK)
// ---------------------------------------------------------------------
$p = new PDO('mysql:host=localhost;dbname=sis_natacion_test', 'root', '');
$qaAtletas = "SELECT id_atleta FROM atletas WHERE correo LIKE 'TESTPRUEBA%' OR correo LIKE 'qa.atleta%'";
borrar($p, 'sis_natacion_test', "DELETE FROM asistencia WHERE id_atleta IN ($qaAtletas)");
borrar($p, 'sis_natacion_test', "DELETE FROM marcas WHERE id_atleta IN ($qaAtletas)");
borrar($p, 'sis_natacion_test', "DELETE FROM grupo_atleta WHERE id_atleta IN ($qaAtletas)");
borrar($p, 'sis_natacion_test', "DELETE FROM atletas WHERE id_atleta IN ($qaAtletas)");
echo "[sis_natacion_test] atletas QA limpiados (con hijos)\n";
echo "LIMPIEZA COMPLETA\n";
