<?php
/** Limpieza de la campana de interfaz Selenium (prefijos QASE / qase). */
$nat = new PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$ids = $nat->query("SELECT id_registro_test FROM registros_test WHERE observaciones LIKE 'QASE%'")->fetchAll(PDO::FETCH_COLUMN);
if ($ids) {
    $m = implode(',', array_fill(0, count($ids), '?'));
    $nat->prepare("DELETE FROM valores_test WHERE id_registro_test IN ($m)")->execute($ids);
    $nat->prepare("DELETE FROM registros_test WHERE id_registro_test IN ($m)")->execute($ids);
}
$nat->exec("DELETE FROM observaciones_tecnicas WHERE observacion_texto LIKE 'QASE%'");
$nat->exec("DELETE FROM macrociclos WHERE nombre LIKE 'QASE-%'");
$nat->exec("DELETE FROM atletas WHERE correo LIKE 'qase%'");
$seg = new PDO('mysql:host=localhost;dbname=sis_seguridad;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$seg->exec("DELETE FROM notificaciones WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo LIKE 'qa.pm.%')");
$seg->exec("DELETE FROM bitacora WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo LIKE 'qa.pm.%')");
echo "atletas qase: " . $nat->query("SELECT COUNT(*) FROM atletas WHERE correo LIKE 'qase%'")->fetchColumn() . PHP_EOL;
echo "registros QASE: " . $nat->query("SELECT COUNT(*) FROM registros_test WHERE observaciones LIKE 'QASE%'")->fetchColumn() . PHP_EOL;
echo "obs QASE: " . $nat->query("SELECT COUNT(*) FROM observaciones_tecnicas WHERE observacion_texto LIKE 'QASE%'")->fetchColumn() . PHP_EOL;
echo "macros QASE: " . $nat->query("SELECT COUNT(*) FROM macrociclos WHERE nombre LIKE 'QASE-%'")->fetchColumn() . PHP_EOL;
echo "Limpieza interfaz completada\n";
