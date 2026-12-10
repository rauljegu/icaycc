<?php
/*
 * Procesador del módulo Descargables de Comunicación.
 * Requiere que se haya definido $connect como conexión MySQLi.
 */

// Integración con el sistema centralizado de almacenamiento de ICAyCC.
$raizProyecto = dirname(__DIR__, 4);
require_once $raizProyecto . '/includes/storage.php';

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

// Generar token CSRF si todavía no existe
if (empty($_SESSION['csrf_comunicacion_descargables'])) {
    $_SESSION['csrf_comunicacion_descargables'] = bin2hex(random_bytes(32));
}

// Identificar operaciones propias de Descargables
$esPostDescargables = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['accion_descargable'])
);

// Validar sesión y permisos para administrar Descargables
if ($esPostDescargables) {

    require_once dirname(__DIR__, 3) . '/includes/functions.php';

    if (!isset($chss) || !($chss instanceof Login)) {
        $chss = new Login();
    }

    // Validar sesión
    if (!$chss->SessionCheck()) {
        header('Location: /admin/includes/logout.php');
        exit;
    }

    // Validar permiso del área de Comunicación
    if (!$chss->CanAccessArea('COMUNICACION', 'puede_ver')) {
        http_response_code(403);
        exit('No tienes autorización para administrar los descargables de Comunicación.');
    }
}

if (!isset($connect) || !($connect instanceof mysqli)) {
    throw new RuntimeException('No está disponible la conexión MySQLi $connect.');
}

