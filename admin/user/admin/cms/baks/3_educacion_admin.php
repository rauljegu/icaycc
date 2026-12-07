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

    <!-- OFERTA EDUCATIVA: SIGUIENTE FASE -->
    <div class="tab-pane fade" id="educacion-oferta" role="tabpanel">
        <div class="alert alert-info">
            <strong>Oferta educativa</strong><br>
            En este apartado incorporaremos el formulario completo de cursos, talleres y diplomados, incluyendo fechas, horarios, profesores, temarios, requisitos, evaluación, costos y publicación en el carrusel.
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const hash = window.location.hash;
    const pestañas = {
        '#educacion-servicios': '[data-bs-target="#educacion-servicios"]',
        '#educacion-actas': '[data-bs-target="#educacion-actas"]',
        '#educacion-recursos': '[data-bs-target="#educacion-recursos"]'
    };

    if (pestañas[hash] && window.bootstrap) {
        const boton = document.querySelector(pestañas[hash]);
        if (boton) {
            bootstrap.Tab.getOrCreateInstance(boton).show();
        }
    }
});
</script>
