<?php
/*
|--------------------------------------------------------------------------
| PROCESAMIENTO DEL MÓDULO DIRECCIÓN
|--------------------------------------------------------------------------
| Requiere que se encuentre disponible la conexión MySQLi $connect.
*/

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 2) . '/includes/session_config.php';
}

if (!isset($connect) || !($connect instanceof mysqli)) {
    error_log('direccion_procesar.php: conexión MySQLi no disponible.');
    return;
}

// Raíz del sitio: desde la carpeta del CMS subimos dos niveles.
$raizSitio = dirname(__DIR__,3);

$rutaQuienes = $raizSitio . '/quienes';
$rutaImagenes = $rutaQuienes . '/img';
$rutaSources = $rutaQuienes . '/sources';

$urlRetorno = basename($_SERVER['PHP_SELF']) . '?seccion=quienes-somos';
// Generar token CSRF para los formularios de Dirección
if (empty($_SESSION['csrf_direccion'])) {
    $_SESSION['csrf_direccion'] = bin2hex(random_bytes(32));
}

function direccionRedirigir(string $estado): void
{
    global $urlRetorno;
    header('Location: ' . $urlRetorno . '&direccion=' . urlencode($estado));
    exit;
}

function direccionCrearDirectorio(string $ruta): bool
{
    if (is_dir($ruta)) {
        return true;
    }

    return mkdir($ruta, 0755, true);
}

function direccionValidarArchivo(
    array $archivo,
    array $mimes,
    int $limite
): ?string {

    if (!isset($archivo['error'])) {
        return 'No se recibió información del archivo.';
    }

    switch ($archivo['error']) {
        case UPLOAD_ERR_OK:
            break;

        case UPLOAD_ERR_INI_SIZE:
            return 'El archivo supera el límite upload_max_filesize configurado en PHP.';

        case UPLOAD_ERR_FORM_SIZE:
            return 'El archivo supera el límite permitido por el formulario.';

        case UPLOAD_ERR_PARTIAL:
            return 'El archivo se recibió parcialmente.';

        case UPLOAD_ERR_NO_FILE:
            return 'No seleccionaste ningún archivo.';

        case UPLOAD_ERR_NO_TMP_DIR:
            return 'No existe el directorio temporal de PHP.';

        case UPLOAD_ERR_CANT_WRITE:
            return 'PHP no pudo escribir el archivo en el servidor.';

        case UPLOAD_ERR_EXTENSION:
            return 'Una extensión de PHP detuvo la carga.';

        default:
            return 'Error desconocido durante la carga del archivo.';
    }

    if ($archivo['size'] <= 0 || $archivo['size'] > $limite) {
        return 'El archivo está vacío o supera el límite de 20 MB.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($archivo['tmp_name']);

    if (!in_array($mime, $mimes, true)) {
        return 'El formato del archivo no está permitido.';
    }

    return null;
}

// Procesar únicamente operaciones válidas del módulo Dirección
$accionesDireccion = [
    'imagen',
    'plan',
    'manual',
    'reglamento'
];

$accion = $_POST['accion_direccion'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !in_array($accion, $accionesDireccion, true)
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

// Validar acceso dinámico a Quiénes Somos
if (!$chss->CanAccessSection('quienes-somos')) {
    http_response_code(403);
    exit('No tienes autorización para modificar estos contenidos.');
}
// Validar token CSRF
$token = (string)($_POST['csrf_direccion'] ?? '');



if (
    empty($_SESSION['csrf_direccion']) ||
    !hash_equals($_SESSION['csrf_direccion'], $token)
) {
    direccionRedirigir('error_csrf');
}

//$accion = $_POST['accion_direccion'] ?? '';

try {

    /*
    |--------------------------------------------------------------------------
    | 1. IMAGEN INSTITUCIONAL
    |--------------------------------------------------------------------------
    */

    if ($accion === 'imagen') {

        $archivo = $_FILES['imagen_direccion'] ?? [];

        $error = direccionValidarArchivo(
            $archivo,
            ['image/jpeg', 'image/png', 'image/webp'],
            5 * 1024 * 1024
        );

        if ($error !== null) {
            direccionRedirigir('error_imagen');
        }

        if (!direccionCrearDirectorio($rutaImagenes)) {
            direccionRedirigir('error_directorio');
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            default      => null
        };

        if ($extension === null) {
            direccionRedirigir('error_imagen');
        }

        $nombreImagen = 'director.' . $extension;
        $destino = $rutaImagenes . '/' . $nombreImagen;

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            direccionRedirigir('error_guardar');
        }

        $rutaBD = 'img/' . $nombreImagen;

        $stmt = $connect->prepare("
            UPDATE direccion
            SET imagen = ?
            WHERE activo = 1
            ORDER BY id_direccion DESC
            LIMIT 1
        ");

        $stmt->bind_param('s', $rutaBD);
        $stmt->execute();

        if ($stmt->affected_rows < 0) {
            direccionRedirigir('error_bd');
        }

        direccionRedirigir('imagen_ok');
    }

    /*
    |--------------------------------------------------------------------------
    | 2. PLAN DE TRABAJO
    |--------------------------------------------------------------------------
    */

    if ($accion === 'plan') {

        $archivo = $_FILES['plan_pdf'] ?? [];

        $error = direccionValidarArchivo(
            $archivo,
            ['application/pdf'],
            20 * 1024 * 1024
        );

        if ($error !== null) {
            direccionRedirigir('error_plan');
        }

        if (!direccionCrearDirectorio($rutaSources)) {
            direccionRedirigir('error_directorio');
        }

        $nombreArchivo = 'plan.pdf';
        $destino = $rutaSources . '/' . $nombreArchivo;

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            direccionRedirigir('error_guardar');
        }

        $rutaBD = 'sources/' . $nombreArchivo;

        $stmt = $connect->prepare("
            UPDATE direccion
            SET plan = ?
            WHERE activo = 1
            ORDER BY id_direccion DESC
            LIMIT 1
        ");

        $stmt->bind_param('s', $rutaBD);
        $stmt->execute();

        direccionRedirigir('plan_ok');
    }

    /*
    |--------------------------------------------------------------------------
    | 3. MANUAL Y REGLAMENTO
    |--------------------------------------------------------------------------
    */

    $documentos = [
        'manual' => [
            'campo' => 'manual_pdf',
            'archivo' => 'manual.pdf'
        ],
        'reglamento' => [
            'campo' => 'reglamento_pdf',
            'archivo' => 'reglamento.pdf'
        ]
    ];

    if (isset($documentos[$accion])) {

        $config = $documentos[$accion];
        $archivo = $_FILES[$config['campo']] ?? [];

        $error = direccionValidarArchivo(
            $archivo,
            ['application/pdf'],
            20 * 1024 * 1024
        );

        if ($error !== null) {
            direccionRedirigir('error_' . $accion);
        }

        if (!direccionCrearDirectorio($rutaSources)) {
            direccionRedirigir('error_directorio');
        }

        $destino = $rutaSources . '/' . $config['archivo'];

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            direccionRedirigir('error_guardar');
        }

        direccionRedirigir($accion . '_ok');
    }

} catch (Throwable $e) {
    error_log('Error en módulo Dirección: ' . $e->getMessage());
    direccionRedirigir('error_general');
}
