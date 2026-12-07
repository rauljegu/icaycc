
<?php
// ======================================================
// ADMINISTRACIÓN DE SECRETARÍA ACADÉMICA
// ======================================================

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Generar token CSRF
if (empty($_SESSION['csrf_academica'])) {
    $_SESSION['csrf_academica'] = bin2hex(random_bytes(32));
}

// Validar conexión
if (!isset($connect) || !($connect instanceof mysqli)) {
    echo '<div class="alert alert-danger">
            No se encuentra disponible la conexión con la base de datos.
          </div>';
    return;
}

// Función para escapar valores
if (!function_exists('hAcademicaAdmin')) {
    function hAcademicaAdmin($valor): string
    {
        return htmlspecialchars(
            (string)($valor ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// ======================================================
// 1. CONSULTAR PESTAÑAS
// ======================================================

$sqlTabs = "SELECT id_tab, identificador, titulo, orden
            FROM academica_tabs
            WHERE activo = 1
            ORDER BY orden ASC";

$resultadoTabs = $connect->query($sqlTabs);

$tabsAcademica = [];

if ($resultadoTabs) {
    while ($fila = $resultadoTabs->fetch_assoc()) {
        $tabsAcademica[] = $fila;
    }
}

if (empty($tabsAcademica)) {
    echo '<div class="alert alert-warning">
            No hay pestañas registradas para Secretaría Académica.
          </div>';
    return;
}

// ======================================================
// 2. IDENTIFICAR PESTAÑA SELECCIONADA
// ======================================================

$idTabAcademica = isset($_GET['id_tab'])
    ? (int) $_GET['id_tab']
    : (int) $tabsAcademica[0]['id_tab'];

// Comprobar que la pestaña seleccionada exista
$tabSeleccionada = null;

foreach ($tabsAcademica as $tab) {
    if ((int)$tab['id_tab'] === $idTabAcademica) {
        $tabSeleccionada = $tab;
        break;
    }
}

// Si no existe, seleccionar la primera
if ($tabSeleccionada === null) {
    $tabSeleccionada = $tabsAcademica[0];
    $idTabAcademica = (int)$tabSeleccionada['id_tab'];
}

// ======================================================
// 3. CONSULTAR CONTENIDOS DE LA PESTAÑA
// ======================================================

$sqlContenidos = "SELECT
                    id_contenido,
                    id_tab,
                    tipo,
                    titulo,
                    contenido_html,
                    url,
                    texto_enlace,
                    orden,
                    activo
                  FROM academica_contenidos
                  WHERE id_tab = ?
                  ORDER BY orden ASC, id_contenido ASC";

$stmtContenidos = $connect->prepare($sqlContenidos);
$stmtContenidos->bind_param('i', $idTabAcademica);
$stmtContenidos->execute();

$resultadoContenidos = $stmtContenidos->get_result();

$contenidosAcademica = [];

while ($fila = $resultadoContenidos->fetch_assoc()) {
    $contenidosAcademica[] = $fila;
}

$stmtContenidos->close();

// ======================================================
// 4. CONSULTAR REGISTRO PARA EDICIÓN
// ======================================================

$registroEditar = null;

if (isset($_GET['editar'])) {

    $idEditar = (int) $_GET['editar'];

    $sqlEditar = "SELECT *
                  FROM academica_contenidos
                  WHERE id_contenido = ?
                  AND id_tab = ?
                  LIMIT 1";

    $stmtEditar = $connect->prepare($sqlEditar);
    $stmtEditar->bind_param('ii', $idEditar, $idTabAcademica);
    $stmtEditar->execute();

    $resultadoEditar = $stmtEditar->get_result();

    $registroEditar = $resultadoEditar->fetch_assoc();

    $stmtEditar->close();
}

// ======================================================
// 5. MENSAJES DEL PROCESADOR
// ======================================================

$mensajesAcademica = [
    'registrado'      => ['success', 'El contenido se registró correctamente.'],
    'actualizado'     => ['success', 'El contenido se actualizó correctamente.'],
    'estado_ok'       => ['success', 'Se modificó el estado del contenido.'],
    'eliminado'       => ['success', 'El contenido se eliminó correctamente.'],
    'orden_ok'        => ['success', 'Se actualizó el orden del contenido.'],
    'error_token'     => ['danger', 'La validación de seguridad no fue correcta. Recarga la página e inténtalo nuevamente.'],
    'error_datos'     => ['warning', 'Revisa los datos proporcionados.'],
    'error_tab'       => ['warning', 'La pestaña seleccionada no es válida.'],
    'error_accion'    => ['warning', 'La operación solicitada no es válida.'],
    'error_general'   => ['danger', 'Ocurrió un error al procesar la solicitud.']
];

$estadoAcademica = $_GET['academica'] ?? '';

if (isset($mensajesAcademica[$estadoAcademica])) {
    $mensaje = $mensajesAcademica[$estadoAcademica];
    ?>
    <div class="alert alert-<?= hAcademicaAdmin($mensaje[0]) ?> alert-dismissible fade show"
         role="alert">
        <?= hAcademicaAdmin($mensaje[1]) ?>
        <button type="button"
                class="btn-close"
                data-bs-dismiss="alert"
                aria-label="Cerrar"></button>
    </div>
    <?php
}

// ======================================================
// 6. VARIABLES DEL FORMULARIO
// ======================================================

$esEdicion = ($registroEditar !== null);

$valorTipo = $registroEditar['tipo'] ?? 'general';
$valorTitulo = $registroEditar['titulo'] ?? '';
$valorContenido = $registroEditar['contenido_html'] ?? '';
$valorUrl = $registroEditar['url'] ?? '';
$valorTextoEnlace = $registroEditar['texto_enlace'] ?? '';
$valorOrden = $registroEditar['orden'] ?? (
    count($contenidosAcademica) + 1
);

?>

<div class="academica-admin">

    <!-- ==============================================
         ENCABEZADO
    =============================================== -->

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">

        <div>
            <h2 class="h4 mb-1">Administración de contenidos</h2>
            <p class="text-muted mb-0">
                Gestiona la información de las pestañas de Secretaría Académica.
            </p>
        </div>

        <a href="<?= hAcademicaAdmin(
            basename($_SERVER['PHP_SELF']) . '?seccion=secretaria-academica&id_tab=' . $idTabAcademica
        ) ?>"
           class="btn btn-outline-secondary">
            <i class="fa-solid fa-rotate-left me-1"></i>
            Actualizar
        </a>

    </div>

    <!-- ==============================================
         NAVEGACIÓN DE PESTAÑAS
    =============================================== -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-body">

            <h3 class="h6 mb-3">Seleccionar pestaña</h3>

            <div class="d-flex flex-wrap gap-2">

                <?php foreach ($tabsAcademica as $tab): ?>

                    <?php
                    $idTab = (int)$tab['id_tab'];
                    $seleccionada = ($idTab === $idTabAcademica);
                    ?>

                    <a href="<?= hAcademicaAdmin(
                        basename($_SERVER['PHP_SELF']) .
                        '?seccion=secretaria-academica&id_tab=' . $idTab
                    ) ?>"
                       class="btn btn-sm <?= $seleccionada
                           ? 'btn-primary'
                           : 'btn-outline-secondary' ?>">

                        <?= hAcademicaAdmin($tab['titulo']) ?>

                    </a>

                <?php endforeach; ?>

            </div>

        </div>
    </div>

    <!-- ==============================================
         FORMULARIO DE ALTA / EDICIÓN
    =============================================== -->

    <div class="card border-0 shadow-sm mb-4">

        <div class="card-header bg-white py-3">

            <h3 class="h5 mb-0">

                <?php if ($esEdicion): ?>
                    <i class="fa-solid fa-pen-to-square me-2"></i>
                    Editar contenido
                <?php else: ?>
                    <i class="fa-solid fa-plus-circle me-2"></i>
                    Agregar contenido
                <?php endif; ?>

            </h3>

            <small class="text-muted">
                Pestaña: <?= hAcademicaAdmin($tabSeleccionada['titulo']) ?>
            </small>

        </div>

        <div class="card-body">

            <form method="POST"
                  action="<?= hAcademicaAdmin(basename($_SERVER['PHP_SELF'])) ?>">

                <input type="hidden"
                       name="accion_academica"
                       value="guardar">

                <input type="hidden"
                       name="csrf_academica"
                       value="<?= hAcademicaAdmin($_SESSION['csrf_academica']) ?>">

                <input type="hidden"
                       name="id_tab"
                       value="<?= $idTabAcademica ?>">

                <input type="hidden"
                       name="id_contenido"
                       value="<?= $esEdicion
                           ? (int)$registroEditar['id_contenido']
                           : 0 ?>">

                <div class="row g-3">

                    <!-- Tipo -->
                    <div class="col-md-4">

                        <label for="tipo_academica" class="form-label">
                            Tipo de contenido
                        </label>

                        <select name="tipo"
                                id="tipo_academica"
                                class="form-select"
                                required>

                            <option value="general"
                                <?= $valorTipo === 'general' ? 'selected' : '' ?>>
                                Contenido general
                            </option>

                            <option value="contacto"
                                <?= $valorTipo === 'contacto' ? 'selected' : '' ?>>
                                Contacto
                            </option>

                            <option value="acordeon"
                                <?= $valorTipo === 'acordeon' ? 'selected' : '' ?>>
                                Acordeón
                            </option>

                            <option value="enlace"
                                <?= $valorTipo === 'enlace' ? 'selected' : '' ?>>
                                Enlace
                            </option>

                        </select>

                    </div>

                    <!-- Orden -->
                    <div class="col-md-2">

                        <label for="orden_academica" class="form-label">
                            Orden
                        </label>

                        <input type="number"
                               name="orden"
                               id="orden_academica"
                               class="form-control"
                               value="<?= (int)$valorOrden ?>"
                               min="0"
                               required>

                    </div>

                    <!-- Título -->
                    <div class="col-md-6">

                        <label for="titulo_academica" class="form-label">
                            Título
                        </label>

                        <input type="text"
                               name="titulo"
                               id="titulo_academica"
                               class="form-control"
                               maxlength="255"
                               value="<?= hAcademicaAdmin($valorTitulo) ?>">

                    </div>

                    <!-- Contenido HTML -->
                    <div class="col-12">

                        <label for="contenido_academica" class="form-label">
                            Contenido HTML
                        </label>

                        <textarea name="contenido_html"
                                  id="contenido_academica"
                                  class="form-control"
                                  rows="10"
                                  placeholder="Escribe o pega aquí el contenido HTML..."><?= hAcademicaAdmin($valorContenido) ?></textarea>

                        <div class="form-text">
                            Puedes incorporar etiquetas HTML para conservar el formato
                            del contenido. No incluyas etiquetas script.
                        </div>

                    </div>

                    <!-- URL -->
                    <div class="col-md-8">

                        <label for="url_academica" class="form-label">
                            URL
                        </label>

                        <input type="url"
                               name="url"
                               id="url_academica"
                               class="form-control"
                               maxlength="1000"
                               value="<?= hAcademicaAdmin($valorUrl) ?>"
                               placeholder="https://...">

                    </div>

                    <!-- Texto del enlace -->
                    <div class="col-md-4">

                        <label for="texto_enlace_academica" class="form-label">
                            Texto del enlace
                        </label>

                        <input type="text"
                               name="texto_enlace"
                               id="texto_enlace_academica"
                               class="form-control"
                               maxlength="255"
                               value="<?= hAcademicaAdmin($valorTextoEnlace) ?>"
                               placeholder="Consultar documento">

                    </div>

                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">

                    <button type="submit" class="btn btn-primary">

                        <i class="fa-solid fa-floppy-disk me-1"></i>

                        <?= $esEdicion
                            ? 'Guardar cambios'
                            : 'Registrar contenido' ?>

                    </button>

                    <?php if ($esEdicion): ?>

                        <a href="<?= hAcademicaAdmin(
                            basename($_SERVER['PHP_SELF']) .
                            '?seccion=secretaria-academica&id_tab=' .
                            $idTabAcademica
                        ) ?>"
                           class="btn btn-outline-secondary">

                            Cancelar edición

                        </a>

                    <?php endif; ?>

                </div>

            </form>

        </div>
    </div>

    <!-- ==============================================
         LISTADO DE CONTENIDOS
    =============================================== -->

    <div class="card border-0 shadow-sm">

        <div class="card-header bg-white py-3">

            <h3 class="h5 mb-0">
                Contenidos registrados
            </h3>

            <small class="text-muted">
                <?= count($contenidosAcademica) ?> registros en esta pestaña
            </small>

        </div>

        <div class="card-body">

            <?php if (empty($contenidosAcademica)): ?>

                <div class="alert alert-info mb-0">
                    Todavía no hay contenidos registrados en esta pestaña.
                </div>

            <?php else: ?>

                <div class="table-responsive">

                    <table class="table table-hover align-middle">

                        <thead class="table-light">

                            <tr>
                                <th style="width: 65px;">Orden</th>
                                <th>Título</th>
                                <th style="width: 130px;">Tipo</th>
                                <th style="width: 110px;">Estado</th>
                                <th style="width: 190px;" class="text-end">
                                    Acciones
                                </th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($contenidosAcademica as $contenido): ?>

                                <?php
                                $idContenido = (int)$contenido['id_contenido'];
                                $activo = (int)$contenido['activo'];
                                ?>

                                <tr>

                                    <!-- Orden -->
                                    <td>

                                        <form method="POST"
                                              action="<?= hAcademicaAdmin(basename($_SERVER['PHP_SELF'])) ?>"
                                              class="d-flex align-items-center gap-1">

                                            <input type="hidden"
                                                   name="accion_academica"
                                                   value="orden">

                                            <input type="hidden"
                                                   name="csrf_academica"
                                                   value="<?= hAcademicaAdmin($_SESSION['csrf_academica']) ?>">

                                            <input type="hidden"
                                                   name="id_contenido"
                                                   value="<?= $idContenido ?>">

                                            <input type="hidden"
                                                   name="id_tab"
                                                   value="<?= $idTabAcademica ?>">

                                            <input type="number"
                                                   name="orden"
                                                   class="form-control form-control-sm"
                                                   style="width: 65px;"
                                                   min="0"
                                                   value="<?= (int)$contenido['orden'] ?>">

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-secondary"
                                                    title="Guardar orden">

                                                <i class="fa-solid fa-check"></i>

                                            </button>

                                        </form>

                                    </td>

                                    <!-- Título -->
                                    <td>

                                        <strong>
                                            <?= hAcademicaAdmin(
                                                $contenido['titulo'] ?: 'Sin título'
                                            ) ?>
                                        </strong>

                                        <div class="small text-muted">
                                            ID: <?= $idContenido ?>
                                        </div>

                                    </td>

                                    <!-- Tipo -->
                                    <td>

                                        <span class="badge bg-light text-dark border">
                                            <?= hAcademicaAdmin(
                                                ucfirst($contenido['tipo'])
                                            ) ?>
                                        </span>

                                    </td>

                                    <!-- Estado -->
                                    <td>

                                        <?php if ($activo === 1): ?>

                                            <span class="badge bg-success">
                                                Activo
                                            </span>

                                        <?php else: ?>

                                            <span class="badge bg-secondary">
                                                Inactivo
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <!-- Acciones -->
                                    <td>

                                        <div class="d-flex justify-content-end gap-1">

                                            <!-- Editar -->
                                            <a href="<?= hAcademicaAdmin(
                                                basename($_SERVER['PHP_SELF']) .
                                                '?seccion=secretaria-academica&id_tab=' .
                                                $idTabAcademica .
                                                '&editar=' . $idContenido
                                            ) ?>"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Editar">

                                                <i class="fa-solid fa-pen"></i>

                                            </a>

                                            <!-- Activar / desactivar -->
                                            <form method="POST"
                                                  action="<?= hAcademicaAdmin(basename($_SERVER['PHP_SELF'])) ?>">

                                                <input type="hidden"
                                                       name="accion_academica"
                                                       value="estado">

                                                <input type="hidden"
                                                       name="csrf_academica"
                                                       value="<?= hAcademicaAdmin($_SESSION['csrf_academica']) ?>">

                                                <input type="hidden"
                                                       name="id_contenido"
                                                       value="<?= $idContenido ?>">

                                                <input type="hidden"
                                                       name="id_tab"
                                                       value="<?= $idTabAcademica ?>">

                                                <input type="hidden"
                                                       name="activo"
                                                       value="<?= $activo === 1 ? 0 : 1 ?>">

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-warning"
                                                        title="<?= $activo === 1 ? 'Desactivar' : 'Activar' ?>">

                                                    <i class="fa-solid <?= $activo === 1
                                                        ? 'fa-eye-slash'
                                                        : 'fa-eye' ?>"></i>

                                                </button>

                                            </form>

                                            <!-- Baja lógica -->
                                            <form method="POST"
                                                  action="<?= hAcademicaAdmin(basename($_SERVER['PHP_SELF'])) ?>"
                                                  onsubmit="return confirm('¿Deseas eliminar este contenido?');">

                                                <input type="hidden"
                                                       name="accion_academica"
                                                       value="eliminar">

                                                <input type="hidden"
                                                       name="csrf_academica"
                                                       value="<?= hAcademicaAdmin($_SESSION['csrf_academica']) ?>">

                                                <input type="hidden"
                                                       name="id_contenido"
                                                       value="<?= $idContenido ?>">

                                                <input type="hidden"
                                                       name="id_tab"
                                                       value="<?= $idTabAcademica ?>">

                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="Eliminar">

                                                    <i class="fa-solid fa-trash"></i>

                                                </button>

                                            </form>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </div>
    </div>

</div>
