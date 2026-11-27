# -*- coding: utf-8 -*-
"""
Capturas REALES de consola (Opcion A) para anexos del Plan Maestro.
Lanza cada suite en una ventana de consola visible, espera a que termine
(archivo bandera), maximiza la ventana y captura la pantalla recortada a la
ventana. Las capturas son fotografias genuinas de la ejecucion en vivo.

Salida: docs/qa-evidencia/Anexos-Capturas/*.png + indice-anexos-capturas.json
"""
import os, time, json, subprocess
from PIL import ImageGrab
import win32gui, win32con

RAIZ = "C:/xampp/htdocs/SIS-Biomec"
SALIDA = RAIZ + "/docs/qa-evidencia/Anexos-Capturas"
os.makedirs(SALIDA, exist_ok=True)
FLAG = "C:/Users/JESSDA~1/AppData/Local/Temp/opencode/qa_flag_fin.txt"
if os.path.exists(FLAG):
    os.remove(FLAG)

CAPTURAS = [
    ("01-unitarias-atleta-testdox", "QA-EV-UNIT-ATLETA",
     r"vendor\bin\phpunit tests\Unit\AtletaCasosEsquinaQATest.php --testdox", 90),
    ("02-unitarias-testfisico-testdox", "QA-EV-UNIT-TESTFISICO",
     r"vendor\bin\phpunit tests\Unit\TestFisicoCasosEsquinaQATest.php --testdox", 90),
    ("03-unitarias-observaciones-testdox", "QA-EV-UNIT-OBS",
     r"vendor\bin\phpunit tests\Unit\ObservacionTecnicaCasosEsquinaQATest.php --testdox", 90),
    ("04-unitarias-periodizacion-testdox", "QA-EV-UNIT-PER",
     r"vendor\bin\phpunit tests\Unit\PeriodizacionCasosEsquinaQATest.php --testdox", 90),
    ("05-humo-modulos-http", "QA-EV-HUMO",
     r"vendor\bin\phpunit tests\Feature\SmokeModulosQATest.php --testdox", 120),
    ("06-integracion-postman-newman", "QA-EV-NEWMAN-INT",
     r"npx --yes newman run docs\qa-postman\SIS-Biomec-QA-Modulos.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA.postman_environment.json --timeout-request 20000 --reporters cli", 300),
    ("07-backend-estricto-newman", "QA-EV-NEWMAN-BACK",
     r"npx --yes newman run docs\qa-postman\SIS-Biomec-QA-Backend-Estricto.postman_collection.json -e docs\qa-postman\SIS-Biomec-QA-Backend.postman_environment.json --timeout-request 20000 --reporters cli", 300),
]

def buscar_ventana(titulo, pid=None):
    def cb(hwnd, acc):
        if win32gui.IsWindowVisible(hwnd) and win32gui.GetWindowText(hwnd).strip() == titulo:
            acc.append(hwnd)
    encontradas = []
    win32gui.EnumWindows(cb, encontradas)
    return encontradas[0] if encontradas else None

def cerrar_residuos():
    """Cierra ventanas de corridas previas (QA-EV-*) para no capturarlas por error."""
    def cb(hwnd, acc):
        if win32gui.IsWindowVisible(hwnd) and win32gui.GetWindowText(hwnd).startswith("QA-EV-"):
            acc.append((hwnd, win32gui.GetWindowText(hwnd)))
    residuos = []
    win32gui.EnumWindows(cb, residuos)
    for hwnd, t in residuos:
        try:
            win32gui.PostMessage(hwnd, win32con.WM_CLOSE, 0, 0)
            print("ventana residual cerrada:", t)
        except Exception:
            pass

cerrar_residuos()

indice = []
import sys
modo = sys.argv[1] if len(sys.argv) > 1 else "all"
for nombre_png, titulo, comando, timeout in CAPTURAS:
    if modo == "phpunit" and "phpunit" not in comando:
        continue
    if modo == "newman" and "newman" not in comando:
        continue
    if os.path.exists(FLAG):
        os.remove(FLAG)
    cmd_ps = ("try{mode con: cols=150 lines=60}catch{}; "
              "$host.UI.RawUI.WindowTitle='" + titulo + "'; "
              "cd 'C:\\xampp\\htdocs\\SIS-Biomec'; "
              + comando +
              "; 'FIN' | Out-File -Encoding utf8 '" + FLAG + "'")
    print("Ejecutando:", titulo, "->", comando[:70])
    proc = subprocess.Popen(
        ["powershell", "-NoExit", "-NoProfile", "-Command", cmd_ps],
        creationflags=subprocess.CREATE_NEW_CONSOLE)
    # Esperar bandera de finalizacion
    inicio = time.time()
    while not os.path.exists(FLAG):
        if time.time() - inicio > timeout:
            print("  TIMEOUT esperando:", titulo)
            break
        time.sleep(1.0)
    time.sleep(1.5)
    # Localizar, maximizar y capturar la ventana
    hwnd = None
    for _ in range(10):
        hwnd = buscar_ventana(titulo)
        if hwnd:
            break
        time.sleep(0.5)
    ruta = SALIDA + "/" + nombre_png + ".png"
    if hwnd:
        win32gui.ShowWindow(hwnd, win32con.SW_MAXIMIZE)
        time.sleep(0.8)
        try:
            izq, arriba, der, abajo = win32gui.GetWindowRect()
            img = ImageGrab.grab(bbox=(izq, arriba, der, abajo))
        except Exception:
            img = ImageGrab.grab()
    else:
        print("  ventana no encontrada: captura de pantalla completa")
        img = ImageGrab.grab()
    img.save(ruta)
    indice.append({"archivo": nombre_png + ".png", "suite": comando,
                   "titulo_ventana": titulo, "pid": proc.pid})
    print("  captura:", ruta)
    # cerrar la ventana y terminar el proceso
    try:
        if hwnd:
            win32gui.PostMessage(hwnd, win32con.WM_CLOSE, 0, 0)
    except Exception:
        pass
    try:
        proc.terminate()
    except Exception:
        pass
    time.sleep(1.5)

with open(SALIDA + "/indice-anexos-capturas.json", "w", encoding="utf-8") as f:
    json.dump(indice, f, ensure_ascii=False, indent=2)
print("\nTOTAL capturas:", len(indice))
