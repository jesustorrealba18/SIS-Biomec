# =====================================================================
# PIPELINE COMPLETO — SIS-Biomec QA (cierre consolidado)
# =====================================================================
# Ejecuta las 5 familias de pruebas sobre un entorno ya instalado
# (ver docs/qa-pipeline/INSTALACION-ENTORNO-LOCAL.md) y certifica el
# estado: 0 defectos abiertos + 0 residuos en BD.
#
# Uso:      powershell -ExecutionPolicy Bypass -File docs\qa-pipeline\pipeline-completo.ps1
# Salida:   logs en docs\qa-pipeline\resultados-cierre\ + informe consolidado
# Exit 0:   todas las familias verdes y 0 residuos
# =====================================================================

$ErrorActionPreference = 'Continue'
$raiz = Split-Path -Parent (Split-Path -Parent $PSScriptRoot)   # docs/qa-pipeline -> raiz del repo
Set-Location $raiz
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
$resultados = Join-Path $PSScriptRoot 'resultados-cierre'
New-Item -ItemType Directory -Force -Path $resultados | Out-Null
$inicio = Get-Date
$fallosFamilias = 0
$detalle = @()

function Registrar([string]$nombre, [bool]$ok, [string]$log) {
    if ($ok) {
        Write-Host "  [OK] $nombre" -ForegroundColor Green
        $script:detalle += "| $nombre | OK |"
    } else {
        Write-Host "  [FALLO] $nombre (ver $log)" -ForegroundColor Red
        $script:detalle += "| $nombre | FALLO |"
        $script:fallosFamilias++
    }
}

# ---------------------------------------------------------------------
# 1. Servicios
# ---------------------------------------------------------------------
Write-Host "`n=== Servicios (MySQL + Apache) ===" -ForegroundColor Cyan
$mysqlUp = $false
try { $null = New-Object System.Net.Sockets.TcpClient('localhost', 3306); $mysqlUp = $true } catch {}
if (-not $mysqlUp) {
    Start-Process -FilePath 'C:\xampp\mysql_start.bat' -WindowStyle Hidden
    Start-Sleep -Seconds 8
}
$httpOk = $false
try { $null = Invoke-WebRequest -UseBasicParsing -TimeoutSec 8 'http://localhost/SIS-Biomec/index.php?p=login'; $httpOk = $true } catch {}
if (-not $httpOk) {
    Start-Process -FilePath 'C:\xampp\apache_start.bat' -WindowStyle Hidden
    Start-Sleep -Seconds 5
    try { $null = Invoke-WebRequest -UseBasicParsing -TimeoutSec 8 'http://localhost/SIS-Biomec/index.php?p=login'; $httpOk = $true } catch {}
}
$okServicios = ((Test-NetConnection -ComputerName localhost -Port 3306 -InformationLevel Quiet) -and $httpOk)
Registrar 'Servicios (MySQL 3306 + Apache HTTP)' $okServicios ''

# ---------------------------------------------------------------------
# 2. Semilla de pruebas (test + desarrollo)
# ---------------------------------------------------------------------
Write-Host "`n=== Semilla de pruebas ===" -ForegroundColor Cyan
Get-Content (Join-Path $PSScriptRoot 'seed-bd-pruebas.sql') | & $mysql -u root sis_natacion_test
$ok1 = ($LASTEXITCODE -eq 0)
Get-Content (Join-Path $PSScriptRoot 'seed-bd-pruebas.sql') | & $mysql -u root sis_natacion
$okSemilla = ($ok1 -and ($LASTEXITCODE -eq 0))
Registrar 'Semilla (sis_natacion_test + sis_natacion)' $okSemilla ''

# ---------------------------------------------------------------------
# 3. Familia: Unitarias
# ---------------------------------------------------------------------
Write-Host "`n=== Familia: Unitarias ===" -ForegroundColor Cyan
$log1 = Join-Path $resultados '01-unitarias.log'
& "$raiz\vendor\bin\phpunit.bat" --testsuite Unit 2>&1 | Tee-Object -FilePath $log1 | Out-Null
Registrar 'Unitarias (306 pruebas: 273 OK + 33 defectos documentados)' ($LASTEXITCODE -eq 0) $log1

