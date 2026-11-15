<?php
/**
 * Setup para la campana de pruebas BACKEND ESTRICTO (Postman).
 * Crea (idempotente):
 *  - qa.pm.lectura@qa.test / ClaveQA123*  -> rol "QA SoloLectura" con UNICAMENTE atletas.ver
 *  - docs/qa-postman/fixtures/valid.png   -> PNG real de 64x64
 *  - docs/qa-evidencia/Backend-Postman/victima-borrar.txt -> archivo victima del PoC de borrado
 */
$seg = new PDO('mysql:host=localhost;dbname=sis_seguridad;charset=utf8mb4', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$correo = 'qa.pm.lectura@qa.test';
$seg->prepare('DELETE FROM usuario_roles WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo = ?)')->execute([$correo]);
$seg->prepare('DELETE FROM bitacora WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo = ?)')->execute([$correo]);
$seg->prepare('DELETE FROM notificaciones WHERE id_usuario IN (SELECT id_usuario FROM usuarios WHERE correo = ?)')->execute([$correo]);
$seg->prepare('DELETE FROM intentos_login WHERE correoIntento = ?')->execute([$correo]);
$seg->prepare('DELETE FROM usuarios WHERE correo = ?')->execute([$correo]);
$seg->exec("DELETE rp FROM rol_permisos rp JOIN roles r ON r.id_rol = rp.id_rol WHERE r.nombre = 'QA SoloLectura'");
$seg->exec("DELETE FROM roles WHERE nombre = 'QA SoloLectura'");

$hash = password_hash('ClaveQA123*', PASSWORD_BCRYPT);
$seg->prepare("INSERT INTO usuarios (nombres, apellidos, correo, contrasena_hash) VALUES ('QA','LECTURA',?,?)")->execute([$correo, $hash]);
$idLectura = (int)$seg->lastInsertId();

$seg->exec("INSERT INTO roles (nombre, descripcion, activo) VALUES ('QA SoloLectura', 'QA: solo atletas.ver', 1)");
$idRol = (int)$seg->lastInsertId();
$idPermisoVer = (int)$seg->query("SELECT id_permiso FROM permisos WHERE modulo='atletas' AND accion='ver'")->fetchColumn();
$seg->prepare('INSERT INTO rol_permisos (id_rol, id_permiso) VALUES (?, ?)')->execute([$idRol, $idPermisoVer]);
$seg->prepare('INSERT INTO usuario_roles (id_usuario, id_rol) VALUES (?, ?)')->execute([$idLectura, $idRol]);

echo "usuario lectura id=$idLectura con rol $idRol (atletas.ver=$idPermisoVer unicamente)\n";

// PNG real para uploads
$dir = 'C:/xampp/htdocs/SIS-Biomec/docs/qa-postman/fixtures';
if (!is_dir($dir)) { mkdir($dir, 0777, true); }
$img = imagecreatetruecolor(64, 64);
imagefill($img, 0, 0, imagecolorallocate($img, 10, 99, 240));
imagepng($img, $dir . '/valid.png');
imagedestroy($img);

// Directorio de evidencia + victima
$ev = 'C:/xampp/htdocs/SIS-Biomec/docs/qa-evidencia/Backend-Postman';
if (!is_dir($ev)) { mkdir($ev, 0777, true); }
file_put_contents($ev . '/victima-borrar.txt', 'archivo victima del PoC de borrado arbitrario (QA backend)');
echo "fixtures valid.png y victima-borrar.txt listos\n";
