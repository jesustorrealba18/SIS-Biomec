# PIPELINE QA SIS-Biomec — JENKINS (jobs freestyle XML)

Pipeline local de 7 stages para Jenkins, ejecutando la campaña completa de pruebas
QA del proyecto. **Política: reportar todo** — un stage con defectos no detiene la
cadena; el estado queda documentado en `pipeline-resultado.xml`.

## Diagrama

```
00-Setup ──► 01-Unitarias ──► 02-Humo ──► 03-Integracion ──► 04-UI-Selenium ──► 05-Limpieza ──► 06-Reporte
 (servicios+   (4 suites       (HTTP real    (Newman x2         (Selenium +        (limpieza +      (XML
  usuarios QA)  PHPUnit+XML)    +sesion+RBAC)  +JUnit XML)        capturas PNG)      gate residuos)  consolidado)
```

## Cómo reproducirlo

1. **Requisitos**: Java 17, PHP 8, Python 3 (con `selenium`, `pillow`, `pywin32`),
   Node/npx, Chrome, XAMPP (Apache+MySQL).
2. **Descargar Jenkins** (no va en el repo, pesa ~90 MB):
   ```powershell
   Invoke-WebRequest https://get.jenkins.io/war-stable/latest/jenkins.war -OutFile $env:TEMP\jenkins.war
   ```
3. **Arrancar** (JENKINS_HOME en ruta ASCII para evitar problemas con acentos;
   sin asistente — solo para uso local, sin autenticación):
   ```powershell
   $env:JENKINS_HOME = 'C:\qa-jenkins-home'   # crear antes
   Start-Process java -ArgumentList '-Djenkins.install.runSetupWizard=false','-jar',"$env:TEMP\jenkins.war",'--httpPort=8888' -WindowStyle Hidden
   # esperar ~40 s y descargar la CLI:
   Invoke-WebRequest http://localhost:8888/jnlpJars/jenkins-cli.jar -OutFile $env:TEMP\jenkins-cli.jar
   ```
4. **Importar los 7 jobs**:
   ```powershell
   cd C:\xampp\htdocs\SIS-Biomec
   foreach ($j in (Get-ChildItem docs\qa-jenkins\jobs\*.xml | Sort-Object Name)) {
     $nombre = 'SISBiomec-QA-' + ($j.BaseName -replace '^\d+-','') -replace '-','.'
     # 00-setup -> SISBiomec-QA-Setup, 01-unitarias -> SISBiomec-QA-Unitarias, etc.
     cmd /c "java -jar %TEMP%\jenkins-cli.jar -s http://localhost:8888 create-job $nombre < $($j.FullName)"
   }
   ```
   (El job del paso 00 se llama `SISBiomec-QA-Setup` — ajustar nombres si se renombran.)
5. **Disparar**:
   ```powershell
   java -jar $env:TEMP\jenkins-cli.jar -s http://localhost:8888/ build SISBiomec-QA-Setup
   ```
6. **Resultados**: cada job publica sus XML JUnit (pestaña *Test Result*) y archiva
   artefactos (capturas PNG, `pipeline-resultado.xml`, `informe-pipeline.md`).
   Todo queda además en `docs/qa-pipeline/resultados/` y los logs en
   `docs/qa-evidencia/Pipeline-Jenkins/`.
7. **Al terminar**: `java -jar jenkins-cli.jar -s http://localhost:8888/ safe-shutdown`
   (y matar el proceso java si queda).

## Advertencias de seguridad (importante)

- Jenkins arrancado sin asistente = **sin autenticación**: SOLO para localhost.
  En cualquier entorno compartido, activar seguridad (Security Realm + Authorization).
- Los jobs usan `customWorkspace` apuntando a `C:\xampp\htdocs\SIS-Biomec` (tu copia
  local del proyecto). En otra máquina, ajustar la ruta en cada `config.xml`.
- Los stages usan las credenciales de BD del `.env` (root sin clave, XAMPP local).

## Alternativa sin Jenkins

`docs/qa-pipeline/pipeline.ps1` ejecuta exactamente los mismos stages sin Jenkins.
