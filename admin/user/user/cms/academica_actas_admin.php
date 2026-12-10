<?php
/*
 * ==========================================
 * SECRETARÍA ACADÉMICA
 * ADMINISTRACIÓN DE ACTAS
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

$academicaActasMensaje =
    $_SESSION['academica_actas_mensaje'] ?? null;

unset($_SESSION['academica_actas_mensaje']);

$academicaActasToken =
    $_SESSION['academica_actas_csrf'] ?? '';

/* ==========================================
   CONSULTAR AÑOS
   ========================================== */

$academicaActasAnios = [];

$sqlAnios = "
    SELECT
        id_anio,
        anio,
        titulo,
        orden,
        activo
    FROM academica_actas_anuales
    ORDER BY orden ASC, anio DESC
";

$resultadoAnios = $connect->query($sqlAnios);

if ($resultadoAnios) {
    while ($fila = $resultadoAnios->fetch_assoc()) {
        $academicaActasAnios[] = $fila;
    }
}

/* ==========================================
   CONSULTAR DOCUMENTOS
   ========================================== */

$academicaActasDocumentos = [];

$sqlActas = "
    SELECT
        a.id_acta,
        a.id_anio,
        a.titulo_boton,
        a.archivo,
        a.ruta,
        a.orden,
        a.activo,
        aa.anio,
        aa.titulo AS titulo_anio
    FROM academica_actas a
    INNER JOIN academica_actas_anuales aa
        ON a.id_anio = aa.id_anio
    ORDER BY
        aa.orden ASC,
        aa.anio DESC,
        a.orden ASC,
        a.id_acta ASC
";

$resultadoActas = $connect->query($sqlActas);

if ($resultadoActas) {
    while ($fila = $resultadoActas->fetch_assoc()) {
        $academicaActasDocumentos[] = $fila;
    }
}

/* ==========================================
   FUNCIÓN DE ESCAPE
   ========================================== */

