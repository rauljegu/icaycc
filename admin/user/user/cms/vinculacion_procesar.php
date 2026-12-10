<?php
/*
 * ==========================================
 * PROCESADOR: UNIDAD DE VINCULACIÓN
 * Actualiza únicamente unidades.descripcion
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    ($_POST['accion_vinculacion'] ?? '') !== 'guardar_descripcion'
) {
    return;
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
