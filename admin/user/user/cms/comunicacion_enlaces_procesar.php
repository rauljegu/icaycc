<?php
// Incluir desde secciones.php antes de cualquier salida HTML.
// Requiere $connect (MySQLi) y agenda_h().

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

// Generar token CSRF si todavía no existe
if (empty($_SESSION['csrf_comunicacion_enlaces'])) {
    $_SESSION['csrf_comunicacion_enlaces'] = bin2hex(random_bytes(32));
}

// Identificar operaciones propias de Enlaces de Comunicación
$esPostComunicacionEnlaces = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['guardar_enlaces_comunicacion'])
);

// Validar sesión y permisos para administrar los enlaces
if ($esPostComunicacionEnlaces) {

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
        exit('No tienes autorización para administrar los enlaces de Comunicación.');
    }
}

$comunicacionEnlacesMensaje = '';
$comunicacionEnlaces = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_enlaces_comunicacion'])) {
    try {
       if (
    empty($_POST['csrf_comunicacion_enlaces']) ||
    empty($_SESSION['csrf_comunicacion_enlaces']) ||
    !hash_equals(
        $_SESSION['csrf_comunicacion_enlaces'],
        (string)$_POST['csrf_comunicacion_enlaces']
    )
) {
    throw new RuntimeException('La solicitud expiró. Recarga la página.');
}
        if (!isset($connect) || !($connect instanceof mysqli)) {
            throw new RuntimeException('No hay conexión MySQLi disponible.');
        }

        $ids = $_POST['id_enlace'] ?? [];
        $nombres = $_POST['nombre'] ?? [];
        $urls = $_POST['url'] ?? [];
        $activos = $_POST['activo'] ?? [];
        $ordenes = $_POST['orden'] ?? [];

        $stmt = $connect->prepare(
            "UPDATE comunicacion_enlaces
             SET nombre = ?, url = ?, activo = ?, orden = ?
             WHERE id_enlace = ?"
        );
        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar la actualización: ' . $connect->error);
        }

        $connect->begin_transaction();
        foreach ($ids as $i => $idRaw) {
            $id = filter_var($idRaw, FILTER_VALIDATE_INT);
            if (!$id) {
                continue;
            }

            $nombre = trim((string)($nombres[$i] ?? ''));
            $url = trim((string)($urls[$i] ?? ''));
            $activo = isset($activos[$id]) && (string)$activos[$id] === '1' ? 1 : 0;
            $orden = filter_var($ordenes[$i] ?? 0, FILTER_VALIDATE_INT);

            if ($nombre === '' || $url === '' || $orden === false || $orden < 1) {
                throw new RuntimeException('Completa nombre, URL y orden válido en todos los enlaces.');
            }

            // Se aceptan rutas del sitio y URLs http/https. Se rechazan esquemas ejecutables.
            if (
                preg_match('/^\s*(javascript|data|vbscript):/i', $url) ||
                (!str_starts_with($url, '/') &&
                 !preg_match('/^https?:\/\//i', $url) &&
                 !preg_match('/^[a-zA-Z0-9._~\/-]+(?:\?[^\s]*)?(?:#[^\s]*)?$/', $url))
            ) {
                throw new RuntimeException('La URL de "' . $nombre . '" no es válida.');
            }

            $stmt->bind_param('ssiii', $nombre, $url, $activo, $orden, $id);
            if (!$stmt->execute()) {
                throw new RuntimeException('Error al guardar "' . $nombre . '": ' . $stmt->error);
            }
        }
        $stmt->close();
        $connect->commit();

        $_SESSION['mensaje_comunicacion_enlaces'] = [
            'tipo' => 'success',
            'texto' => 'Los enlaces de Comunicación se actualizaron correctamente.'
        ];
        header('Location: secciones.php?seccion=comunicacion#comunicacionEnlaces');
        exit;
    } catch (Throwable $e) {
        if (isset($connect) && $connect instanceof mysqli) {
            try { $connect->rollback(); } catch (Throwable $ignorado) {}
        }
        $comunicacionEnlacesMensaje = $e->getMessage();
    }
}

if (isset($_SESSION['mensaje_comunicacion_enlaces'])) {
    $comunicacionEnlacesMensaje = $_SESSION['mensaje_comunicacion_enlaces'];
    unset($_SESSION['mensaje_comunicacion_enlaces']);
}

if (isset($connect) && $connect instanceof mysqli) {
    $resultadoEnlaces = $connect->query(
        "SELECT id_enlace, nombre, url, activo, orden
         FROM comunicacion_enlaces
         ORDER BY orden ASC, id_enlace ASC"
    );
    if ($resultadoEnlaces) {
        while ($filaEnlace = $resultadoEnlaces->fetch_assoc()) {
            $comunicacionEnlaces[] = $filaEnlace;
        }
    }
}
