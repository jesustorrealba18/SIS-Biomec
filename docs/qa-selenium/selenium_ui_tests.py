# -*- coding: utf-8 -*-
"""
Pruebas de INTERFAZ (Selenium) - SIS-Biomec
Modulos: Atleta, TestFisico, ObservacionTecnica, Periodizacion.
Evidencia fotografica: cada paso guarda un PNG en docs/qa-evidencia/Interfaz-Selenium/.
Requisitos: Apache + MySQL arriba, usuarios QA creados (setup-qa-usuarios.php).
Ejecutar: python docs\qa-selenium\selenium_ui_tests.py
"""
import os, sys, time, json
from datetime import date, timedelta
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.common.exceptions import TimeoutException

BASE = "http://localhost/SIS-Biomec/index.php"
RAIZ = "C:/xampp/htdocs/SIS-Biomec"
EVID = RAIZ + "/docs/qa-evidencia/Interfaz-Selenium"
os.makedirs(EVID, exist_ok=True)
TS = str(int(time.time() * 1000))
CEDULA = "V-" + str(10000000 + int(TS) % 89999999)
CORREO = "qase" + TS + "@qa.test"
RESULTADOS = []

def shot(driver, nombre):
    ruta = EVID + "/" + nombre + ".png"
    driver.save_screenshot(ruta)
    return ruta

def registrar(cid, nombre, ok, detalle, ruta_png):
    RESULTADOS.append({"id": cid, "prueba": nombre, "resultado": "APROBADO" if ok else "DEFECTO",
                       "detalle": detalle, "evidencia": ruta_png})
    print(("[OK]  " if ok else "[FALLO] ") + cid + " " + nombre + " -> " + detalle)

def esperar_js(driver, expr, timeout=12, msg=""):
    fin = time.time() + timeout
    while time.time() < fin:
        try:
            if driver.execute_script("return (" + expr + ");"):
                return True
        except Exception:
            pass
        time.sleep(0.25)
    raise TimeoutException("esperar_js: " + expr + " " + msg)

def esperar_swal(driver, timeout=10):
    WebDriverWait(driver, timeout).until(
        lambda d: d.execute_script("return document.querySelector('.swal2-title') !== null;"))
    time.sleep(0.4)
    titulo = driver.execute_script("return document.querySelector('.swal2-title')?.innerText || '';")
    html = driver.execute_script("return document.querySelector('.swal2-html-container')?.innerText || '';")
    return titulo, html

def cerrar_swal(driver):
    driver.execute_script("document.querySelector('.swal2-confirm')?.click()")
    time.sleep(0.5)

def set_valor(driver, el_id, valor, evento="change"):
    driver.execute_script(
        "const e=document.getElementById(arguments[0]); e.value=arguments[1];"
        "e.dispatchEvent(new Event('input',{bubbles:true}));"
        "e.dispatchEvent(new Event(arguments[2],{bubbles:true}));", el_id, valor, evento)

def set_por_nombre(driver, nombre, valor):
    driver.execute_script(
        "const e=document.querySelector('[name=\"'+arguments[0]+'\"]'); if(e){e.value=arguments[1];"
        "e.dispatchEvent(new Event('input',{bubbles:true}));e.dispatchEvent(new Event('change',{bubbles:true}));}",
        nombre, valor)

def login(driver, usuario, clave):
    driver.get(BASE + "?p=login")
    esperar_js(driver, "document.querySelector('input[name=usuario]') !== null")
    driver.execute_script(
        "document.querySelector('input[name=usuario]').value=arguments[0];"
        "document.querySelector('input[name=password]').value=arguments[1];"
        "document.querySelector('form')?.submit() || document.forms[0].submit();", usuario, clave)
    time.sleep(1.2)

def logout(driver):
    driver.get(BASE + "?p=salir")
    time.sleep(0.8)

# ---------------------------------------------------------------------------
opts = Options()
opts.add_argument("--headless=new")
opts.add_argument("--window-size=1440,900")
opts.add_argument("--lang=es")
opts.add_argument("--disable-gpu")
driver = webdriver.Chrome(options=opts)
driver.set_page_load_timeout(30)