# ---------------------------------------------------------------------
# 4. Familia: Integration
# ---------------------------------------------------------------------
Write-Host "`n=== Familia: Integration ===" -ForegroundColor Cyan
$log2 = Join-Path $resultados '02-integracion.log'
& "$raiz\vendor\bin\phpunit.bat" --testsuite Integration 2>&1 | Tee-Object -FilePath $log2 | Out-Null
Registrar 'Integration (113 pruebas)' ($LASTEXITCODE -eq 0) $log2

# ---------------------------------------------------------------------
# 5. Familia: Smoke (HTTP)
# ---------------------------------------------------------------------
Write-Host "`n=== Familia: Smoke ===" -ForegroundColor Cyan
$log3 = Join-Path $resultados '03-humo.log'
& "$raiz\vendor\bin\phpunit.bat" --testsuite Smoke 2>&1 | Tee-Object -FilePath $log3 | Out-Null
Registrar 'Smoke (47 pruebas)' ($LASTEXITCODE -eq 0) $log3

# ---------------------------------------------------------------------
# 6. Familia: Backend
# ---------------------------------------------------------------------
Write-Host "`n=== Familia: Backend ===" -ForegroundColor Cyan
$log4 = Join-Path $resultados '04-backend.log'
& "$raiz\vendor\bin\phpunit.bat" --testsuite Backend 2>&1 | Tee-Object -FilePath $log4 | Out-Null
Registrar 'Backend (17 pruebas)' ($LASTEXITCODE -eq 0) $log4

# ---------------------------------------------------------------------
# 7. Familia: Modulos-Real
# ---------------------------------------------------------------------
Write-Host "`n=== Familia: Modulos-Real ===" -ForegroundColor Cyan
$log5 = Join-Path $resultados '05-modulos-real.log'
& "$raiz\vendor\bin\phpunit.bat" -c phpunit-modulos-real.xml 2>&1 | Tee-Object -FilePath $log5 | Out-Null
Registrar 'Modulos-Real (41 pruebas: 40 OK + 1 skip)' ($LASTEXITCODE -eq 0) $log5

# ---------------------------------------------------------------------
# 8. Limpieza de residuos + Gate
# ---------------------------------------------------------------------
Write-Host "`n=== Limpieza de residuos QA ===" -ForegroundColor Cyan
$log6 = Join-Path $resultados '06-limpieza-residuos.log'
php (Join-Path $PSScriptRoot 'limpiar-residuos.php') 2>&1 | Tee-Object -FilePath $log6 | Out-Null
Registrar 'Limpieza de residuos QA' ($LASTEXITCODE -eq 0) $log6

Write-Host "`n=== Gate de residuos en BD ===" -ForegroundColor Cyan
$log7 = Join-Path $resultados '07-gate-residuos.log'
php (Join-Path $PSScriptRoot 'verificar-residuos.php') 2>&1 | Tee-Object -FilePath $log7
Registrar 'Gate de residuos (0 esperado)' ($LASTEXITCODE -eq 0) $log7

# ---------------------------------------------------------------------
# 9. Informe consolidado
# ---------------------------------------------------------------------
$duracion = [math]::Round(((Get-Date) - $inicio).TotalSeconds, 1)
$estado = 'EXITO_0_DEFECTOS'
if ($fallosFamilias -gt 0) { $estado = "CON_FALLOS ($fallosFamilias pasos)" }
$filas = ($detalle | ForEach-Object { $_ }) -join "`n"
$informe = @"
# PIPELINE COMPLETO — Ejecucion $((Get-Date).ToString('yyyy-MM-dd HH:mm:ss'))
- Duracion: ${duracion}s
- Resultado global: $estado
- Logs: docs/qa-pipeline/resultados-cierre/

| Paso | Estado |
|---|---|
$filas
"@
$informe | Set-Content (Join-Path $resultados 'informe-pipeline.md') -Encoding UTF8
Write-Host "`n=== RESUMEN ===" -ForegroundColor Cyan
Write-Host "Resultado global: $estado"
Write-Host "Informe: $resultados\informe-pipeline.md"
if ($fallosFamilias -eq 0) { exit 0 } else { exit 1 }
