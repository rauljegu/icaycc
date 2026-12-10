<?php
/* ==========================================
   CMS: UNIDAD DE VINCULACIÓN
   Edición exclusiva de unidades.descripcion
   ========================================== */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

if (empty($_SESSION['vinculacion_csrf'])) {
    $_SESSION['vinculacion_csrf'] = bin2hex(random_bytes(32));
}

function hVinculacion($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

/* La Unidad de Vinculación corresponde al registro id_unidades = 4. */
$sqlVinculacion = "
    SELECT
        u.id_unidades,
        u.nombre,
        u.descripcion,
        u.responsable,
        p.nombre AS responsable_nombre,
        p.grado_academico,
        p.semblanza,
        p.telefono AS telefono_personal,
        p.extension,
        p.correo AS correo_personal,
        p.foto
    FROM unidades u
    LEFT JOIN personal p
        ON p.id_personal = u.responsable
    WHERE u.id_unidades = 4
    LIMIT 1
";

$resultadoVinculacion = $connect->query($sqlVinculacion);
$datosVinculacion = $resultadoVinculacion
    ? $resultadoVinculacion->fetch_assoc()
    : null;
if(isset($datosVinculacion["grado_academico"])){
	switch($datosVinculacion["grado_academico"]){
		case 'Doctorado'; $datosVinculacion["grado_academico"] = "Dr(a)."; break;
		case 'Maestria'; $datosVinculacion["grado_academico"] = "Mtra.(o)."; break;
		case 'Licenciatura'; $datosVinculacion["grado_academico"] = "Lic."; break;
		default: $datosVinculacion["grado_academico"] = "";
	}
}
$mensajeVinculacion = $_GET['vinculacion_info'] ?? '';

$mensajesVinculacion = [
    'guardado' => ['success', 'La descripción de Vinculación se actualizó correctamente.'],
    'descripcion_vacia' => ['warning', 'La descripción no puede quedar vacía.'],
    'error_token' => ['danger', 'La sesión del formulario expiró. Recarga la página e inténtalo nuevamente.'],
    'error_unidad' => ['danger', 'No se encontró el registro de la Unidad de Vinculación (id_unidades = 4).'],
    'error_bd' => ['danger', 'No fue posible actualizar la descripción en la base de datos.'],
    'error_conexion' => ['danger', 'No está disponible la conexión con la base de datos.']
];

$fotoVinculacion = '/assets/img/avatar.png';

if (
    $datosVinculacion &&
    !empty($datosVinculacion['responsable']) &&
    !empty($datosVinculacion['foto'])
) {
    $nombreFoto = basename((string)$datosVinculacion['foto']);
    $rutaFotoFisica = ROOT_PATH . '/investigadores/img/' . $nombreFoto;

    if (is_file($rutaFotoFisica)) {
        $fotoVinculacion = '/investigadores/img/' . rawurlencode($nombreFoto);
    }
}
?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-light">
        <h2 class="h5 mb-0">Unidad de Vinculación</h2>
    </div>

    <div class="card-body">
        <?php if (!$datosVinculacion): ?>
            <div class="alert alert-danger">
                No se encontró la Unidad de Vinculación o ocurrió un error al consultar la base de datos.
            </div>
        <?php else: ?>

            <?php if (isset($mensajesVinculacion[$mensajeVinculacion])): ?>
                <?php
                [$tipoMensajeVinculacion, $textoMensajeVinculacion] =
                    $mensajesVinculacion[$mensajeVinculacion];
                ?>
                <div class="alert alert-<?= hVinculacion($tipoMensajeVinculacion) ?> alert-dismissible fade show">
                    <?= hVinculacion($textoMensajeVinculacion) ?>
                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Cerrar"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="secciones.php?seccion=vinculacion">
                <input type="hidden" name="accion_vinculacion" value="guardar_descripcion">
                <input type="hidden"
                       name="csrf_vinculacion"
                       value="<?= hVinculacion($_SESSION['vinculacion_csrf']) ?>">

                <div class="mb-4">
                    <label for="descripcionVinculacion" class="form-label fw-semibold">
                        ¿Qué hacemos? — Descripción de la Unidad
                    </label>
                    <textarea
                        class="form-control"
                        id="descripcionVinculacion"
                        name="descripcion"
                        rows="9"
                        required
                    ><?= hVinculacion($datosVinculacion['descripcion']) ?></textarea>
                    <div class="form-text">
                        Este es el único contenido editable desde este módulo.
                        Los datos de contacto y de la persona responsable se administran en Personal.
                    </div>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        Guardar descripción
                    </button>
                </div>
            </form>

            <hr class="my-4">

            <h3 class="h6 mb-3">Datos institucionales (solo consulta)</h3>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <div class="fw-semibold mb-2">Unidad</div>
                        <div><?= hVinculacion($datosVinculacion['nombre']) ?></div>
                        <div class="small text-muted mt-2">
							Información general de la Unidad de Vinculación.
						</div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="border rounded p-3 h-100">
                        <div class="fw-semibold mb-2">¿Quiénes lo hacemos?</div>
                        <div class="d-flex align-items-start gap-3">
                            <img
                                src="<?= hVinculacion($fotoVinculacion) ?>"
                                alt="Fotografía de la persona responsable"
                                class="rounded border"
                                style="width: 88px; height: 104px; object-fit: cover;"
                            >
                            <div>
                                <?php if (!empty($datosVinculacion['responsable'])): ?>
                                    <div class="fw-semibold">
                                        <?= hVinculacion(trim(
                                            ($datosVinculacion['grado_academico'] ?? '') . ' ' .
                                            ($datosVinculacion['responsable_nombre'] ?? '')
                                        )) ?>
                                    </div>
                                    <div class="small text-muted">
                                        <?= nl2br(hVinculacion($datosVinculacion['semblanza'])) ?>
                                    </div>
                                    <div class="small mt-2">
                                        Teléfono: <?= hVinculacion($datosVinculacion['telefono_personal']) ?><br>
                                        Extensión: <?= hVinculacion($datosVinculacion['extension']) ?><br>
                                        Correo: <?= hVinculacion($datosVinculacion['correo_personal']) ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-muted">
                                        No hay una persona responsable asignada en el directorio.
                                        Se conserva el avatar institucional.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="form-text mt-2">
                            Esta información y su fotografía se administran desde el directorio institucional.
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>
    </div>
</div>
