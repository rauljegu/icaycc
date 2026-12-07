<?php
/*
 * EDUCACIÓN CONTINUA - VISTA CMS
 * Requiere $connect (MySQLi).
 */

if (!isset($connect) || !($connect instanceof mysqli)) {
    echo '<div class="alert alert-danger">No hay conexión disponible.</div>';
    return;
}

function educacionH($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

$educacionMensaje = $_SESSION['educacion_mensaje'] ?? null;
unset($_SESSION['educacion_mensaje']);

$educacionInfo = null;
$resultado = $connect->query("
    SELECT *
    FROM educacion_informacion
    ORDER BY id ASC
    LIMIT 1
");
if ($resultado) {
    $educacionInfo = $resultado->fetch_assoc();
}

$educacionServicios = [];
$resultado = $connect->query("
    SELECT *
    FROM educacion_servicios
    ORDER BY orden ASC, id ASC
");
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $educacionServicios[] = $fila;
    }
}

// Si se solicitó editar un servicio, recuperar sus datos para precargar el formulario.
$educacionServicioEditar = null;
$idServicioEditar = filter_input(INPUT_GET, 'editar_servicio', FILTER_VALIDATE_INT);

if ($idServicioEditar && $idServicioEditar > 0) {
    foreach ($educacionServicios as $servicio) {
        if ((int)$servicio['id'] === $idServicioEditar) {
            $educacionServicioEditar = $servicio;
            break;
        }
    }
}

$educacionAnios = [];
$resultado = $connect->query("
    SELECT *
    FROM educacion_actas_anios
    ORDER BY orden ASC, anio DESC
");
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $educacionAnios[] = $fila;
    }
}

$educacionActas = [];
$resultado = $connect->query("
    SELECT d.*, a.anio
    FROM educacion_actas_documentos d
    INNER JOIN educacion_actas_anios a ON a.id = d.id_anio
    ORDER BY a.orden ASC, a.anio DESC, d.orden ASC, d.id ASC
");
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $educacionActas[] = $fila;
    }
}

// Registros seleccionados para edición en la pestaña Actas.
$educacionAnioEditar = null;
$idAnioEditar = filter_input(INPUT_GET, 'editar_anio', FILTER_VALIDATE_INT);
if ($idAnioEditar && $idAnioEditar > 0) {
    foreach ($educacionAnios as $anio) {
        if ((int)$anio['id'] === $idAnioEditar) {
            $educacionAnioEditar = $anio;
            break;
        }
    }
}

$educacionActaEditar = null;
$idActaEditar = filter_input(INPUT_GET, 'editar_acta', FILTER_VALIDATE_INT);
if ($idActaEditar && $idActaEditar > 0) {
    foreach ($educacionActas as $acta) {
        if ((int)$acta['id'] === $idActaEditar) {
            $educacionActaEditar = $acta;
            break;
        }
    }
}

$educacionRecursos = [];
$resultado = $connect->query("
    SELECT *
    FROM educacion_recursos
    ORDER BY orden ASC, id ASC
");
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $educacionRecursos[] = $fila;
    }
}

// Recurso seleccionado para edición.
$educacionRecursoEditar = null;
$idRecursoEditar = filter_input(INPUT_GET, 'editar_recurso', FILTER_VALIDATE_INT);
if ($idRecursoEditar && $idRecursoEditar > 0) {
    foreach ($educacionRecursos as $recurso) {
        if ((int)$recurso['id'] === $idRecursoEditar) {
            $educacionRecursoEditar = $recurso;
            break;
        }
    }
}

$educacionActividades = [];
$resultado = $connect->query("SELECT * FROM actividades_academicas ORDER BY fecha_creacion DESC, id DESC");
if ($resultado) {
    while ($fila = $resultado->fetch_assoc()) {
        $educacionActividades[] = $fila;
    }
}

$educacionActividadEditar = null;
$educacionDiplomadoEditar = null;
$educacionFechasEditar = [];
$educacionProfesoresEditar = [];
$idActividadEditar = filter_input(INPUT_GET, 'editar_actividad', FILTER_VALIDATE_INT);
if ($idActividadEditar && $idActividadEditar > 0) {
    $stmtActividad = $connect->prepare("SELECT * FROM actividades_academicas WHERE id = ? LIMIT 1");
    if ($stmtActividad) {
        $stmtActividad->bind_param('i', $idActividadEditar);
        $stmtActividad->execute();
        $educacionActividadEditar = $stmtActividad->get_result()->fetch_assoc();
        $stmtActividad->close();
    }
    if ($educacionActividadEditar) {
        $educacionDiplomadoEditar = null;
        $stmtDiplomado = $connect->prepare("SELECT * FROM actividad_diplomado_detalles WHERE id_actividad = ? LIMIT 1");
        if ($stmtDiplomado) {
            $stmtDiplomado->bind_param('i', $idActividadEditar);
            $stmtDiplomado->execute();
            $educacionDiplomadoEditar = $stmtDiplomado->get_result()->fetch_assoc();
            $stmtDiplomado->close();
        }
        $stmtFechas = $connect->prepare("SELECT * FROM actividad_fechas WHERE id_actividad = ? ORDER BY orden ASC, id ASC");
        $stmtFechas->bind_param('i', $idActividadEditar);
        $stmtFechas->execute();
        $resFechas = $stmtFechas->get_result();
        while ($fila = $resFechas->fetch_assoc()) $educacionFechasEditar[] = $fila;
        $stmtFechas->close();

        $stmtProfesores = $connect->prepare("SELECT * FROM actividad_profesores WHERE id_actividad = ? ORDER BY orden ASC, id ASC");
        $stmtProfesores->bind_param('i', $idActividadEditar);
        $stmtProfesores->execute();
        $resProfesores = $stmtProfesores->get_result();
        while ($fila = $resProfesores->fetch_assoc()) $educacionProfesoresEditar[] = $fila;
        $stmtProfesores->close();
    }
}

