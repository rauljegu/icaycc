<?php
/*
 * CMS INVESTIGACIÓN
 * Procesa altas, ediciones y cambios de estado de:
 * departamentos, grupos, laboratorios y unidades de apoyo.
 */

// Identificar operaciones propias del módulo
$accionesInvestigacion = ['agregar', 'editar', 'estado'];

$accion = $_POST['accion_investigacion'] ?? '';

if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' ||
    !in_array($accion, $accionesInvestigacion, true)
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

// Validar permisos del área Investigación
if (!$chss->CanAccessArea('INVESTIGACION', 'puede_ver')) {
    http_response_code(403);
    exit('No tienes autorización para administrar Investigación.');
}

// Redirección con mensaje para la vista investigacion_admin.php.
$redirigirInvestigacion = function (string $mensaje, string $tipo = 'success'): void {
    $_SESSION['investigacion_mensaje'] = $mensaje;
    $_SESSION['investigacion_tipo_mensaje'] = $tipo;

    header('Location: secciones.php?seccion=investigacion', true, 303);
    exit;
};

try {
    if (!isset($connect) || !($connect instanceof mysqli)) {
        throw new RuntimeException('No está disponible la conexión MySQLi.');
    }

    // Validar token CSRF.
    if (
        empty($_POST['csrf_investigacion']) ||
        empty($_SESSION['csrf_investigacion']) ||
        !hash_equals($_SESSION['csrf_investigacion'], (string) $_POST['csrf_investigacion'])
    ) {
        $redirigirInvestigacion('La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.', 'danger');
    }

    $accion = (string) $_POST['accion_investigacion'];
    $tipo = (string) ($_POST['tipo_investigacion'] ?? '');

    $tiposPermitidos = ['departamento', 'grupo', 'laboratorio', 'unidad'];
    if (!in_array($tipo, $tiposPermitidos, true)) {
        $redirigirInvestigacion('El apartado seleccionado no es válido.', 'danger');
    }

    // Alta.
    if ($accion === 'agregar') {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));

        if ($nombre === '') {
            $redirigirInvestigacion('El nombre es obligatorio.', 'danger');
        }

        if ($tipo === 'departamento') {
            $stmt = $connect->prepare("
                INSERT INTO departamentos
                    (id_organigrama, nombre, descripcion, tipo, activo)
                VALUES (3, ?, ?, 'investigacion', 1)
            ");
            $stmt->bind_param('ss', $nombre, $descripcion);

        } elseif ($tipo === 'grupo') {
            $sitio = trim((string) ($_POST['sitio'] ?? ''));

            $stmt = $connect->prepare("
                INSERT INTO grupos
                    (id_organigrama, nombre, descripcion, sitio, activo)
                VALUES (4, ?, ?, ?, 1)
            ");
            $stmt->bind_param('sss', $nombre, $descripcion, $sitio);

        } elseif ($tipo === 'laboratorio') {
            $stmt = $connect->prepare("
                INSERT INTO laboratorios
                    (nombre, descripcion, activo)
                VALUES (?, ?, 1)
            ");
            $stmt->bind_param('ss', $nombre, $descripcion);

        } else { // unidad de apoyo
            $stmt = $connect->prepare("
                INSERT INTO unidades
                    (id_organigrama, nombre, descripcion, tipo, activo)
                VALUES (5, ?, ?, 'apoyo', 1)
            ");
            $stmt->bind_param('ss', $nombre, $descripcion);
        }

        $stmt->execute();
        $stmt->close();

        $redirigirInvestigacion('El registro se agregó correctamente.');
    }

    // Para editar y cambiar estado se requiere un ID válido.
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
    if ($id === false || $id === null || $id < 1) {
        $redirigirInvestigacion('El identificador del registro no es válido.', 'danger');
    }

    // Edición de nombre y descripción; en grupos también del sitio web.
    if ($accion === 'editar') {
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));

        if ($nombre === '') {
            $redirigirInvestigacion('El nombre es obligatorio.', 'danger');
        }

        if ($tipo === 'departamento') {
            $stmt = $connect->prepare("
                UPDATE departamentos
                SET nombre = ?, descripcion = ?
                WHERE id_departamento = ? AND tipo = 'investigacion'
            ");
            $stmt->bind_param('ssi', $nombre, $descripcion, $id);

        } elseif ($tipo === 'grupo') {
            $sitio = trim((string) ($_POST['sitio'] ?? ''));

            $stmt = $connect->prepare("
                UPDATE grupos
                SET nombre = ?, descripcion = ?, sitio = ?
                WHERE id_grupo = ?
            ");
            $stmt->bind_param('sssi', $nombre, $descripcion, $sitio, $id);

        } elseif ($tipo === 'laboratorio') {
            $stmt = $connect->prepare("
                UPDATE laboratorios
                SET nombre = ?, descripcion = ?
                WHERE id_laboratorio = ?
            ");
            $stmt->bind_param('ssi', $nombre, $descripcion, $id);

        } else { // unidad de apoyo
            $stmt = $connect->prepare("
                UPDATE unidades
                SET nombre = ?, descripcion = ?
                WHERE id_unidades = ? AND tipo = 'apoyo'
            ");
            $stmt->bind_param('ssi', $nombre, $descripcion, $id);
        }

        $stmt->execute();
        $stmt->close();

        $redirigirInvestigacion('Los datos se actualizaron correctamente.');
    }

    // Activar o desactivar.
    if ($accion === 'estado') {
        $activo = filter_var($_POST['activo'] ?? null, FILTER_VALIDATE_INT);

        if (!in_array($activo, [0, 1], true)) {
            $redirigirInvestigacion('El estado indicado no es válido.', 'danger');
        }

        if ($tipo === 'departamento') {
            $stmt = $connect->prepare("
                UPDATE departamentos
                SET activo = ?
                WHERE id_departamento = ? AND tipo = 'investigacion'
            ");

        } elseif ($tipo === 'grupo') {
            $stmt = $connect->prepare("
                UPDATE grupos
                SET activo = ?
                WHERE id_grupo = ?
            ");

        } elseif ($tipo === 'laboratorio') {
            $stmt = $connect->prepare("
                UPDATE laboratorios
                SET activo = ?
                WHERE id_laboratorio = ?
            ");

        } else { // unidad de apoyo
            $stmt = $connect->prepare("
                UPDATE unidades
                SET activo = ?
                WHERE id_unidades = ? AND tipo = 'apoyo'
            ");
        }

        $stmt->bind_param('ii', $activo, $id);
        $stmt->execute();
        $stmt->close();

        $redirigirInvestigacion('Se actualizó el estado del registro.');
    }

} catch (Throwable $e) {
    error_log('[CMS Investigación] ' . $e->getMessage());
    $redirigirInvestigacion('No fue posible completar la operación. Revisa el registro de errores.', 'danger');
}