if (!function_exists('com_desc_flash')) {
    function com_desc_flash(string $tipo, string $mensaje): void {
        $_SESSION['com_desc_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }
}

if (!function_exists('com_desc_redirect')) {
    function com_desc_redirect(): never {
        header('Location: secciones.php?seccion=comunicacion#descargablesAdmin');
        exit;
    }
}

if (!function_exists('com_desc_borrar_archivo_local')) {
    function com_desc_borrar_archivo_local(?string $ruta): void {
        if (!$ruta || strpos($ruta, 'comunicacion/descargables/') !== 0) {
            return; // Nunca elimina archivos heredados de WordPress.
        }
        $raiz = realpath($_SERVER['DOCUMENT_ROOT'] . '/comunicacion/descargables');
        $archivo = realpath($_SERVER['DOCUMENT_ROOT'] . '/' . $ruta);
        if ($raiz && $archivo && strpos($archivo, $raiz . DIRECTORY_SEPARATOR) === 0 && is_file($archivo)) {
            @unlink($archivo);
        }
    }
}

if (!function_exists('com_desc_subir_archivo')) {
    function com_desc_subir_archivo(
        string $campo,
        string $directorio,
        array $extensiones,
        bool $obligatorio = false
    ): ?string {
        if (!isset($_FILES[$campo]) || $_FILES[$campo]['error'] === UPLOAD_ERR_NO_FILE) {
            if ($obligatorio) {
                throw new RuntimeException('Selecciona el archivo que se va a publicar.');
            }
            return null;
        }

        $archivo = $_FILES[$campo];

        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al recibir el archivo. Código: ' . (int)$archivo['error']);
        }

        if (!is_uploaded_file($archivo['tmp_name'])) {
            throw new RuntimeException('La carga del archivo no es válida.');
        }

        if ((int)$archivo['size'] <= 0 || (int)$archivo['size'] > 30 * 1024 * 1024) {
            throw new RuntimeException('El archivo debe tener un tamaño máximo de 30 MB.');
        }

        $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, $extensiones, true)) {
            throw new RuntimeException('Extensión no permitida para el archivo seleccionado.');
        }

        if (!is_writable($directorio)) {
            throw new RuntimeException('Apache no tiene permisos de escritura en /comunicacion/descargables.');
        }

        $nombre = bin2hex(random_bytes(12)) . '.' . $extension;
        $destino = $directorio . DIRECTORY_SEPARATOR . $nombre;

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            throw new RuntimeException('No se pudo guardar el archivo en el servidor.');
        }

        return 'comunicacion/descargables/' . $nombre;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_descargable'])) {
    $token = (string)($_POST['csrf_comunicacion_descargables'] ?? '');
    if (empty($_SESSION['csrf_comunicacion_descargables']) ||
        !hash_equals($_SESSION['csrf_comunicacion_descargables'], $token)) {
        com_desc_flash('danger', 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.');
        com_desc_redirect();
    }

    try {
        $accion = (string)$_POST['accion_descargable'];

        if ($accion === 'eliminar') {
            $id = filter_var($_POST['id_descargable'] ?? null, FILTER_VALIDATE_INT);
            if (!$id) {
                throw new RuntimeException('Identificador de descargable no válido.');
            }

            $stmt = $connect->prepare('SELECT archivo, vista_previa FROM comunicacion_descargables WHERE id_descargable = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $registro = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$registro) {
                throw new RuntimeException('El descargable que intentas eliminar no existe.');
            }

            $stmt = $connect->prepare('DELETE FROM comunicacion_descargables WHERE id_descargable = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();

            com_desc_borrar_archivo_local($registro['archivo']);
            if ($registro['vista_previa'] !== $registro['archivo']) {
                com_desc_borrar_archivo_local($registro['vista_previa']);
            }

            com_desc_flash('success', 'Descargable eliminado.');
            com_desc_redirect();
        }

        if (!in_array($accion, ['guardar', 'nuevo'], true)) {
            throw new RuntimeException('Acción no reconocida.');
        }

        // La ruta debe estar declarada en config/upload-directories.txt,
        // existir y tener permisos de escritura asignados por el script central.
        $directorioDescargables = icaycc_storage_path(
            'comunicacion/descargables',
            true
        );

        $id = (int)($_POST['id_descargable'] ?? 0);
        $grupo = (string)($_POST['grupo'] ?? '');
        $gruposPermitidos = ['documentos', 'logos_horizontales', 'logos_verticales'];
        if (!in_array($grupo, $gruposPermitidos, true)) {
            throw new RuntimeException('Selecciona un grupo válido.');
        }

        $titulo = trim((string)($_POST['titulo'] ?? ''));
        if ($titulo === '' || mb_strlen($titulo) > 255) {
            throw new RuntimeException('El título es obligatorio y debe tener máximo 255 caracteres.');
        }

        $orden = filter_var($_POST['orden'] ?? 0, FILTER_VALIDATE_INT);
        $orden = ($orden === false) ? 0 : (int)$orden;
        $activo = isset($_POST['activo']) ? 1 : 0;

        $archivoAnterior = trim((string)($_POST['archivo_actual'] ?? ''));
        $vistaAnterior = trim((string)($_POST['vista_previa_actual'] ?? ''));

        $nuevoArchivo = com_desc_subir_archivo(
            'archivo',
            $directorioDescargables,
            ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'png', 'jpg', 'jpeg', 'webp', 'svg'],
            $accion === 'nuevo'
        );
        $nuevoPreview = com_desc_subir_archivo(
            'vista_previa',
            $directorioDescargables,
            ['png', 'jpg', 'jpeg', 'webp'],
            false
        );

        $archivo = $nuevoArchivo ?: $archivoAnterior;
        $vistaPrevia = $nuevoPreview ?: $vistaAnterior;

        if ($archivo === '') {
            throw new RuntimeException('El registro debe tener un archivo asociado.');
        }

        if ($accion === 'nuevo') {
            $stmt = $connect->prepare(
                'INSERT INTO comunicacion_descargables (grupo, titulo, archivo, vista_previa, activo, orden)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param('ssssii', $grupo, $titulo, $archivo, $vistaPrevia, $activo, $orden);
            $stmt->execute();
            $stmt->close();
            com_desc_flash('success', 'Descargable agregado correctamente.');
        } else {
            if ($id <= 0) {
                throw new RuntimeException('Identificador de descargable no válido.');
            }

            $stmt = $connect->prepare(
                'UPDATE comunicacion_descargables
                 SET grupo = ?, titulo = ?, archivo = ?, vista_previa = ?, activo = ?, orden = ?
                 WHERE id_descargable = ?'
            );
            $stmt->bind_param('ssssiii', $grupo, $titulo, $archivo, $vistaPrevia, $activo, $orden, $id);
            $stmt->execute();
            $stmt->close();

            if ($nuevoArchivo && $archivoAnterior !== $archivo) {
                com_desc_borrar_archivo_local($archivoAnterior);
            }
            if ($nuevoPreview && $vistaAnterior !== $vistaPrevia && $vistaAnterior !== $archivoAnterior) {
                com_desc_borrar_archivo_local($vistaAnterior);
            }

            com_desc_flash('success', 'Cambios del descargable guardados.');
        }

    } catch (Throwable $e) {
        if (!empty($nuevoArchivo)) {
            com_desc_borrar_archivo_local($nuevoArchivo);
        }
        if (!empty($nuevoPreview)) {
            com_desc_borrar_archivo_local($nuevoPreview);
        }
        com_desc_flash('danger', $e->getMessage());
    }

    com_desc_redirect();
}


$stmtDescargables = $connect->query(
    "SELECT * FROM comunicacion_descargables
     ORDER BY FIELD(grupo, 'documentos', 'logos_horizontales', 'logos_verticales'), orden ASC, id_descargable ASC"
);
$comunicacionDescargables = $stmtDescargables ? $stmtDescargables->fetch_all(MYSQLI_ASSOC) : [];
