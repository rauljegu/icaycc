<?php
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

if (!isset($connect) || !($connect instanceof mysqli)) {
    error_log('tecnica_procesar.php: conexión MySQLi no disponible.');
    return;
}

$tecnicaIdSecretaria = 3;
$tecnicaNombreImagen = 'tecnica';
$tecnicaDirectorioImagen = dirname(__DIR__, 4) . '/secretarias/img';

if (empty($_SESSION['csrf_tecnica'])) {
    $_SESSION['csrf_tecnica'] = bin2hex(random_bytes(32));
}

function tecnicaRedirigir(string $estado): void
{
    $parametros = array_merge($_GET, [
        'seccion' => 'secretaria-tecnica',
        'estado_tecnica' => $estado
    ]);

    header('Location: ' . $_SERVER['PHP_SELF'] . '?' . http_build_query($parametros));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !isset($_POST['accion_tecnica'])) {
    return;
}

if (
    !isset($_POST['csrf_tecnica']) ||
    !hash_equals($_SESSION['csrf_tecnica'], $_POST['csrf_tecnica'])
) {
    tecnicaRedirigir('csrf_error');
}

$accion = $_POST['accion_tecnica'];

try {
    if ($accion === 'descripcion') {
        $descripcion = trim($_POST['descripcion_tecnica'] ?? '');

        $stmt = $connect->prepare("
            UPDATE secretarias
            SET descripcion = ?
            WHERE id_secretarias = ?
              AND activo = 1
            LIMIT 1
        ");

        $stmt->bind_param('si', $descripcion, $tecnicaIdSecretaria);
        $stmt->execute();

        tecnicaRedirigir('descripcion_ok');
    }

    if ($accion === 'imagen') {
        $archivo = $_FILES['imagen_tecnica'] ?? [];

        if (
            !isset($archivo['error']) ||
            $archivo['error'] !== UPLOAD_ERR_OK ||
            $archivo['size'] <= 0 ||
            $archivo['size'] > 5 * 1024 * 1024
        ) {
            tecnicaRedirigir('imagen_error');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($archivo['tmp_name']);

        $extensiones = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
        ];

        if (!isset($extensiones[$mime])) {
            tecnicaRedirigir('formato_error');
        }

        $extension = $extensiones[$mime];
        $nombreImagen = $tecnicaNombreImagen . '.' . $extension;
        $destino = $tecnicaDirectorioImagen . '/' . $nombreImagen;

        if (!is_dir($tecnicaDirectorioImagen) || !is_writable($tecnicaDirectorioImagen)) {
            tecnicaRedirigir('directorio_error');
        }

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            tecnicaRedirigir('guardar_error');
        }

        $stmt = $connect->prepare("
            UPDATE secretarias
            SET imagen = ?
            WHERE id_secretarias = ?
              AND activo = 1
            LIMIT 1
        ");

        $stmt->bind_param('si', $nombreImagen, $tecnicaIdSecretaria);

        if (!$stmt->execute()) {
            @unlink($destino);
            tecnicaRedirigir('bd_error');
        }

        foreach (['jpg', 'png', 'webp'] as $ext) {
            $anterior = $tecnicaDirectorioImagen . '/' . $tecnicaNombreImagen . '.' . $ext;

            if ($ext !== $extension && is_file($anterior)) {
                @unlink($anterior);
            }
        }

        tecnicaRedirigir('imagen_ok');
    }
} catch (Throwable $e) {
    error_log('Secretaría Técnica: ' . $e->getMessage());
    tecnicaRedirigir('error');
}
