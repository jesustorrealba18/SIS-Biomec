<?php
/** Limpieza de la campana backend estricto (prefijos QABE / qabe). */
$nat = new PDO('mysql:host=localhost;dbname=sis_natacion;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$ids = $nat->query("SELECT id_registro_test FROM registros_test WHERE observaciones LIKE 'QABE%'")->fetchAll(PDO::FETCH_COLUMN);
if ($ids) {
    $m = implode(',', array_fill(0, count($ids), '?'));
    $nat->prepare("DELETE FROM valores_test WHERE id_registro_test IN ($m)")->execute($ids);
    $nat->prepare("DELETE FROM registros_test WHERE id_registro_test IN ($m)")->execute($ids);
}
$nat->exec("DELETE FROM observaciones_tecnicas WHERE observacion_texto LIKE 'QABE%'");
$nat->exec("DELETE FROM macrociclos WHERE nombre LIKE 'QABE-%'");
$nat->exec("DELETE FROM atletas WHERE correo LIKE 'qabe%'");
$seg = new PDO('mysql:host=localhost;dbname=sis_seguridad;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$seg->exec("DELETE FROM intentos_login WHERE correoIntento LIKE 'qa.pm.%'");
$seg->exec("DELETE FROM notificaciones WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo LIKE 'qa.pm.%')");
$seg->exec("DELETE FROM bitacora WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo LIKE 'qa.pm.%')");
// Fotos generadas en esta campana (mismas horas de prueba)
foreach (glob('C:/xampp/htdocs/SIS-Biomec/assets/uploads/fotos/atleta_*.png') as $f) {
    if (filemtime($f) > time() - 86400) { @unlink($f); }
}
// Restaurar victima del PoC
file_put_contents('C:/xampp/htdocs/SIS-Biomec/docs/qa-evidencia/Backend-Postman/victima-borrar.txt', 'archivo victima del PoC de borrado arbitrario (QA backend)');
echo "Limpieza backend completada\n";
