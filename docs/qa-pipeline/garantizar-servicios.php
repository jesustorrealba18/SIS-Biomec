<?php
/**
 * Stage 00 - Garantiza Apache (80) y MySQL (3306) activos. Los levanta si estan caidos.
 * Sale con exit code 1 si tras el intento siguen caidos.
 */
function puertoAbierto(int $puerto): bool {
    $c = @fsockopen('127.0.0.1', $puerto, $errno, $errstr, 1.5);
    if ($c) { fclose($c); return true; }
    return false;
}

$apacheOk = puertoAbierto(80);
$mysqlOk = puertoAbierto(3306);
echo "Estado inicial -> Apache(80): " . ($apacheOk ? 'OK' : 'CAIDO') . " | MySQL(3306): " . ($mysqlOk ? 'OK' : 'CAIDO') . PHP_EOL;

if (!$apacheOk) {
    echo "Levantando Apache (httpd.exe)..." . PHP_EOL;
    // BUILD_ID desacopla el proceso del ProcessTreeKiller de Jenkins (no lo mate al terminar el build)
    shell_exec('powershell -NoProfile -Command "$env:BUILD_ID=\'dontKillQA\'; Start-Process -FilePath \'C:\xampp\apache\bin\httpd.exe\' -ArgumentList \'-d\',\'C:/xampp/apache\' -WindowStyle Hidden"');
    sleep(10);
}
if (!$mysqlOk) {
    echo "Levantando MySQL (mysqld.exe)..." . PHP_EOL;
    shell_exec('powershell -NoProfile -Command "$env:BUILD_ID=\'dontKillQA\'; Start-Process -FilePath \'C:\xampp\mysql\bin\mysqld.exe\' -ArgumentList \'--defaults-file=C:\xampp\mysql\bin\my.ini\' -WindowStyle Hidden"');
    sleep(10);
}

$apacheOk = puertoAbierto(80);
$mysqlOk = puertoAbierto(3306);
echo "Estado final   -> Apache(80): " . ($apacheOk ? 'OK' : 'CAIDO') . " | MySQL(3306): " . ($mysqlOk ? 'OK' : 'CAIDO') . PHP_EOL;

if (!$apacheOk || !$mysqlOk) {
    fwrite(STDERR, "FALLO DE ENTORNO: servicios no disponibles tras reintento" . PHP_EOL);
    exit(1);
}

// Verificacion de BD y app
try {
    $pdo = new PDO('mysql:host=localhost;dbname=sis_natacion', 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "BD sis_natacion accesible: " . $pdo->query('SELECT 1')->fetchColumn() . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, "FALLO BD: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
$login = @file_get_contents('http://localhost/SIS-Biomec/index.php?p=login', false, stream_context_create(['http' => ['timeout' => 10]]));
echo "App HTTP respondiendo: " . (is_string($login) && strlen($login) > 100 ? 'OK' : 'FALLO') . PHP_EOL;
exit(is_string($login) && strlen($login) > 100 ? 0 : 1);
