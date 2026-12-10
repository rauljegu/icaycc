<?php

// Identificar operaciones propias de Secretaría Administrativa
$accion = $_POST['accion_administrativa'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !in_array($accion, ['descripcion', 'imagen'], true)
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

// Validar permisos de Secretaría Administrativa
if (!$chss->CanAccessArea('SECRETARIA_ADMINISTRATIVA', 'puede_ver')) {
    http_response_code(403);
    exit('No tienes autorización para modificar Secretaría Administrativa.');
}

// Validar conexión
if (!isset($connect) || !($connect instanceof mysqli)) {
    error_log('administrativa_procesar.php: conexión MySQLi no disponible.');
    return;
}

// Validar token CSRF
if (
    empty($_SESSION['csrf_administrativa']) ||
    empty($_POST['csrf_administrativa']) ||
    !hash_equals(
        $_SESSION['csrf_administrativa'],
        $_POST['csrf_administrativa']
    )
) {
    http_response_code(403);
    exit('Token CSRF inválido.');
}

$adminIdSecretaria = 2;
$adminNombreImagen = 'administrativa';
$adminDirectorioImagen = dirname(__DIR__, 4) . '/secretarias/img';

if (empty($_SESSION['csrf_administrativa'])) {
    $_SESSION['csrf_administrativa'] = bin2hex(random_bytes(32));
}

function administrativaRedirigir(string $estado): void
{
    $parametros = array_merge($_GET, [
        'seccion' => 'secretaria-administrativa',
        'estado_administrativa' => $estado
    ]);

    header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($parametros));
    exit;
}



if (
    !isset($_POST['csrf_administrativa']) ||
    !hash_equals($_SESSION['csrf_administrativa'], $_POST['csrf_administrativa'])
) {
    administrativaRedirigir('csrf_error');
}



try {
    if ($accion === 'descripcion') {
        $descripcion = trim($_POST['descripcion_administrativa'] ?? '');

        $stmt = $connect->prepare("
            UPDATE secretarias
            SET descripcion = ?
            WHERE id_secretarias = ?
              AND activo = 1
            LIMIT 1
        ");

        $stmt->bind_param('si', $descripcion, $adminIdSecretaria);
        $stmt->execute();

        administrativaRedirigir('descripcion_ok');
    }

    if ($accion === 'imagen') {
        $archivo = $_FILES['imagen_administrativa'] ?? [];

        if (
            !isset($archivo['error']) ||
            $archivo['error'] !== UPLOAD_ERR_OK ||
            $archivo['size'] <= 0 ||
            $archivo['size'] > 5 * 1024 * 1024
        ) {
            administrativaRedirigir('imagen_error');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($archivo['tmp_name']);

        $extensiones = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($extensiones[$mime])) {
            administrativaRedirigir('formato_error');
        }

        $extension = $extensiones[$mime];
        $nombreImagen = $adminNombreImagen . '.' . $extension;
        $destino = $adminDirectorioImagen . '/' . $nombreImagen;

        if (!is_dir($adminDirectorioImagen) || !is_writable($adminDirectorioImagen)) {
            administrativaRedirigir('directorio_error');
        }

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            administrativaRedirigir('guardar_error');
        }

        $stmt = $connect->prepare("
            UPDATE secretarias
            SET imagen = ?
            WHERE id_secretarias = ?
              AND activo = 1
            LIMIT 1
        ");

        $stmt->bind_param('si', $nombreImagen, $adminIdSecretaria);

        if (!$stmt->execute()) {
            @unlink($destino);
            administrativaRedirigir('bd_error');
        }

        foreach (['jpg', 'png', 'webp'] as $ext) {
            $anterior = $adminDirectorioImagen . '/' . $adminNombreImagen . '.' . $ext;

            if ($ext !== $extension && is_file($anterior)) {
                @unlink($anterior);
            }
        }

        administrativaRedirigir('imagen_ok');
    }
} catch (Throwable $e) {
    error_log('Secretaría Administrativa: ' . $e->getMessage());
    administrativaRedirigir('error');
}
