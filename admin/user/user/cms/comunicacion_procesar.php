<?php
/*
 * CMS - Unidad de Comunicación
 * Actualiza exclusivamente unidades.descripcion para id_unidades = 3.
 * Requiere $connect (MySQLi) y agenda_sanitizar_descripcion().
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}
// Identificar operaciones propias de Comunicación
$esPostComunicacion = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['guardar_descripcion_comunicacion'])
);

// Validar sesión y permisos para actualizar Comunicación
if ($esPostComunicacion) {

    require_once dirname(__DIR__, 3) . '/includes/functions.php';

    if (!isset($chss) || !($chss instanceof Login)) {
        $chss = new Login();
    }

    // Validar sesión
    if (!$chss->SessionCheck()) {
        header('Location: /admin/includes/logout.php');
        exit;
    }

    // Comunicación pertenece al área COMUNICACION
    if (!$chss->CanAccessArea('COMUNICACION', 'puede_ver')) {
        http_response_code(403);
        exit('No tienes autorización para modificar la Unidad de Comunicación.');
    }
}
if (empty($_SESSION['csrf_comunicacion'])) {
    $_SESSION['csrf_comunicacion'] = bin2hex(random_bytes(32));
}

$comunicacionMensaje = '';
$comunicacionUnidad = null;

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['guardar_descripcion_comunicacion'])
) {
    try {
        if (
            empty($_POST['csrf_comunicacion']) ||
            !hash_equals($_SESSION['csrf_comunicacion'], $_POST['csrf_comunicacion'])
        ) {
            throw new Exception('La solicitud no es válida. Recarga la página.');
        }

        if (!isset($connect) || !($connect instanceof mysqli)) {
            throw new Exception('No hay conexión disponible con la base de datos.');
        }

        if (!function_exists('agenda_sanitizar_descripcion')) {
            throw new Exception('No está disponible la función de sanitización de Agenda.');
        }

        $descripcion = agenda_sanitizar_descripcion(
            (string)($_POST['descripcion'] ?? '')
        );

        $stmt = $connect->prepare(
            "UPDATE unidades SET descripcion = ? WHERE id_unidades = 3"
        );

        if (!$stmt) {
            throw new Exception('No se pudo preparar la actualización: ' . $connect->error);
        }

        $stmt->bind_param('s', $descripcion);

        if (!$stmt->execute()) {
            throw new Exception('No se pudo guardar la descripción: ' . $stmt->error);
        }

        if ($stmt->affected_rows === 0) {
            $verificar = $connect->query(
                "SELECT id_unidades FROM unidades WHERE id_unidades = 3"
            );

            if (!$verificar || $verificar->num_rows === 0) {
                $stmt->close();
                throw new Exception('No se encontró la Unidad de Comunicación.');
            }
        }

        $stmt->close();

        $_SESSION['mensaje_comunicacion'] = [
            'tipo' => 'success',
            'texto' => 'La descripción de la Unidad de Comunicación se actualizó correctamente.'
        ];

        header('Location: secciones.php?seccion=comunicacion#comunicacionDescripcion');
        exit;

    } catch (Throwable $e) {
        $comunicacionMensaje = $e->getMessage();
    }
}

if (isset($_SESSION['mensaje_comunicacion'])) {
    $comunicacionMensaje = $_SESSION['mensaje_comunicacion'];
    unset($_SESSION['mensaje_comunicacion']);
}

if (isset($connect) && $connect instanceof mysqli) {
    $stmt = $connect->prepare(
        "SELECT nombre, descripcion
         FROM unidades
         WHERE id_unidades = 3
         LIMIT 1"
    );

    if ($stmt && $stmt->execute()) {
        $resultado = $stmt->get_result();
        $comunicacionUnidad = $resultado->fetch_assoc();
        $stmt->close();
    }
}
