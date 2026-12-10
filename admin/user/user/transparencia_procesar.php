<?php
/*
|--------------------------------------------------------------------------
| PROCESADOR DEL MÓDULO DE TRANSPARENCIA
|--------------------------------------------------------------------------
| Requiere la conexión MySQLi $connect.
*/

// Verificar que exista la conexión
if (!isset($connect) || !($connect instanceof mysqli)) {
    error_log('Transparencia: no hay conexión MySQLi disponible.');
    return;
}

// Identificar operaciones propias del módulo Transparencia
$accion = $_POST['accion_transparencia'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    $accion !== 'actualizar_introduccion'
) {
    return;
}

// Validar sesión y permisos
require_once dirname(__DIR__, 2) . '/includes/functions.php';

if (!isset($chss) || !($chss instanceof Login)) {
    $chss = new Login();
}

if (!$chss->SessionCheck()) {
    header('Location: /admin/includes/logout.php');
    exit;
}

// Validar autorización dinámica de Quiénes Somos
if (!$chss->CanAccessSection('quienes-somos')) {
    http_response_code(403);
    exit('No tienes autorización para modificar estos contenidos.');
}
// Validar token CSRF
$tokenSesion = $_SESSION['csrf_transparencia'] ?? '';
$tokenFormulario = $_POST['csrf_transparencia'] ?? '';

if (
    empty($tokenSesion) ||
    empty($tokenFormulario) ||
    !hash_equals($tokenSesion, $tokenFormulario)
) {
    header('Location: secciones.php?seccion=quienes-somos&transparencia=error');
    exit;
}

// Recuperar y validar el contenido
$introduccion = trim($_POST['introduccion'] ?? '');

if ($introduccion === '') {
	header('Location: secciones.php?seccion=quienes-somos&transparencia=error');
	exit;
}

try {

    // Actualizar el texto introductorio
    $sql = "
        UPDATE transparencia_textos
        SET contenido = ?
        WHERE identificador = 'introduccion'
          AND activo = 1
    ";

    $stmt = $connect->prepare($sql);

    if (!$stmt) {
        throw new Exception($connect->error);
    }

    $stmt->bind_param('s', $introduccion);

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    // Verificar que exista el registro.
    // affected_rows puede ser 0 cuando el contenido no cambió.
    $sqlVerificar = "
        SELECT COUNT(*)
        FROM transparencia_textos
        WHERE identificador = 'introduccion'
          AND activo = 1
    ";

    $resultado = $connect->query($sqlVerificar);

    if (!$resultado) {
        throw new Exception($connect->error);
    }

    $existe = (int) $resultado->fetch_row()[0];

    $stmt->close();

    if ($existe > 0) {
		header('Location: secciones.php?seccion=quienes-somos&transparencia=actualizado');
		exit;
    }

    throw new Exception('No existe el texto introductorio en la tabla.');

} catch (Throwable $e) {

    error_log('Error al actualizar Transparencia: ' . $e->getMessage());
	header('Location: secciones.php?seccion=quienes-somos&transparencia=error');
	exit;
}