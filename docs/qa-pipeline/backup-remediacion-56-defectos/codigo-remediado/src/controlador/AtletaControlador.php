<?php

ob_start();

if (empty($_SESSION['id'])) {
    header('Location: ?p=login');
    exit;
}

use GrupoProyecto\SisBiomec\modelo\Atleta;
use GrupoProyecto\SisBiomec\modelo\Notificacion;
use GrupoProyecto\SisBiomec\seguridad\Bitacora;
use GrupoProyecto\SisBiomec\seguridad\Autorizacion;

$objAtleta = new Atleta();

// BCK-08: solo GET y POST son metodos soportados por este endpoint
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    if (ob_get_level()) { ob_end_clean(); }
    header('Allow: GET, POST');
    http_response_code(405);
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Metodo HTTP no soportado.']);
    exit;
}

function jsonSalida($datos) {
    if (ob_get_level()) ob_end_clean();
    header('Content-Type: application/json');
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // BCK-07: un body JSON sobre un endpoint que espera form no se procesa
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        if (ob_get_level()) { ob_end_clean(); }
        http_response_code(415);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Content-Type no soportado: este endpoint espera application/x-www-form-urlencoded.']);
        exit;
    }
    $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

    if ($accion === 'guardar') {
        Autorizacion::exigir('atletas', 'crear');
        try {
            $datos = $_POST;
 $objAtleta->setDatos($datos);

 if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
 $fotoRuta = $objAtleta->procesarFoto($_FILES['foto'], null);
                $objAtleta->setCampo('foto', $fotoRuta);
            }

            if ($objAtleta->hayErrores()) {
                jsonSalida(['status' => 'warning', 'errores' => $objAtleta->obtenerErrores()]);
            }

            $resultado = $objAtleta->guardar();

            if ($resultado) {
                Bitacora::registrar($_SESSION['id'], 'Atleta', 'INSERT', null);

                $datosFiltrados = $_POST;
                unset($datosFiltrados['accion']);
                $datosFiltrados['nombres'] = $datosFiltrados['nombres'] ?? '';
                $datosFiltrados['apellidos'] = $datosFiltrados['apellidos'] ?? '';
                $datosFiltrados['cedula'] = $datosFiltrados['cedula'] ?? '';

                Notificacion::NotificarAtletas('CREATE', $datosFiltrados, (int)$objAtleta->getCampo('id_atleta'));

                jsonSalida(['status' => 'success', 'message' => 'Atleta registrado correctamente.']);
            } else {
                jsonSalida(['status' => 'error', 'message' => 'Error al registrar el atleta en la base de datos.']);
            }
        } catch (\Throwable $e) {
            error_log("AtletaControlador::guardar: " . $e->getMessage());
            jsonSalida(['status' => 'error', 'message' => 'Error interno del servidor.']);
        }
    }

    if ($accion === 'editar') {
        Autorizacion::exigir('atletas', 'editar');
        try {
            $datos = $_POST;
 $idAtleta = (int)($datos['id_atleta'] ?? 0);

            $objAtleta->setDatos($datos);

            if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
                $actual = $objAtleta->obtenerDetallePorId($idAtleta);
                $fotoActual = $actual['foto'] ?? null;
                $fotoRuta = $objAtleta->procesarFoto($_FILES['foto'], $fotoActual);
                $objAtleta->setCampo('foto', $fotoRuta);
            }

            if ($objAtleta->hayErrores()) {
                jsonSalida(['status' => 'warning', 'errores' => $objAtleta->obtenerErrores()]);
            }

            $resultado = $objAtleta->actualizar();

            if ($resultado) {
                Bitacora::registrar($_SESSION['id'], 'Atleta', 'UPDATE', $idAtleta);

                $datosFiltrados = $_POST;
                unset($datosFiltrados['accion']);
                $datosFiltrados['nombres'] = $datosFiltrados['nombres'] ?? '';
                $datosFiltrados['apellidos'] = $datosFiltrados['apellidos'] ?? '';
                $datosFiltrados['cedula'] = $datosFiltrados['cedula'] ?? '';

                Notificacion::NotificarAtletas('UPDATE', $datosFiltrados, $idAtleta);

                jsonSalida(['status' => 'success', 'message' => 'Atleta actualizado correctamente.']);
            } else {
                jsonSalida(['status' => 'error', 'message' => 'Error al actualizar el atleta en la base de datos.']);
            }
        } catch (\Throwable $e) {
            error_log("AtletaControlador::editar: " . $e->getMessage());
            jsonSalida(['status' => 'error', 'message' => 'Error interno del servidor.']);
        }
    }

    if ($accion === 'eliminar') {
        Autorizacion::exigir('atletas', 'eliminar');
        try {
            $id = (int)($_POST['id_atleta'] ?? 0);

            if ($id > 0) {
                $resultado = $objAtleta->eliminar($id);

                if ($resultado) {
                    Bitacora::registrar($_SESSION['id'], 'Atleta', 'DELETE', $id);

                    $datosNotif = [
                        'nombres' => '',
                        'apellidos' => '',
                        'cedula' => ''
                    ];
                    $detalle = $objAtleta->obtenerDetallePorId($id);
                    if ($detalle) {
                        $datosNotif['nombres'] = $detalle['nombres'] ?? '';
                        $datosNotif['apellidos'] = $detalle['apellidos'] ?? '';
                        $datosNotif['cedula'] = $detalle['cedula'] ?? '';
                    }

                    Notificacion::NotificarAtletas('DELETE', $datosNotif, $id);

                    jsonSalida(['status' => 'success', 'message' => 'Atleta desactivado correctamente.']);
                } else {
                    jsonSalida(['status' => 'error', 'message' => 'No se pudo desactivar el atleta.']);
                }
            } else {
                jsonSalida(['status' => 'error', 'message' => 'ID de atleta no proporcionado.']);
            }
        } catch (\Throwable $e) {
            error_log("AtletaControlador::eliminar: " . $e->getMessage());
            jsonSalida(['status' => 'error', 'message' => 'Error interno del servidor.']);
        }
    }

    jsonSalida(['status' => 'error', 'message' => 'Acción no reconocida.']);
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $accion = $_GET['accion'] ?? '';

    if ($accion === 'listar') {
        jsonSalida($objAtleta->listar());
    }

    if ($accion === 'obtener' && isset($_GET['id'])) {
        $detalle = $objAtleta->obtenerDetallePorId((int)$_GET['id']);
        if (!$detalle) {
            // INT-03: recurso inexistente responde 404, no 200 con null
            http_response_code(404);
            jsonSalida(['status' => 'error', 'message' => 'Atleta no encontrado.']);
        }
        // BCK-02: el token de asistencia y los datos medicos solo se exponen
        // a usuarios con permiso de gestion sobre atletas
        if (!Autorizacion::verificar('atletas', 'gestionar')) {
            unset(
                $detalle['token_asistencia'],
                $detalle['grupo_sanguineo'],
                $detalle['alergias'],
                $detalle['condiciones_previas'],
                $detalle['contacto_emergencia_nombre'],
                $detalle['contacto_emergencia_telefono'],
                $detalle['contacto_emergencia_parentesco'],
                $detalle['seguro_medico'],
                $detalle['numero_feveda'],
                $detalle['club_procedencia']
            );
        }
        jsonSalida($detalle);
    }

    if ($accion === 'categorias') {
        jsonSalida($objAtleta->obtenerCategorias());
    }

    require_once 'vista/atleta.php';
}