$educacionCsrf = $_SESSION['educacion_csrf'] ?? '';
?>

<?php if ($educacionMensaje): ?>
    <div class="alert alert-<?= educacionH($educacionMensaje['tipo'] ?? 'success'); ?> alert-dismissible fade show" role="alert">
        <?= educacionH($educacionMensaje['texto'] ?? ''); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>

<ul class="nav nav-tabs mb-4" id="educacionTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#educacion-info" type="button" role="tab">Información general</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#educacion-servicios" type="button" role="tab">Servicios</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#educacion-actas" type="button" role="tab">Actas</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#educacion-recursos" type="button" role="tab">Recursos docentes</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#educacion-oferta" type="button" role="tab">Oferta educativa</button>
    </li>
</ul>

<div class="tab-content">

    <!-- INFORMACIÓN GENERAL -->
    <div class="tab-pane fade show active" id="educacion-info" role="tabpanel">
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <strong>Información institucional</strong>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                    <input type="hidden" name="educacion_accion" value="guardar_informacion">
                    <input type="hidden" name="id" value="<?= (int)($educacionInfo['id'] ?? 0); ?>">
                    <input type="hidden" name="archivo_calendario_actual" value="<?= educacionH($educacionInfo['archivo_calendario'] ?? ''); ?>">

                    <div class="mb-3">
                        <label class="form-label">Descripción institucional</label>
                        <textarea name="descripcion_institucional" class="form-control" rows="4"><?= educacionH($educacionInfo['descripcion_institucional'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Descripción de Educación Continua</label>
                        <textarea name="descripcion_educacion" class="form-control" rows="6"><?= educacionH($educacionInfo['descripcion_educacion'] ?? ''); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Texto del botón</label>
                            <input type="text" name="texto_boton" class="form-control" maxlength="100" required value="<?= educacionH($educacionInfo['texto_boton'] ?? 'VER CALENDARIO'); ?>">
                        </div>
                        <div class="col-md-8 mb-3">
                            <label class="form-label">Sustituir calendario (PDF, máximo 20 MB)</label>
                            <input type="file" name="archivo_calendario" class="form-control" accept="application/pdf,.pdf">
                            <?php if (!empty($educacionInfo['archivo_calendario'])): ?>
                                <small class="text-muted">Archivo actual: <?= educacionH($educacionInfo['archivo_calendario']); ?></small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Guardar información</button>
                </form>
            </div>
        </div>
    </div>

    <!-- SERVICIOS -->
    <div class="tab-pane fade" id="educacion-servicios" role="tabpanel">
        <div class="card shadow-sm mb-4">
            <div class="card-header">
                <strong><?= $educacionServicioEditar ? 'Editar servicio del carrusel' : 'Registrar servicio del carrusel'; ?></strong>
            </div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                    <input type="hidden" name="educacion_accion" value="guardar_servicio">
                    <input type="hidden" name="id" value="<?= (int)($educacionServicioEditar['id'] ?? 0); ?>">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Título de referencia</label>
                            <input type="text" name="titulo" class="form-control" maxlength="200"
                                   value="<?= educacionH($educacionServicioEditar['titulo'] ?? ''); ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">Imagen (exactamente 1240 × 460 px, JPG/PNG/WEBP, máximo 5 MB)</label>
                            <?php if ($educacionServicioEditar && !empty($educacionServicioEditar['imagen'])): ?>
                                <div class="mb-2">
                                    <img
                                        src="/<?= educacionH(ltrim($educacionServicioEditar['imagen'], '/')); ?>"
                                        alt="Imagen actual del servicio"
                                        class="img-fluid rounded border"
                                        style="max-width: 420px;"
                                    >
                                    <div class="form-text">Imagen actual. Selecciona otra únicamente si deseas reemplazarla.</div>
                                </div>
                            <?php endif; ?>
                            <input type="file" name="imagen" class="form-control"
                                   accept="image/jpeg,image/png,image/webp"
                                   <?= $educacionServicioEditar ? '' : 'required'; ?>>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Texto del botón</label>
                            <input type="text" name="texto_boton" class="form-control" maxlength="100" required
                                   value="<?= educacionH($educacionServicioEditar['texto_boton'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Enlace</label>
                            <input type="text" name="enlace" class="form-control" maxlength="500" required
                                   value="<?= educacionH($educacionServicioEditar['enlace'] ?? ''); ?>">
                        </div>
                        <div class="col-md-2 mb-3">
                            <label class="form-label">Orden</label>
                            <input type="number" name="orden" class="form-control" min="0" required
                                   value="<?= (int)($educacionServicioEditar['orden'] ?? 1); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <?= $educacionServicioEditar ? 'Guardar cambios' : 'Registrar servicio'; ?>
                    </button>

                    <?php if ($educacionServicioEditar): ?>
                        <a href="secciones.php?seccion=educacion#educacion-servicios" class="btn btn-outline-secondary">
                            Cancelar edición
                        </a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><strong>Servicios registrados</strong></div>
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Imagen / título</th>
                            <th>Botón</th>
                            <th>Orden</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$educacionServicios): ?>
                        <tr><td colspan="5" class="text-center text-muted">No hay servicios registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($educacionServicios as $servicio): ?>
                            <tr>
                                <td>
                                    <strong><?= educacionH($servicio['titulo'] ?: 'Sin título'); ?></strong><br>
                                    <small class="text-muted"><?= educacionH($servicio['imagen']); ?></small>
                                </td>
                                <td><?= educacionH($servicio['texto_boton']); ?></td>
                                <td><?= (int)$servicio['orden']; ?></td>
                                <td>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                                        <input type="hidden" name="educacion_accion" value="estado_servicio">
                                        <input type="hidden" name="id" value="<?= (int)$servicio['id']; ?>">
                                        <input type="hidden" name="activo" value="<?= $servicio['activo'] ? 0 : 1; ?>">
                                        <button class="btn btn-sm <?= $servicio['activo'] ? 'btn-success' : 'btn-outline-secondary'; ?>" type="submit">
                                            <?= $servicio['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </button>
                                    </form>
                                </td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="secciones.php?seccion=educacion&editar_servicio=<?= (int)$servicio['id']; ?>#educacion-servicios">
                                        Editar
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

        <!-- ACTAS -->
    <div class="tab-pane fade" id="educacion-actas" role="tabpanel">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong><?= $educacionAnioEditar ? 'Editar año' : 'Registrar año'; ?></strong>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                            <input type="hidden" name="educacion_accion" value="guardar_anio">
                            <input type="hidden" name="id" value="<?= (int)($educacionAnioEditar['id'] ?? 0); ?>">
                            <div class="mb-3">
                                <label class="form-label">Año</label>
                                <input type="number" name="anio" class="form-control" min="1900" max="2200"
                                       value="<?= (int)($educacionAnioEditar['anio'] ?? ''); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Orden</label>
                                <input type="number" name="orden" class="form-control"
                                       value="<?= (int)($educacionAnioEditar['orden'] ?? 1); ?>" required>
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <?= $educacionAnioEditar ? 'Guardar cambios' : 'Registrar año'; ?>
                            </button>
                            <?php if ($educacionAnioEditar): ?>
                                <a href="secciones.php?seccion=educacion#educacion-actas" class="btn btn-outline-secondary">Cancelar</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-header"><strong>Años registrados</strong></div>
                    <ul class="list-group list-group-flush">
                        <?php if (!$educacionAnios): ?>
                            <li class="list-group-item text-muted">No hay años registrados.</li>
                        <?php else: ?>
                            <?php foreach ($educacionAnios as $anio): ?>
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span>
                                            <strong><?= (int)$anio['anio']; ?></strong>
                                            <small class="text-muted">(orden <?= (int)$anio['orden']; ?>)</small>
                                        </span>
                                        <div class="d-flex gap-1">
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="secciones.php?seccion=educacion&editar_anio=<?= (int)$anio['id']; ?>#educacion-actas">Editar</a>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                                                <input type="hidden" name="educacion_accion" value="estado_anio">
                                                <input type="hidden" name="id" value="<?= (int)$anio['id']; ?>">
                                                <input type="hidden" name="activo" value="<?= $anio['activo'] ? 0 : 1; ?>">
                                                <button class="btn btn-sm <?= $anio['activo'] ? 'btn-success' : 'btn-outline-secondary'; ?>" type="submit">
                                                    <?= $anio['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong><?= $educacionActaEditar ? 'Editar documento de actas' : 'Registrar documento de actas'; ?></strong>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                            <input type="hidden" name="educacion_accion" value="guardar_acta">
                            <input type="hidden" name="id" value="<?= (int)($educacionActaEditar['id'] ?? 0); ?>">
                            <input type="hidden" name="archivo_actual" value="<?= educacionH($educacionActaEditar['archivo'] ?? ''); ?>">
                            <div class="mb-3">
                                <label class="form-label">Año</label>
                                <select name="id_anio" class="form-select" required>
                                    <option value="">Selecciona un año</option>
                                    <?php foreach ($educacionAnios as $anio): ?>
                                        <?php
                                            $anioDisponible = (int)$anio['activo'] === 1
                                                || (int)$anio['id'] === (int)($educacionActaEditar['id_anio'] ?? 0);
                                        ?>
                                        <?php if ($anioDisponible): ?>
                                            <option value="<?= (int)$anio['id']; ?>"
                                                <?= (int)$anio['id'] === (int)($educacionActaEditar['id_anio'] ?? 0) ? 'selected' : ''; ?>>
                                                <?= (int)$anio['anio']; ?>
                                            </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Título del documento</label>
                                <input type="text" name="titulo" class="form-control" maxlength="200"
                                       value="<?= educacionH($educacionActaEditar['titulo'] ?? ''); ?>" required>
                            </div>
                            <?php if ($educacionActaEditar): ?>
                                <div class="alert alert-light border py-2">
                                    <small class="text-muted">Archivo actual:</small><br>
                                    <strong><?= educacionH($educacionActaEditar['archivo']); ?></strong>
                                </div>
                            <?php else: ?>
                                <div class="mb-3">
                                    <label class="form-label">Ruta de un PDF existente (para documentos históricos)</label>
                                    <input type="text" name="archivo_manual" class="form-control" placeholder="wp-content/uploads/2024/06/acta.pdf">
                                </div>
                            <?php endif; ?>
                            <div class="mb-3">
                                <label class="form-label"><?= $educacionActaEditar ? 'Sustituir PDF (opcional)' : 'O cargar un PDF nuevo (se guardará en ensenanza/docs)'; ?></label>
                                <input type="file" name="archivo_pdf" class="form-control" accept="application/pdf,.pdf">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Orden</label>
                                <input type="number" name="orden" class="form-control"
                                       value="<?= (int)($educacionActaEditar['orden'] ?? 1); ?>" required>
                            </div>
                            <button class="btn btn-primary" type="submit">
                                <?= $educacionActaEditar ? 'Guardar cambios' : 'Registrar documento'; ?>
                            </button>
                            <?php if ($educacionActaEditar): ?>
                                <a href="secciones.php?seccion=educacion#educacion-actas" class="btn btn-outline-secondary">Cancelar</a>
                            <?php endif; ?>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-header"><strong>Documentos registrados</strong></div>
                    <div class="table-responsive">
                        <table class="table table-striped align-middle mb-0">
                            <thead><tr><th>Año</th><th>Documento</th><th>Orden</th><th>Estado</th><th>Acciones</th></tr></thead>
                            <tbody>
                            <?php if (!$educacionActas): ?>
                                <tr><td colspan="5" class="text-center text-muted">No hay documentos registrados.</td></tr>
                            <?php else: ?>
                                <?php foreach ($educacionActas as $acta): ?>
                                    <tr>
                                        <td><?= (int)$acta['anio']; ?></td>
                                        <td>
                                            <?= educacionH($acta['titulo']); ?><br>
                                            <small class="text-muted"><?= educacionH($acta['archivo']); ?></small>
                                        </td>
                                        <td><?= (int)$acta['orden']; ?></td>
                                        <td>
                                            <form method="POST">
                                                <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                                                <input type="hidden" name="educacion_accion" value="estado_acta">
                                                <input type="hidden" name="id" value="<?= (int)$acta['id']; ?>">
                                                <input type="hidden" name="activo" value="<?= $acta['activo'] ? 0 : 1; ?>">
                                                <button class="btn btn-sm <?= $acta['activo'] ? 'btn-success' : 'btn-outline-secondary'; ?>" type="submit">
                                                    <?= $acta['activo'] ? 'Activo' : 'Inactivo'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <a class="btn btn-sm btn-outline-primary"
                                               href="secciones.php?seccion=educacion&editar_acta=<?= (int)$acta['id']; ?>#educacion-actas">Editar</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- RECURSOS DOCENTES -->
    <div class="tab-pane fade" id="educacion-recursos" role="tabpanel">
        <?php if ($educacionRecursoEditar): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header"><strong>Editar recurso docente</strong></div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                        <input type="hidden" name="educacion_accion" value="guardar_recurso">
                        <input type="hidden" name="id" value="<?= (int)$educacionRecursoEditar['id']; ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Título</label>
                                <input type="text" name="titulo" class="form-control" maxlength="300"
                                       value="<?= educacionH($educacionRecursoEditar['titulo']); ?>" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Orden</label>
                                <input type="number" name="orden" class="form-control"
                                       value="<?= (int)$educacionRecursoEditar['orden']; ?>" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">PDF actual</label><br>
                                <span class="text-muted"><?= educacionH($educacionRecursoEditar['archivo']); ?></span>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Sustituir PDF (opcional, máximo 20 MB)</label>
                                <input type="file" name="archivo_pdf" class="form-control" accept="application/pdf,.pdf">
                                <div class="form-text">Si no seleccionas otro archivo, se conservará el PDF actual.</div>
                            </div>
                        </div>
                        <button class="btn btn-primary" type="submit">Guardar cambios</button>
                        <a href="secciones.php?seccion=educacion#educacion-recursos" class="btn btn-outline-secondary">Cancelar</a>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info">
                Los cuatro recursos existentes se pueden editar. No es posible agregar ni eliminar recursos desde este apartado.
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header"><strong>Recursos docentes registrados</strong></div>
            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead><tr><th>Título</th><th>Archivo PDF</th><th>Orden</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php if (!$educacionRecursos): ?>
                        <tr><td colspan="4" class="text-center text-muted">No hay recursos registrados.</td></tr>
                    <?php else: ?>
                        <?php foreach ($educacionRecursos as $recurso): ?>
                            <tr>
                                <td><?= educacionH($recurso['titulo']); ?></td>
                                <td><small><?= educacionH($recurso['archivo']); ?></small></td>
                                <td><?= (int)$recurso['orden']; ?></td>
                                <td>
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="secciones.php?seccion=educacion&editar_recurso=<?= (int)$recurso['id']; ?>#educacion-recursos">Editar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- OFERTA EDUCATIVA -->
    <div class="tab-pane fade" id="educacion-oferta" role="tabpanel">
        <div class="card shadow-sm mb-4">
            <div class="card-header"><strong><?= $educacionActividadEditar ? 'Editar actividad académica' : 'Registrar actividad académica'; ?></strong></div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= educacionH($educacionCsrf); ?>">
                    <input type="hidden" name="educacion_accion" value="guardar_actividad">
                    <input type="hidden" name="id" value="<?= (int)($educacionActividadEditar['id'] ?? 0); ?>">
                    <?php $act = $educacionActividadEditar ?? []; ?>
                    <h6 class="text-primary mb-3">Datos generales</h6>
                    <div class="row">
                        <div class="col-md-3 mb-3"><label class="form-label">Tipo</label><select name="tipo" class="form-select" required>
                            <?php foreach (['curso'=>'Curso','taller'=>'Taller','diplomado'=>'Diplomado'] as $v=>$t): ?><option value="<?= $v ?>" <?= (($act['tipo'] ?? 'curso')===$v)?'selected':'' ?>><?= $t ?></option><?php endforeach; ?>
                        </select></div>
                        <div class="col-md-9 mb-3"><label class="form-label">Título</label><input name="titulo" class="form-control" maxlength="250" required value="<?= educacionH($act['titulo'] ?? '') ?>"></div>
                        <div class="col-md-3 mb-3"><label class="form-label">Inicio de registro</label><input type="date" name="fecha_limite_inicio" class="form-control" value="<?= educacionH($act['fecha_limite_inicio'] ?? '') ?>"></div>
                        <div class="col-md-3 mb-3"><label class="form-label">Cierre de registro</label><input type="date" name="fecha_limite_fin" class="form-control" value="<?= educacionH($act['fecha_limite_fin'] ?? '') ?>"></div>
                        <div class="col-md-6 mb-3"><label class="form-label">Enlace de registro</label><input type="url" name="enlace_registro" class="form-control" maxlength="500" value="<?= educacionH($act['enlace_registro'] ?? '') ?>"></div>
                        <div class="col-md-3 mb-3"><label class="form-label">Duración (horas)</label><input type="number" step="0.01" min="0" name="duracion_horas" class="form-control" value="<?= educacionH($act['duracion_horas'] ?? '') ?>"></div>
                        <div class="col-md-5 mb-3"><label class="form-label">Responsable</label><input name="responsable_nombre" class="form-control" maxlength="200" value="<?= educacionH($act['responsable_nombre'] ?? '') ?>"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Modalidad</label><select name="modalidad" class="form-select" id="actividadModalidad">
                            <?php foreach (['presencial'=>'Presencial','en_linea'=>'En línea','mixta'=>'Mixta'] as $v=>$t): ?><option value="<?= $v ?>" <?= (($act['modalidad'] ?? 'presencial')===$v)?'selected':'' ?>><?= $t ?></option><?php endforeach; ?>
                        </select></div>
                        <div class="col-12 mb-3"><label class="form-label">Semblanza del responsable</label><textarea name="responsable_semblanza" class="form-control" rows="3"><?= educacionH($act['responsable_semblanza'] ?? '') ?></textarea></div>
                        <div class="col-12 mb-3"><label class="form-label">Objetivos (máximo 100 palabras)</label><textarea name="objetivos" id="actividadObjetivos" class="form-control" rows="3" maxlength="700"><?= educacionH($act['objetivos'] ?? '') ?></textarea><div class="form-text"><span id="objetivosConteo">0</span>/100 palabras</div></div>
                    </div>

                    <h6 class="text-primary mt-3 mb-3">Fechas y horarios</h6>
                    <div id="actividadFechas">
                        <?php $filasFechas = $educacionFechasEditar ?: [['fecha_inicio'=>'','fecha_fin'=>'','horario'=>'']]; foreach ($filasFechas as $f): ?>
                        <div class="row g-2 align-items-end mb-2 actividad-fecha">
                            <div class="col-md-3"><label class="form-label">Fecha de inicio</label><input type="date" name="fecha_inicio[]" class="form-control" value="<?= educacionH($f['fecha_inicio'] ?? '') ?>" required></div>
                            <div class="col-md-3"><label class="form-label">Fecha de término</label><input type="date" name="fecha_fin[]" class="form-control" value="<?= educacionH($f['fecha_fin'] ?? '') ?>"></div>
                            <div class="col-md-4"><label class="form-label">Horario</label><input name="horario[]" class="form-control" maxlength="255" value="<?= educacionH($f['horario'] ?? '') ?>" placeholder="Ej. Lunes y miércoles, 16:00 a 18:00 h"></div>
                            <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 quitar-fila">Quitar</button></div>
                        </div><?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" id="agregarFecha">+ Agregar fecha</button>

                    <h6 class="text-primary mb-3">Profesores</h6>
                    <div id="actividadProfesores">
                        <?php $filasProfesores = $educacionProfesoresEditar ?: [['nombre'=>'','semblanza'=>'']]; foreach ($filasProfesores as $pr): ?>
                        <div class="row g-2 align-items-end mb-2 actividad-profesor">
                            <div class="col-md-4"><label class="form-label">Nombre</label><input name="profesor_nombre[]" class="form-control" maxlength="200" value="<?= educacionH($pr['nombre'] ?? '') ?>"></div>
                            <div class="col-md-6"><label class="form-label">Semblanza</label><textarea name="profesor_semblanza[]" class="form-control" rows="2"><?= educacionH($pr['semblanza'] ?? '') ?></textarea></div>
                            <div class="col-md-2"><button type="button" class="btn btn-outline-danger w-100 quitar-fila">Quitar</button></div>
                        </div><?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary mb-4" id="agregarProfesor">+ Agregar profesor</button>

                    <h6 class="text-primary mb-3">Información académica y administrativa</h6>
                    <div class="row">
                        <div class="col-md-4 mb-3"><label class="form-label">Cupo máximo</label><input type="number" min="0" name="cupo_maximo" class="form-control" value="<?= educacionH($act['cupo_maximo'] ?? '') ?>"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Costo</label><input name="costo" class="form-control" maxlength="150" value="<?= educacionH($act['costo'] ?? '') ?>"></div>
                        <div class="col-md-4 mb-3"><label class="form-label">URL del micrositio</label><input type="url" name="micrositio_url" class="form-control" maxlength="500" value="<?= educacionH($act['micrositio_url'] ?? '') ?>"></div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Imagen para el carrusel (JPG, PNG o WEBP; máximo 50 MB)</label>
                            <?php if (!empty($act['imagen'])): ?>
                                <div class="mb-2">
                                    <img src="/<?= educacionH(ltrim($act['imagen'], '/')); ?>" alt="Imagen actual de la actividad" class="img-fluid rounded border" style="max-width: 420px; max-height: 220px; object-fit: contain;">
                                    <div class="form-text">Imagen actual. Si no seleccionas otra, se conservará.</div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info py-2 mb-2">
                                    Puedes guardar la actividad sin imagen. Cuando el diseñador entregue el archivo,
                                    vuelve a editarla y súbelo aquí.
                                </div>
                            <?php endif; ?>
                            <input
                                type="file"
                                name="imagen_actividad"
                                class="form-control"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            >
                            <div class="form-text">Opcional al registrar. Puedes agregarla o reemplazarla después. JPG, PNG o WEBP; máximo 50 MB. Se almacenará en ensenanza/img/actividades/.</div>
                        </div>
                        <div class="col-12 mb-3" id="requerimientosTecnicos"><label class="form-label">Requerimientos técnicos (para modalidad en línea o mixta)</label><textarea name="requerimientos_tecnicos" class="form-control" rows="2"><?= educacionH($act['requerimientos_tecnicos'] ?? '') ?></textarea></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Requisitos de ingreso</label><textarea name="requisitos_ingreso" class="form-control" rows="3"><?= educacionH($act['requisitos_ingreso'] ?? '') ?></textarea></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Requisitos de permanencia</label><textarea name="requisitos_permanencia" class="form-control" rows="3"><?= educacionH($act['requisitos_permanencia'] ?? '') ?></textarea></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Requisitos de egreso</label><textarea name="requisitos_egreso" class="form-control" rows="3"><?= educacionH($act['requisitos_egreso'] ?? '') ?></textarea></div>
                        <div class="col-12 mb-3"><label class="form-label">Criterios de evaluación</label><textarea name="criterios_evaluacion" class="form-control" rows="3"><?= educacionH($act['criterios_evaluacion'] ?? '') ?></textarea></div>
                        <div class="col-md-4 mb-3"><label class="form-label">Tipo de temario</label><select name="temario_tipo" id="temarioTipo" class="form-select">
                            <?php foreach (['texto'=>'Texto','pdf'=>'PDF (se habilitará en la siguiente etapa)','imagen'=>'Imagen (se habilitará en la siguiente etapa)'] as $v=>$t): ?><option value="<?= $v ?>" <?= (($act['temario_tipo'] ?? 'texto')===$v)?'selected':'' ?>><?= $t ?></option><?php endforeach; ?>
                        </select></div>
                        <div class="col-12 mb-3"><label class="form-label">Temario (texto)</label><textarea name="temario_texto" class="form-control" rows="5"><?= educacionH($act['temario_texto'] ?? '') ?></textarea></div>
                    </div>
                    <!-- CAMPOS EXCLUSIVOS PARA DIPLOMADOS -->
                    <?php $dip = $educacionDiplomadoEditar ?? []; ?>
                    <div class="card border-primary mb-4" id="camposDiplomado" style="display:none;">
                        <div class="card-header bg-light"><strong class="text-primary">Información ampliada del diplomado</strong><div class="small text-muted">Estos campos solo se muestran cuando el tipo de actividad es Diplomado.</div></div>
                        <div class="card-body">
                            <h6 class="text-primary">Identificación y estructura académica</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3"><label class="form-label">Edición</label><input name="diplomado_edicion" class="form-control" maxlength="100" value="<?= educacionH($dip['edicion'] ?? '') ?>" placeholder="Ej. Quinta Edición"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Horas tiempo completo</label><input type="number" min="0" step="0.5" name="horas_tiempo_completo" class="form-control" value="<?= educacionH($dip['horas_tiempo_completo'] ?? '') ?>"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Horas medio tiempo</label><input type="number" min="0" step="0.5" name="horas_medio_tiempo" class="form-control" value="<?= educacionH($dip['horas_medio_tiempo'] ?? '') ?>"></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Modalidades de participación</label><textarea name="modalidades_participacion" class="form-control" rows="3" placeholder="Ej. Tiempo completo: cursar todos los módulos. Medio tiempo: módulos núcleo y especializados a elección."><?= educacionH($dip['modalidades_participacion'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Modalidad de asistencia / plataforma</label><textarea name="modalidad_asistencia" class="form-control" rows="3" placeholder="Ej. Sesiones virtuales en tiempo real por Zoom; asincrónico bajo justificación."><?= educacionH($dip['modalidad_asistencia'] ?? '') ?></textarea></div>
                                <div class="col-12 mb-3"><label class="form-label">Público objetivo</label><textarea name="publico_objetivo" class="form-control" rows="3"><?= educacionH($dip['publico_objetivo'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Perfil de ingreso</label><textarea name="perfil_ingreso" class="form-control" rows="3"><?= educacionH($dip['perfil_ingreso'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Opción de titulación</label><textarea name="opcion_titulacion" class="form-control" rows="3"><?= educacionH($dip['opcion_titulacion'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Apertura / grupo mínimo</label><input type="number" min="0" name="grupo_minimo" class="form-control" value="<?= educacionH($dip['grupo_minimo'] ?? '') ?>" placeholder="Número mínimo de participantes"></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Acreditación</label><textarea name="acreditacion" class="form-control" rows="3" placeholder="Asistencia mínima, evaluaciones y documentos probatorios."><?= educacionH($dip['acreditacion'] ?? '') ?></textarea></div>
                            </div>
                            <hr><h6 class="text-primary">Fechas importantes</h6>
                            <div class="row">
                                <div class="col-md-4 mb-3"><label class="form-label">Resultados / aceptación</label><input type="date" name="fecha_resultados" class="form-control" value="<?= educacionH($dip['fecha_resultados'] ?? '') ?>"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Inicio de clases</label><input type="date" name="fecha_inicio_clases" class="form-control" value="<?= educacionH($dip['fecha_inicio_clases'] ?? '') ?>"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Fin de clases</label><input type="date" name="fecha_fin_clases" class="form-control" value="<?= educacionH($dip['fecha_fin_clases'] ?? '') ?>"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Inicio de pagos</label><input type="date" name="fecha_inicio_pagos" class="form-control" value="<?= educacionH($dip['fecha_inicio_pagos'] ?? '') ?>"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Fin de pagos</label><input type="date" name="fecha_fin_pagos" class="form-control" value="<?= educacionH($dip['fecha_fin_pagos'] ?? '') ?>"></div>
                                <div class="col-md-4 mb-3"><label class="form-label">Clausura (fecha)</label><input type="date" name="fecha_clausura" class="form-control" value="<?= educacionH($dip['fecha_clausura'] ?? '') ?>"></div>
                            </div>
                            <hr><h6 class="text-primary">Costos, becas y pagos</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3"><label class="form-label">Precios por modalidad</label><textarea name="precios_detalle" class="form-control" rows="3" placeholder="Ej. Tiempo completo: $35,000 MXN / 1,834 USD. Medio tiempo: $27,000 MXN / 1,415 USD."><?= educacionH($dip['precios_detalle'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Métodos y parcialidades de pago</label><textarea name="metodos_pago" class="form-control" rows="3"><?= educacionH($dip['metodos_pago'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Becas y apoyos</label><textarea name="becas" class="form-control" rows="3"><?= educacionH($dip['becas'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Descuentos</label><textarea name="descuentos" class="form-control" rows="3"><?= educacionH($dip['descuentos'] ?? '') ?></textarea></div>
                                <div class="col-12 mb-3"><label class="form-label">Instrucciones de pago y facturación</label><textarea name="instrucciones_pago" class="form-control" rows="3"><?= educacionH($dip['instrucciones_pago'] ?? '') ?></textarea></div>
                            </div>
                            <hr><h6 class="text-primary">Inscripción y admisión</h6>
                            <div class="row">
                                <div class="col-md-6 mb-3"><label class="form-label">Documentación requerida</label><textarea name="documentacion_requerida" class="form-control" rows="5" placeholder="Identificación, comprobante de estudios, CV, carta de motivos, carta de recomendación, etc."><?= educacionH($dip['documentacion_requerida'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Proceso y notas de inscripción</label><textarea name="proceso_inscripcion" class="form-control" rows="5"><?= educacionH($dip['proceso_inscripcion'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Periodos de atención a dudas</label><textarea name="periodos_atencion" class="form-control" rows="3"><?= educacionH($dip['periodos_atencion'] ?? '') ?></textarea></div>
                                <div class="col-md-6 mb-3"><label class="form-label">Correo de contacto</label><input type="email" name="correo_contacto" class="form-control" maxlength="255" value="<?= educacionH($dip['correo_contacto'] ?? '') ?>"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="mostrar_carrusel" value="1" id="mostrarCarrusel" <?= !isset($act['mostrar_carrusel']) || (int)$act['mostrar_carrusel']===1 ? 'checked' : '' ?>><label class="form-check-label" for="mostrarCarrusel">Mostrar en carrusel</label></div>
                    <div class="row">
                        <div class="col-md-3 mb-3"><label class="form-label">Orden en carrusel</label><input type="number" name="orden_carrusel" class="form-control" value="<?= (int)($act['orden_carrusel'] ?? 0) ?>"></div>
                        <div class="col-md-3 mb-3 d-flex align-items-end"><div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="publicado" value="1" id="actividadPublicado" <?= !empty($act['publicado']) ? 'checked' : '' ?>><label class="form-check-label" for="actividadPublicado">Publicar actividad</label></div></div>
                    </div>
                    <button type="submit" class="btn btn-primary">Guardar actividad</button>
                    <?php if ($educacionActividadEditar): ?><a href="secciones.php?seccion=educacion#educacion-oferta" class="btn btn-outline-secondary">Cancelar edición</a><?php endif; ?>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header"><strong>Actividades registradas</strong></div>
            <div class="table-responsive"><table class="table table-striped align-middle mb-0">
                <thead><tr><th>Actividad</th><th>Tipo</th><th>Modalidad</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
                <?php if (!$educacionActividades): ?><tr><td colspan="5" class="text-center text-muted">No hay actividades registradas.</td></tr>
                <?php else: foreach ($educacionActividades as $actividad): ?><tr>
                    <td><?= educacionH($actividad['titulo']) ?></td><td><?= educacionH(ucfirst($actividad['tipo'])) ?></td><td><?= educacionH(str_replace('_',' ',ucfirst($actividad['modalidad']))) ?></td>
                    <td><span class="badge bg-<?= (int)$actividad['publicado']===1?'success':'secondary' ?>"><?= (int)$actividad['publicado']===1?'Publicado':'Borrador' ?></span></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="secciones.php?seccion=educacion&editar_actividad=<?= (int)$actividad['id'] ?>#educacion-oferta">Editar</a></td>
                </tr><?php endforeach; endif; ?>
                </tbody></table></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const hash = window.location.hash;
    const pestañas = {
        '#educacion-servicios': '[data-bs-target="#educacion-servicios"]',
        '#educacion-actas': '[data-bs-target="#educacion-actas"]',
        '#educacion-recursos': '[data-bs-target="#educacion-recursos"]',
        '#educacion-oferta': '[data-bs-target="#educacion-oferta"]'
    };

    if (pestañas[hash] && window.bootstrap) {
        const boton = document.querySelector(pestañas[hash]);
        if (boton) {
            bootstrap.Tab.getOrCreateInstance(boton).show();
        }
    }

    const tipoActividad = document.querySelector('select[name="tipo"]');
    const camposDiplomado = document.getElementById('camposDiplomado');
    function alternarCamposDiplomado() {
        if (camposDiplomado) camposDiplomado.style.display = tipoActividad?.value === 'diplomado' ? 'block' : 'none';
    }
    tipoActividad?.addEventListener('change', alternarCamposDiplomado);
    alternarCamposDiplomado();

    const fechas = document.getElementById('actividadFechas');
    const profesores = document.getElementById('actividadProfesores');
    document.getElementById('agregarFecha')?.addEventListener('click', () => {
        const fila = fechas.querySelector('.actividad-fecha').cloneNode(true);
        fila.querySelectorAll('input').forEach(input => input.value = '');
        fechas.appendChild(fila);
    });
    document.getElementById('agregarProfesor')?.addEventListener('click', () => {
        const fila = profesores.querySelector('.actividad-profesor').cloneNode(true);
        fila.querySelectorAll('input, textarea').forEach(input => input.value = '');
        profesores.appendChild(fila);
    });
    document.addEventListener('click', e => {
        if (e.target.classList.contains('quitar-fila')) {
            const contenedor = e.target.closest('.actividad-fecha, .actividad-profesor');
            const padre = contenedor.parentElement;
            if (padre.children.length > 1) contenedor.remove();
            else contenedor.querySelectorAll('input, textarea').forEach(input => input.value = '');
        }
    });
    const objetivos = document.getElementById('actividadObjetivos');
    const conteo = document.getElementById('objetivosConteo');
    function contarObjetivos() {
        const palabras = objetivos?.value.trim().split(/\s+/).filter(Boolean) || [];
        if (conteo) conteo.textContent = palabras.length;
        if (objetivos) objetivos.setCustomValidity(palabras.length > 100 ? 'Los objetivos no deben superar 100 palabras.' : '');
    }
    objetivos?.addEventListener('input', contarObjetivos);
    contarObjetivos();
});
</script>
