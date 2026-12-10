<?php
/*
 * ==========================================
 * PROCESADOR: UNIDAD DE VINCULACIÓN
 * Actualiza únicamente unidades.descripcion
 * ==========================================
 */

// Identificar la operación propia del módulo
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    ($_POST['accion_vinculacion'] ?? '') !== 'guardar_descripcion'
) {
    return;
}

// Inicializar sesión
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

// Cargar funciones de autenticación
require_once dirname(__DIR__, 3) . '/includes/functions.php';

// Recuperar instancia de Login
if (!isset($chss) || !($chss instanceof Login)) {
    $chss = new Login();
}

// Validar sesión
if (!$chss->SessionCheck()) {
    header('Location: /admin/includes/logout.php');
    exit;
}

// Validar permisos del área Vinculación
if (!$chss->CanAccessArea('VINCULACION', 'puede_ver')) {
    http_response_code(403);
    exit('No tienes autorización para modificar Vinculación.');
}

function vinculacionRedirigir(string $estado): never
{
    header(
        'Location: secciones.php?seccion=vinculacion&vinculacion_info=' .
        rawurlencode($estado),
        true,
        303
    );
    exit;
}

/* Validar conexión MySQLi del CMS. */
if (!isset($connect) || !($connect instanceof mysqli)) {
    vinculacionRedirigir('error_conexion');
}

/* Validar CSRF. */
$token = $_POST['csrf_vinculacion'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['vinculacion_csrf']) ||
    !hash_equals($_SESSION['vinculacion_csrf'], $token)
) {
    vinculacionRedirigir('error_token');
}

/* Recibir y validar el único campo editable. */
$descripcion = trim($_POST['descripcion'] ?? '');

if ($descripcion === '') {
    vinculacionRedirigir('descripcion_vacia');
}

/* Confirmar que existe la unidad esperada. */
$sqlExiste = "
    SELECT id_unidades
    FROM unidades
    WHERE id_unidades = 4
    LIMIT 1
";

$resultadoExiste = $connect->query($sqlExiste);

if (!$resultadoExiste || $resultadoExiste->num_rows !== 1) {
    vinculacionRedirigir('error_unidad');
}

/* Actualizar exclusivamente la descripción. */
$sqlActualizar = "
    UPDATE unidades
    SET descripcion = ?
    WHERE id_unidades = 4
    LIMIT 1
";

$stmtVinculacion = $connect->prepare($sqlActualizar);

if (!$stmtVinculacion) {
    vinculacionRedirigir('error_bd');
}

$stmtVinculacion->bind_param('s', $descripcion);

if (!$stmtVinculacion->execute()) {
    $stmtVinculacion->close();
    vinculacionRedirigir('error_bd');
}

$stmtVinculacion->close();

vinculacionRedirigir('guardado');
