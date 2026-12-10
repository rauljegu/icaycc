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

// Procesar únicamente solicitudes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}
// Verificar permiso de edición del grupo Quiénes somos
if (!isset($puedeEditarQuienesSomos) || !$puedeEditarQuienesSomos) {
    http_response_code(403);
    exit('No tienes permiso para modificar estos contenidos.');
}
// Identificar la acción solicitada
$accion = $_POST['accion_transparencia'] ?? '';

if ($accion !== 'actualizar_introduccion') {
    return;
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