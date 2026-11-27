# PIPELINE QA SIS-Biomec - motor local (fallback sin Jenkins)
# Mismos 7 stages que docs/qa-jenkins/jobs. Politica: REPORTAR TODO.
# Uso: powershell -ExecutionPolicy Bypass -File docs\qa-pipeline\pipeline.ps1
[CmdletBinding()]
param()

$RAIZ = 'C:\xampp\htdocs\SIS-Biomec'
Set-Location $RAIZ
$RES = 'docs\qa-pipeline\resultados'
$EV = 'docs\qa-evidencia\Pipeline-Jenkins'
New-Item -ItemType Directory -Force -Path $RES, $EV | Out-Null
$global:Resumen = @()
$inicio = Get-Date

function Invoke-Stage {
    param([string]$Id, [string]$Nombre, [scriptblock]$Cuerpo)
    $t0 = Get-Date
    & $Cuerpo 2>&1 | Tee-Object -FilePath "$EV\$($Id)-$($Nombre).log" -Append | Out-Null
    $dur = [math]::Round(((Get-Date) - $t0).TotalSeconds, 1)
    $ec = if ($LASTEXITCODE -eq $null -or $LASTEXITCODE -eq 0) { 'EXITCODE=0' } else { "EXITCODE=$LASTEXITCODE" }
    Set-Content "$RES\stage-$Id.exit" $ec
    $global:Resumen += [pscustomobject]@{ Stage = "$Id $Nombre"; Estado = $ec; Duracion = $dur }
    Write-Host "[$Id $Nombre] $ec (${dur}s)"
}

Write-Host '=== SIS-Biomec QA PIPELINE (local) ==='

Invoke-Stage '00' 'Setup' {
    # higiene: los resultados de corridas previas no pueden enmascarar crasheos
    Remove-Item "$RES\junit-*.xml", "$RES\pipeline-resultado.xml", "$RES\informe-pipeline.md", 'docs\qa-evidencia\Interfaz-Selenium\resultados-ui.json' -ErrorAction SilentlyContinue
    php docs\qa-pipeline\garantizar-servicios.php
    if ($LASTEXITCODE -ne 0) { throw 'entorno caido' }
    php docs\qa-postman\setup-qa-usuarios.php
    php docs\qa-postman\setup-qa-backend.php
}

Invoke-Stage '01' 'Unitarias' {
    vendor\bin\phpunit tests\Unit\AtletaCasosEsquinaQATest.php --log-junit "$RES\junit-unitarias-atleta.xml"
    if ($LASTEXITCODE -gt 1) { throw 'phpunit error' }
    vendor\bin\phpunit tests\Unit\TestFisicoCasosEsquinaQATest.php --log-junit "$RES\junit-unitarias-testfisico.xml"
    vendor\bin\phpunit tests\Unit\ObservacionTecnicaCasosEsquinaQATest.php --log-junit "$RES\junit-unitarias-observaciones.xml"
    vendor\bin\phpunit tests\Unit\PeriodizacionCasosEsquinaQATest.php --log-junit "$RES\junit-unitarias-periodizacion.xml"
    $global:LASTEXITCODE = 0   # politica: reportar todo
}

Invoke-Stage '02' 'Humo' {
    php docs\qa-pipeline\garantizar-servicios.php | Out-Null   # auto-reparacion de servicios
    vendor\bin\phpunit tests\Feature\SmokeModulosQATest.php --log-junit "$RES\junit-humo.xml"
    $global:LASTEXITCODE = 0
}

Invoke-Stage '03' 'Integracion' {
    php docs\qa-pipeline\garantizar-servicios.php | Out-Null
    npx --yes newman run docs\qa-postman\SIS-Biomec-QA-Modulos.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA.postman_environment.json --timeout-request 20000 --reporters cli,junit --reporter-junit-export "$RES\junit-integracion.xml"
    $ec1 = $LASTEXITCODE
    npx --yes newman run docs\qa-postman\SIS-Biomec-QA-Backend-Estricto.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA-Backend.postman_environment.json --timeout-request 20000 --reporters cli,junit --reporter-junit-export "$RES\junit-backend.xml"
    $global:LASTEXITCODE = 0
}

Invoke-Stage '04' 'UI' {
    php docs\qa-pipeline\garantizar-servicios.php | Out-Null
    Remove-Item 'docs\qa-evidencia\Interfaz-Selenium\resultados-ui.json' -ErrorAction SilentlyContinue
    python -u docs\qa-selenium\selenium_ui_tests.py
    $ec1 = $LASTEXITCODE
    php docs\qa-pipeline\json-a-junit.php
    if ($ec1 -ne 0 -and $LASTEXITCODE -eq 0) { $global:LASTEXITCODE = 1 }
}

Invoke-Stage '05' 'Limpieza' {
    php docs\qa-postman\limpieza-qa.php
    php docs\qa-postman\limpieza-qa-backend.php
    php docs\qa-selenium\limpieza-qa-selenium.php
    php docs\qa-pipeline\verificar-residuos.php
}

Invoke-Stage '06' 'Reporte' {
    php docs\qa-pipeline\consolidar-resultado.php
}

$duracionTotal = [math]::Round(((Get-Date) - $inicio).TotalSeconds, 1)
Write-Host "`n=== RESUMEN DEL PIPELINE (local, ${duracionTotal}s) ==="
$global:Resumen | Format-Table -AutoSize
Write-Host "XML consolidado: $RES\pipeline-resultado.xml"
