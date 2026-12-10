<?php
/* ==========================================
   PROCESADOR: INFORMACIÓN SECRETARÍA ACADÉMICA
   ========================================== */

// Comprobar que exista una operación válida
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    ($_POST['accion_academica'] ?? '') !== 'guardar_informacion'
) {
    return;
}

// Inicializar sesión y funciones únicamente para esta operación
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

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

// Validar acceso completo a Secretaría Académica
if (!$chss->CanAccessArea('SECRETARIA_ACADEMICA', 'puede_ver')) {
    http_response_code(403);
    exit('No tienes autorización para modificar Secretaría Académica.');
}


function academicaInfoRedirigir(string $estado): void
{
    header(
        'Location: ' . basename($_SERVER['PHP_SELF']) .
        '?seccion=secretaria-academica&academica_info=' .
        urlencode($estado)
    );
    exit;
}

// ==========================================
// 1. VALIDAR CONEXIÓN
// ==========================================

if (!isset($connect) || !($connect instanceof mysqli)) {
    academicaInfoRedirigir('error_conexion');
}

// ==========================================
// 2. VALIDAR TOKEN CSRF
// ==========================================

$token = $_POST['csrf_academica_info'] ?? '';

if (
    empty($_SESSION['csrf_academica_info']) ||
    !hash_equals($_SESSION['csrf_academica_info'], $token)
) {
    academicaInfoRedirigir('error_token');
}

// ==========================================
// 3. RECIBIR DESCRIPCIÓN
// ==========================================

$descripcion = trim($_POST['descripcion'] ?? '');

if ($descripcion === '') {
    academicaInfoRedirigir('descripcion_vacia');
}

// ==========================================
// 4. LOCALIZAR SECRETARÍA
// ==========================================

$sql = "SELECT id_secretarias, imagen
        FROM secretarias
        WHERE nombre = 'Académica'
          AND activo = 1
        LIMIT 1";

$resultado = $connect->query($sql);

if (!$resultado || $resultado->num_rows !== 1) {
    academicaInfoRedirigir('error_secretaria');
}

$secretaria = $resultado->fetch_assoc();

$idSecretaria = (int)$secretaria['id_secretarias'];

// ==========================================
// 5. PROCESAR IMAGEN (OPCIONAL)
// ==========================================

// Identificar el tipo de usuario desde el directorio padre de cms
$tipoUsuario = basename(dirname(__DIR__));

// Obtener la raíz del sitio, independientemente del tipo de usuario
$raizSitio = dirname(__DIR__, 4);

// Directorio físico de imágenes
$directorioImagen = $raizSitio . '/secretarias/img';																  

$nombreImagen = 'academica.jpg';

$hayImagen = isset($_FILES['imagen']) &&
             $_FILES['imagen']['error'] !== UPLOAD_ERR_NO_FILE;

if ($hayImagen) {

    if ($_FILES['imagen']['error'] !== UPLOAD_ERR_OK) {
        academicaInfoRedirigir('error_carga');
    }

    // Límite: 5 MB
    if ($_FILES['imagen']['size'] > 5 * 1024 * 1024) {
        academicaInfoRedirigir('imagen_grande');
    }

    // Validar que sea realmente JPEG
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES['imagen']['tmp_name']);

    if ($mime !== 'image/jpeg') {
        academicaInfoRedirigir('formato_imagen');
    }

    if (!is_dir($directorioImagen) ||
        !is_writable($directorioImagen)) {
        academicaInfoRedirigir('error_directorio');
    }

    $destino = $directorioImagen . '/' . $nombreImagen;

    // La nueva imagen reemplaza a la anterior
    if (!move_uploaded_file(
        $_FILES['imagen']['tmp_name'],
        $destino
    )) {
        academicaInfoRedirigir('error_guardar_imagen');
    }
}

// ==========================================
// 6. ACTUALIZAR BASE DE DATOS
// ==========================================

if ($hayImagen) {

    $sql = "UPDATE secretarias
            SET descripcion = ?, imagen = ?
            WHERE id_secretarias = ?";

    $stmt = $connect->prepare($sql);

    if (!$stmt) {
        academicaInfoRedirigir('error_bd');
    }

    $stmt->bind_param(
        'ssi',
        $descripcion,
        $nombreImagen,
        $idSecretaria
    );

} else {

    $sql = "UPDATE secretarias
            SET descripcion = ?
            WHERE id_secretarias = ?";

    $stmt = $connect->prepare($sql);

    if (!$stmt) {
        academicaInfoRedirigir('error_bd');
    }

    $stmt->bind_param(
        'si',
        $descripcion,
        $idSecretaria
    );
}

if (!$stmt->execute()) {
    $stmt->close();
    academicaInfoRedirigir('error_bd');
}

$stmt->close();

academicaInfoRedirigir('guardado');