if (!function_exists('academicaActasEscapar')) {
    function academicaActasEscapar($valor): string
    {
        return htmlspecialchars(
            (string)($valor ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

/* ==========================================
   AGRUPAR DOCUMENTOS POR AÑO
   ========================================== */

$academicaActasPorAnio = [];

foreach ($academicaActasDocumentos as $documento) {
    $academicaActasPorAnio[$documento['id_anio']][] = $documento;
}
?>

<div class="card shadow-sm mb-4">

    <div class="card-header bg-primary text-white">
        <h2 class="h5 mb-0">
            Actas del Consejo Interno
        </h2>
    </div>

    <div class="card-body">

        <?php if ($academicaActasMensaje): ?>
            <div class="alert alert-<?= academicaActasEscapar(
                $academicaActasMensaje['tipo'] ?? 'info'
            ) ?> alert-dismissible fade show" role="alert">

                <?= academicaActasEscapar(
                    $academicaActasMensaje['texto'] ?? ''
                ) ?>

                <button
                    type="button"
                    class="btn-close"
                    data-bs-dismiss="alert"
                    aria-label="Cerrar">
                </button>
            </div>
        <?php endif; ?>

        <!-- ==================================
             REGISTRAR AÑO
             ================================== -->

        <div class="border rounded p-3 mb-4">

            <h3 class="h6 mb-3">
                Registrar nuevo año
            </h3>

            <form method="POST" action="secciones.php?seccion=secretaria-academica">

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= academicaActasEscapar($academicaActasToken) ?>"
                >

                <input
                    type="hidden"
                    name="accion"
                    value="guardar_anio"
                >

                <div class="row g-3">

                    <div class="col-md-2">
                        <label class="form-label">
                            Año
                        </label>

                        <input
                            type="number"
                            name="anio"
                            class="form-control"
                            min="1900"
                            max="2200"
                            required
                        >
                    </div>

                    <div class="col-md-7">
                        <label class="form-label">
                            Título del apartado
                        </label>

                        <input
                            type="text"
                            name="titulo"
                            class="form-control"
                            maxlength="180"
                            placeholder="Ej. Actas del Consejo Interno 2026"
                            required
                        >
                    </div>

                    <div class="col-md-1">
                        <label class="form-label">
                            Orden
                        </label>

                        <input
                            type="number"
                            name="orden"
                            class="form-control"
                            value="0"
                            required
                        >
                    </div>

                    <div class="col-md-2 d-flex align-items-end">
                        <button
                            type="submit"
                            class="btn btn-success w-100">
                            <i class="fa-solid fa-plus"></i>
                            Registrar
                        </button>
                    </div>

                </div>
            </form>

        </div>

        <!-- ==================================
             LISTADO DE AÑOS
             ================================== -->

        <h3 class="h6 mb-3">
            Años registrados
        </h3>

        <?php if (empty($academicaActasAnios)): ?>

            <div class="alert alert-info">
                Todavía no hay años registrados.
            </div>

        <?php else: ?>

            <div class="table-responsive mb-4">

                <table class="table table-bordered table-hover align-middle">

                    <thead class="table-light">
                        <tr>
                            <th>Año</th>
                            <th>Título</th>
                            <th>Orden</th>
                            <th>Estado</th>
                            <th style="min-width: 310px;">Acciones</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php foreach ($academicaActasAnios as $anio): ?>

                        <tr>

                            <td>
                                <strong>
                                    <?= academicaActasEscapar($anio['anio']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= academicaActasEscapar($anio['titulo']) ?>
                            </td>

                            <td>
                                <?= academicaActasEscapar($anio['orden']) ?>
                            </td>

                            <td>
                                <?php if ((int)$anio['activo'] === 1): ?>
                                    <span class="badge bg-success">
                                        Activo
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">
                                        Inactivo
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>

                                <!-- EDITAR AÑO -->

                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-primary mb-1"
                                    data-bs-toggle="collapse"
                                    data-bs-target="#editarAnio<?= (int)$anio['id_anio'] ?>">
                                    <i class="fa-solid fa-pen"></i>
                                    Editar
                                </button>

                                <!-- CAMBIAR ESTADO -->

                                <form
                                    method="POST"
                                    action="secciones.php?seccion=secretaria-academica"
                                    class="d-inline">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                    <input type="hidden" name="accion"
                                        value="estado_anio">

                                    <input type="hidden" name="id_anio"
                                        value="<?= (int)$anio['id_anio'] ?>">

                                    <input type="hidden" name="activo"
                                        value="<?= (int)$anio['activo'] === 1 ? 0 : 1 ?>">

                                    <button type="submit"
                                        class="btn btn-sm btn-outline-warning mb-1">

                                        <?= (int)$anio['activo'] === 1
                                            ? 'Desactivar'
                                            : 'Activar' ?>

                                    </button>

                                </form>

                                <!-- ELIMINAR AÑO -->

                                <form
                                    method="POST"
                                    action="secciones.php?seccion=secretaria-academica"
                                    class="d-inline"
                                    onsubmit="return confirm('¿Eliminar este año? Solo se podrá eliminar si no tiene actas asociadas.');">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                    <input type="hidden" name="accion"
                                        value="eliminar_anio">

                                    <input type="hidden" name="id_anio"
                                        value="<?= (int)$anio['id_anio'] ?>">

                                    <button type="submit"
                                        class="btn btn-sm btn-outline-danger mb-1">
                                        <i class="fa-solid fa-trash"></i>
                                        Eliminar
                                    </button>

                                </form>

                            </td>

                        </tr>

                        <!-- FORMULARIO EDITAR AÑO -->

                        <tr class="collapse"
                            id="editarAnio<?= (int)$anio['id_anio'] ?>">

                            <td colspan="5">

                                <form method="POST"
                                    action="secciones.php?seccion=secretaria-academica"
                                    class="border rounded p-3">

                                    <input type="hidden" name="csrf_token"
                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                    <input type="hidden" name="accion"
                                        value="guardar_anio">

                                    <input type="hidden" name="id_anio"
                                        value="<?= (int)$anio['id_anio'] ?>">

                                    <div class="row g-2">

                                        <div class="col-md-2">
                                            <label class="form-label">
                                                Año
                                            </label>

                                            <input type="number"
                                                name="anio"
                                                class="form-control"
                                                min="1900"
                                                max="2200"
                                                value="<?= (int)$anio['anio'] ?>"
                                                required>
                                        </div>

                                        <div class="col-md-7">
                                            <label class="form-label">
                                                Título
                                            </label>

                                            <input type="text"
                                                name="titulo"
                                                class="form-control"
                                                maxlength="180"
                                                value="<?= academicaActasEscapar($anio['titulo']) ?>"
                                                required>
                                        </div>

                                        <div class="col-md-1">
                                            <label class="form-label">
                                                Orden
                                            </label>

                                            <input type="number"
                                                name="orden"
                                                class="form-control"
                                                value="<?= (int)$anio['orden'] ?>"
                                                required>
                                        </div>

                                        <div class="col-md-2 d-flex align-items-end">
                                            <button type="submit"
                                                class="btn btn-primary w-100">
                                                Guardar cambios
                                            </button>
                                        </div>

                                    </div>

                                </form>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                    </tbody>
                </table>

            </div>

        <?php endif; ?>

        <hr>

        <!-- ==================================
             CARGAR PDF
             ================================== -->

        <h3 class="h6 mb-3">
            Cargar nueva acta en PDF
        </h3>

        <?php if (empty($academicaActasAnios)): ?>

            <div class="alert alert-warning">
                Primero debes registrar un año para poder cargar documentos.
            </div>

        <?php else: ?>

            <form
                method="POST"
                action="secciones.php?seccion=secretaria-academica"
                enctype="multipart/form-data"
                class="border rounded p-3 mb-4">

                <input type="hidden" name="csrf_token"
                    value="<?= academicaActasEscapar($academicaActasToken) ?>">

                <input type="hidden" name="accion"
                    value="subir_acta">

                <div class="row g-3">

                    <div class="col-md-3">
                        <label class="form-label">
                            Año
                        </label>

                        <select name="id_anio"
                            class="form-select"
                            required>

                            <option value="">
                                Selecciona un año
                            </option>

                            <?php foreach ($academicaActasAnios as $anio): ?>

                                <?php if ((int)$anio['activo'] === 1): ?>

                                    <option value="<?= (int)$anio['id_anio'] ?>">
                                        <?= academicaActasEscapar($anio['anio']) ?>
                                        -
                                        <?= academicaActasEscapar($anio['titulo']) ?>
                                    </option>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">
                            Texto del botón
                        </label>

                        <input type="text"
                            name="titulo_boton"
                            class="form-control"
                            maxlength="255"
                            placeholder="Ej. Acta de la sesión ordinaria"
                            required>
                    </div>

                    <div class="col-md-1">
                        <label class="form-label">
                            Orden
                        </label>

                        <input type="number"
                            name="orden"
                            class="form-control"
                            value="0"
                            required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">
                            Archivo PDF
                        </label>

                        <input type="file"
                            name="archivo_pdf"
                            class="form-control"
                            accept=".pdf,application/pdf"
                            required>

                        <small class="text-muted">
                            Tamaño máximo: 20 MB.
                        </small>
                    </div>

                    <div class="col-12">
                        <button type="submit"
                            class="btn btn-success">
                            <i class="fa-solid fa-file-pdf"></i>
                            Cargar documento
                        </button>
                    </div>

                </div>

            </form>

        <?php endif; ?>

        <!-- ==================================
             LISTADO DE ACTAS
             ================================== -->

        <h3 class="h6 mb-3">
            Documentos registrados
        </h3>

        <?php if (empty($academicaActasDocumentos)): ?>

            <div class="alert alert-info">
                Todavía no hay documentos registrados.
            </div>

        <?php else: ?>

            <?php foreach ($academicaActasAnios as $anio): ?>

                <?php
                $idAnio = (int)$anio['id_anio'];
                $documentos = $academicaActasPorAnio[$idAnio] ?? [];
                ?>

                <?php if (!empty($documentos)): ?>

                    <div class="card mb-3">

                        <div class="card-header bg-light">
                            <strong>
                                <?= academicaActasEscapar($anio['titulo']) ?>
                                (<?= (int)$anio['anio'] ?>)
                            </strong>
                        </div>

                        <div class="card-body">

                            <div class="table-responsive">

                                <table class="table table-sm table-bordered align-middle">

                                    <thead>
                                        <tr>
                                            <th>Texto del botón</th>
                                            <th>Archivo</th>
                                            <th>Orden</th>
                                            <th>Estado</th>
                                            <th style="min-width: 390px;">Acciones</th>
                                        </tr>
                                    </thead>

                                    <tbody>

                                    <?php foreach ($documentos as $documento): ?>

                                        <tr>

                                            <td>
                                                <?= academicaActasEscapar(
                                                    $documento['titulo_boton']
                                                ) ?>
                                            </td>

                                            <td>
                                                <a href="<?= academicaActasEscapar(
                                                    $documento['ruta']
                                                ) ?>"
                                                    target="_blank"
                                                    rel="noopener">
                                                    <i class="fa-solid fa-file-pdf text-danger"></i>
                                                    Ver PDF
                                                </a>
                                            </td>

                                            <td>
                                                <?= (int)$documento['orden'] ?>
                                            </td>

                                            <td>
                                                <?php if ((int)$documento['activo'] === 1): ?>
                                                    <span class="badge bg-success">
                                                        Activo
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        Inactivo
                                                    </span>
                                                <?php endif; ?>
                                            </td>

                                            <td>

                                                <!-- EDITAR DATOS -->

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary mb-1"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#editarActa<?= (int)$documento['id_acta'] ?>">
                                                    <i class="fa-solid fa-pen"></i>
                                                    Editar
                                                </button>

                                                <!-- SUSTITUIR PDF -->

                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-info mb-1"
                                                    data-bs-toggle="collapse"
                                                    data-bs-target="#reemplazarActa<?= (int)$documento['id_acta'] ?>">
                                                    <i class="fa-solid fa-file-arrow-up"></i>
                                                    Sustituir PDF
                                                </button>

                                                <!-- ESTADO -->

                                                <form method="POST"
                                                    action="secciones.php?seccion=secretaria-academica"
                                                    class="d-inline">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                                    <input type="hidden" name="accion"
                                                        value="estado_acta">

                                                    <input type="hidden" name="id_acta"
                                                        value="<?= (int)$documento['id_acta'] ?>">

                                                    <input type="hidden" name="activo"
                                                        value="<?= (int)$documento['activo'] === 1 ? 0 : 1 ?>">

                                                    <button type="submit"
                                                        class="btn btn-sm btn-outline-warning mb-1">

                                                        <?= (int)$documento['activo'] === 1
                                                            ? 'Desactivar'
                                                            : 'Activar' ?>

                                                    </button>

                                                </form>

                                                <!-- ELIMINAR -->

                                                <form method="POST"
                                                    action="secciones.php?seccion=secretaria-academica"
                                                    class="d-inline"
                                                    onsubmit="return confirm('¿Eliminar este documento y su archivo PDF?');">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                                    <input type="hidden" name="accion"
                                                        value="eliminar_acta">

                                                    <input type="hidden" name="id_acta"
                                                        value="<?= (int)$documento['id_acta'] ?>">

                                                    <button type="submit"
                                                        class="btn btn-sm btn-outline-danger mb-1">
                                                        <i class="fa-solid fa-trash"></i>
                                                        Eliminar
                                                    </button>

                                                </form>

                                            </td>

                                        </tr>

                                        <!-- FORMULARIO EDITAR -->

                                        <tr class="collapse"
                                            id="editarActa<?= (int)$documento['id_acta'] ?>">

                                            <td colspan="5">

                                                <form method="POST"
                                                    action="secciones.php?seccion=secretaria-academica"
                                                    class="border rounded p-3">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                                    <input type="hidden" name="accion"
                                                        value="editar_acta">

                                                    <input type="hidden" name="id_acta"
                                                        value="<?= (int)$documento['id_acta'] ?>">

                                                    <div class="row g-2">

                                                        <div class="col-md-8">
                                                            <label class="form-label">
                                                                Texto del botón
                                                            </label>

                                                            <input type="text"
                                                                name="titulo_boton"
                                                                class="form-control"
                                                                maxlength="255"
                                                                value="<?= academicaActasEscapar(
                                                                    $documento['titulo_boton']
                                                                ) ?>"
                                                                required>
                                                        </div>

                                                        <div class="col-md-2">
                                                            <label class="form-label">
                                                                Orden
                                                            </label>

                                                            <input type="number"
                                                                name="orden"
                                                                class="form-control"
                                                                value="<?= (int)$documento['orden'] ?>"
                                                                required>
                                                        </div>

                                                        <div class="col-md-2 d-flex align-items-end">
                                                            <button type="submit"
                                                                class="btn btn-primary w-100">
                                                                Guardar
                                                            </button>
                                                        </div>

                                                    </div>

                                                </form>

                                            </td>

                                        </tr>

                                        <!-- FORMULARIO SUSTITUIR PDF -->

                                        <tr class="collapse"
                                            id="reemplazarActa<?= (int)$documento['id_acta'] ?>">

                                            <td colspan="5">

                                                <form method="POST"
                                                    action="secciones.php?seccion=secretaria-academica"
                                                    enctype="multipart/form-data"
                                                    class="border rounded p-3">

                                                    <input type="hidden" name="csrf_token"
                                                        value="<?= academicaActasEscapar($academicaActasToken) ?>">

                                                    <input type="hidden" name="accion"
                                                        value="reemplazar_acta">

                                                    <input type="hidden" name="id_acta"
                                                        value="<?= (int)$documento['id_acta'] ?>">

                                                    <label class="form-label">
                                                        Selecciona el nuevo PDF
                                                    </label>

                                                    <div class="input-group">

                                                        <input type="file"
                                                            name="archivo_pdf"
                                                            class="form-control"
                                                            accept=".pdf,application/pdf"
                                                            required>

                                                        <button type="submit"
                                                            class="btn btn-info">
                                                            Sustituir archivo
                                                        </button>

                                                    </div>

                                                    <small class="text-muted">
                                                        El documento anterior se eliminará después de guardar correctamente el nuevo archivo.
                                                    </small>

                                                </form>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                    </tbody>

                                </table>

                            </div>

                        </div>

                    </div>

                <?php endif; ?>

            <?php endforeach; ?>

        <?php endif; ?>

    </div>
</div>