try:
    # UI-01: sin sesion -> redirige al login
    driver.get(BASE + "?p=atleta")
    time.sleep(1.0)
    login_ok = "p=login" in driver.current_url and driver.execute_script(
        "return document.querySelector('input[name=usuario]') !== null")
    p = shot(driver, "01-sin-sesion-redirige-login")
    registrar("UI-01", "Acceso sin sesion redirige al login", login_ok,
              "URL final: " + driver.current_url, p)

    # UI-02: login invalido
    login(driver, "qa.pm.admin@qa.test", "IncorrectaTotal999")
    invalido_ok = "incorrectos" in driver.page_source.lower()
    p = shot(driver, "02-login-invalido-mensaje")
    registrar("UI-02", "Login con password invalida muestra error", invalido_ok,
              "Mensaje de credenciales incorrectas visible", p)

    # UI-03: login admin valido
    login(driver, "qa.pm.admin@qa.test", "ClaveQA123*")
    inicio_ok = "p=inicio" in driver.current_url and driver.execute_script(
        "return document.querySelector('#sidebarMenu') !== null || document.body.innerText.includes('Inicio')")
    p = shot(driver, "03-login-admin-inicio")
    registrar("UI-03", "Login admin QA entra al inicio", inicio_ok,
              "URL: " + driver.current_url, p)

    # ============================ MODULO ATLETA ============================
    driver.get(BASE + "?p=atleta")
    esperar_js(driver, "document.getElementById('listaAtletas') !== null", msg="tabla atletas")
    esperar_js(driver, "document.getElementById('listaAtletas').children.length > 0", timeout=15,
               msg="filas de atletas")
    total = driver.execute_script("return document.getElementById('totalAtletas')?.innerText || ''")
    p = shot(driver, "04-atleta-listado")
    registrar("UI-04", "Atleta: listado carga con datos", True,
              "Filas en tabla: " + str(driver.execute_script(
                  "return document.getElementById('listaAtletas').children.length")) + " | " + total, p)

    # UI-05: modal + validacion cliente con formulario vacio
    driver.execute_script("abrirModal()")
    esperar_js(driver, "!document.getElementById('modalAtleta').classList.contains('hidden')")
    p = shot(driver, "05-atleta-modal-registro")
    driver.execute_script("document.getElementById('formAtleta').requestSubmit()")
    titulo, html = esperar_swal(driver)
    validacion_ok = "incompletos" in (titulo + html).lower() or "inv" in (titulo + html).lower()
    p2 = shot(driver, "06-atleta-validacion-vacio")
    cerrar_swal(driver)
    registrar("UI-05", "Atleta: envio vacio dispara validacion visible", validacion_ok,
              "Swal: '" + titulo + "' " + html[:80], p2)
    driver.execute_script("cerrarModal()")

    # UI-06: registro completo de atleta por interfaz (3 pestanas)
    driver.execute_script("abrirModal()")
    esperar_js(driver, "document.getElementById('id_categoria')?.options?.length > 0", timeout=15)
    campos = {
        "cedula": CEDULA, "nombres": "QA Selenium", "apellidos": "Interfaz",
        "fecha_nacimiento": "2005-05-10", "sexo": "M", "estado": "Activo",
        "direccion": "Av QA con calle 10", "telefono": "04141234567", "correo": CORREO,
        "fecha_registro_club": "2020-01-15", "grupo_sanguineo": "O+",
        "seguro_medico": "Seguros QA Cobertura", "alergias": "Ninguna",
        "condiciones_previas": "Ninguna", "contacto_emergencia_nombre": "Maria QA",
        "contacto_emergencia_telefono": "04241234567",
        "contacto_emergencia_parentesco": "Madre",
        "id_categoria": driver.execute_script("return document.getElementById('id_categoria').options[1]?.value || '1';"),
        "numero_feveda": "FV-SELENIUM", "club_procedencia": "Club QA",
    }
    for k, v in campos.items():
        set_valor(driver, k, str(v))
    driver.execute_script("irAPaso(2)"); time.sleep(0.3)
    driver.execute_script("irAPaso(3)"); time.sleep(0.3)
    p = shot(driver, "07-atleta-formulario-lleno")
    driver.execute_script("const f=document.getElementById('formAtleta'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver, timeout=15)
    exito = "exitosa" in titulo.lower() or "success" in titulo.lower() or "registrado" in html.lower()
    p2 = shot(driver, "08-atleta-registro-exitoso")
    cerrar_swal(driver)
    registrar("UI-06", "Atleta: registro completo via interfaz", exito,
              "Swal: '" + titulo + "' " + html[:80], p2)
    # readback: la cedula aparece en la tabla
    try:
        esperar_js(driver, "document.getElementById('listaAtletas').innerText.includes('" + CEDULA + "')",
                   timeout=15)
        fila_ok = True
    except TimeoutException:
        fila_ok = False
    p3 = shot(driver, "09-atleta-fila-en-tabla")
    registrar("UI-07", "Atleta: el nuevo atleta aparece en el listado", fila_ok,
              "Cedula " + CEDULA + " visible en tabla", p3)

    # ========================== MODULO TEST FISICO ==========================
    driver.get(BASE + "?p=testFisico")
    esperar_js(driver, "document.getElementById('tablaTests') !== null", msg="tabla tests")
    p = shot(driver, "10-testfisico-pagina")
    registrar("UI-08", "TestFisico: pagina y tabla cargan", True,
              "Tabla #tablaTests presente", p)

    # UI-09: modal + validacion con formulario vacio
    driver.execute_script("abrirModalTest ? abrirModalTest() : (document.querySelectorAll('button')"
                          ".forEach(b=>{if(b.innerText.includes('Registrar Test')) b.click();}))")
    esperar_js(driver, "!document.getElementById('modalTest').classList.contains('hidden')", msg="modal test")
    p = shot(driver, "10b-testfisico-modal-registro")
    driver.execute_script("const f=document.getElementById('formTest'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver)
    vacio_ok = ("incomplet" in (titulo + html).lower()) or ("valida" in (titulo + html).lower()) \
        or ("requerido" in (titulo + html).lower())
    p = shot(driver, "11-testfisico-validacion-vacio")
    cerrar_swal(driver)
    registrar("UI-09", "TestFisico: envio vacio dispara validacion", vacio_ok,
              "Swal: '" + titulo + "' " + html[:80], p)

    # registro valido
    set_valor(driver, "id_atleta", "1")
    set_valor(driver, "id_tipo_test", "1")
    esperar_js(driver, "[...document.querySelectorAll('[name^=\"valores\"]')].length > 0", timeout=15,
               msg="inputs de variables")
    driver.execute_script(
        "document.querySelectorAll('[name^=\"valores\"]').forEach(i=>{i.value='12.5';"
        "i.dispatchEvent(new Event('input',{bubbles:true}));});")
    set_valor(driver, "fecha", date.today().strftime("%Y-%m-%d"))
    set_valor(driver, "observaciones", "QASE" + TS)
    set_valor(driver, "estado", "Completo")
    p = shot(driver, "12-testfisico-formulario-lleno")
    driver.execute_script("const f=document.getElementById('formTest'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver, timeout=15)
    exito = "exitosa" in titulo.lower() or "registrado" in html.lower() or "correctamente" in html.lower()
    p2 = shot(driver, "13-testfisico-registro-exitoso")
    cerrar_swal(driver)
    registrar("UI-10", "TestFisico: registro valido via interfaz", exito,
              "Swal: '" + titulo + "' " + html[:80], p2)

    # ====================== MODULO OBSERVACIONES TECNICAS ===================
    driver.get(BASE + "?p=observacionesTecnicas")
    esperar_js(driver, "document.getElementById('formObservacion') !== null", msg="form obs")
    p = shot(driver, "14-observaciones-pagina")
    registrar("UI-11", "ObservacionTecnica: pagina carga", True, "Formulario #formObservacion presente", p)

    driver.execute_script("abrirModalObservacion()")
    esperar_js(driver, "!document.getElementById('modalObservacion').classList.contains('hidden')", msg="modal obs")
    esperar_js(driver, "document.getElementById('id_aspecto_tecnico')?.options?.length > 1", timeout=15)
    driver.execute_script("const f=document.getElementById('formObservacion'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver)
    vacio_ok = "incomplet" in (titulo + html).lower()
    p = shot(driver, "15-observaciones-validacion-vacio")
    cerrar_swal(driver)
    registrar("UI-12", "ObservacionTecnica: envio vacio dispara validacion", vacio_ok,
              "Swal: '" + titulo + "' " + html[:80], p)

    set_valor(driver, "id_atleta", "1")
    set_valor(driver, "id_aspecto_tecnico", driver.execute_script(
        "return document.getElementById('id_aspecto_tecnico').options[1]?.value || '1';"))
    set_valor(driver, "calificacion", "3")
    set_valor(driver, "observacion_texto", "QASE-OBS-" + TS)
    p = shot(driver, "16-observaciones-formulario-lleno")
    driver.execute_script("const f=document.getElementById('formObservacion'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver, timeout=15)
    exito = "correctamente" in html.lower() or "exitosa" in titulo.lower()
    p2 = shot(driver, "17-observaciones-registro-exitoso")
    cerrar_swal(driver)
    registrar("UI-13", "ObservacionTecnica: registro valido via interfaz", exito,
              "Swal: '" + titulo + "' " + html[:80], p2)

    # ========================== MODULO PERIODIZACION ========================
    driver.get(BASE + "?p=periodizacion")
    esperar_js(driver, "document.getElementById('formMacro') !== null", msg="form macro")
    p = shot(driver, "18-periodizacion-pagina")
    registrar("UI-14", "Periodizacion: pagina carga", True, "Formulario #formMacro presente", p)

    driver.execute_script("abrirModalMacro()")
    esperar_js(driver, "!document.getElementById('modalMacro').classList.contains('hidden')", msg="modal macro")
    esperar_js(driver, "document.getElementById('id_temporada')?.options?.length > 0", timeout=15)
    driver.execute_script("const f=document.getElementById('formMacro'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver, timeout=15)
    vacio_ok = "valida" in (titulo + html).lower() or "incomplet" in (titulo + html).lower() or "obligatorio" in (titulo + html).lower()
    p = shot(driver, "19-periodizacion-validacion-vacio")
    cerrar_swal(driver)
    registrar("UI-15", "Periodizacion: envio vacio dispara validacion", vacio_ok,
              "Swal: '" + titulo + "' " + html[:80], p)

    set_valor(driver, "nombre", "QASE-" + TS)
    set_valor(driver, "id_temporada", driver.execute_script(
        "return document.getElementById('id_temporada').options[1]?.value || '1';"))
    set_valor(driver, "id_grupo", driver.execute_script(
        "return document.getElementById('id_grupo').options[1]?.value || '1';"))
    set_valor(driver, "fecha_inicio", (date.today() - timedelta(days=30)).strftime("%Y-%m-%d"))
    set_valor(driver, "fecha_fin", (date.today() + timedelta(days=60)).strftime("%Y-%m-%d"))
    p = shot(driver, "20-periodizacion-formulario-lleno")
    driver.execute_script("const f=document.getElementById('formMacro'); f.noValidate=true; f.requestSubmit();")
    titulo, html = esperar_swal(driver, timeout=15)
    exito = "exitosamente" in html.lower() or "exitosa" in titulo.lower() or "registrado" in html.lower()
    p2 = shot(driver, "21-periodizacion-registro-exitoso")
    cerrar_swal(driver)
    registrar("UI-16", "Periodizacion: macrociclo valido via interfaz", exito,
              "Swal: '" + titulo + "' " + html[:80], p2)

    # ========================= RBAC: 403 sin permisos =======================
    logout(driver)
    login(driver, "qa.pm.noperm@qa.test", "ClaveQA123*")
    driver.get(BASE + "?p=atleta")
    time.sleep(1.2)
    cuerpo = driver.execute_script("return document.body.innerText.substring(0, 400);")
    bloqueado = driver.execute_script("return document.title") != "" and ("403" in driver.page_source or "denegado" in cuerpo.lower() or "no tienes permisos" in cuerpo.lower())
    p = shot(driver, "22-rbac-403-sin-permisos")
    registrar("UI-17", "RBAC: usuario sin permisos ve bloqueo 403 en la interfaz", bloqueado,
              (cuerpo or "")[:90].replace("\n", " "), p)

finally:
    with open(EVID + "/resultados-ui.json", "w", encoding="utf-8") as f:
        json.dump({"ts": TS, "cedula": CEDULA, "correo": CORREO, "resultados": RESULTADOS},
                  f, ensure_ascii=False, indent=2)
    aprobados = sum(1 for r in RESULTADOS if r["resultado"] == "APROBADO")
    print("\nRESUMEN: " + str(aprobados) + "/" + str(len(RESULTADOS)) + " aprobadas")
    driver.quit()
