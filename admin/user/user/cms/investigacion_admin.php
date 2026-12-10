<?php
/*
 * CMS INVESTIGACIÓN
 * Administración de departamentos, grupos, laboratorios y unidades de apoyo.
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

if (empty($_SESSION['csrf_investigacion'])) {
    $_SESSION['csrf_investigacion'] = bin2hex(random_bytes(32));
}

$csrfInvestigacion = $_SESSION['csrf_investigacion'];

// Mensajes enviados por investigacion_procesar.php.
$mensajeInvestigacion = $_SESSION['investigacion_mensaje'] ?? '';
$tipoMensajeInvestigacion = $_SESSION['investigacion_tipo_mensaje'] ?? 'success';
unset($_SESSION['investigacion_mensaje'], $_SESSION['investigacion_tipo_mensaje']);

// Departamentos de investigación.
$departamentosInvestigacion = [];
$resultado = $connect->query("
    SELECT id_departamento, nombre, descripcion, activo
    FROM departamentos
    WHERE tipo = 'investigacion'
    ORDER BY nombre
");
if ($resultado) {
    $departamentosInvestigacion = $resultado->fetch_all(MYSQLI_ASSOC);
}

// Grupos.
$gruposInvestigacion = [];
$resultado = $connect->query("
    SELECT id_grupo, nombre, descripcion, sitio, activo
    FROM grupos
    ORDER BY nombre
");
if ($resultado) {
    $gruposInvestigacion = $resultado->fetch_all(MYSQLI_ASSOC);
}

// Laboratorios.
$laboratoriosInvestigacion = [];
$resultado = $connect->query("
    SELECT id_laboratorio, nombre, descripcion, activo
    FROM laboratorios
    ORDER BY nombre
");
if ($resultado) {
    $laboratoriosInvestigacion = $resultado->fetch_all(MYSQLI_ASSOC);
}

// Unidades de apoyo.
$unidadesApoyoInvestigacion = [];
$resultado = $connect->query("
    SELECT id_unidades, nombre, descripcion, activo
    FROM unidades
    WHERE tipo = 'apoyo'
    ORDER BY nombre
");
if ($resultado) {
    $unidadesApoyoInvestigacion = $resultado->fetch_all(MYSQLI_ASSOC);
}

if (!function_exists('investigacionMostrarRegistros')) {
    function investigacionMostrarRegistros(
        string $tipo,
        array $registros,
        string $campoId,
        string $csrf,
        bool $incluyeSitio = false
    ): void {
        $etiquetas = [
            'departamento' => 'departamento',
            'grupo' => 'grupo',
            'laboratorio' => 'laboratorio',
            'unidad' => 'unidad de apoyo'
        ];
        $etiqueta = $etiquetas[$tipo] ?? $tipo;
?>
    <div class="card shadow-sm mb-4">
        <div class="card-header">
            <strong><?= htmlspecialchars(ucfirst($etiqueta), ENT_QUOTES, 'UTF-8') ?></strong>
        </div>
        <div class="card-body">
            <h6 class="mb-3">Agregar <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></h6>

            <form method="POST" class="row g-2 mb-4">
                <input type="hidden" name="accion_investigacion" value="agregar">
                <input type="hidden" name="tipo_investigacion" value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="csrf_investigacion" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                <div class="<?= $incluyeSitio ? 'col-md-3' : 'col-md-4' ?>">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="250" required>
                </div>

                <div class="<?= $incluyeSitio ? 'col-md-4' : 'col-md-6' ?>">
                    <label class="form-label">Descripción</label>
                    <textarea name="descripcion" class="form-control" rows="2"></textarea>
                </div>

                <?php if ($incluyeSitio): ?>
                    <div class="col-md-3">
                        <label class="form-label">Sitio web (opcional)</label>
                        <input type="url" name="sitio" class="form-control" maxlength="255" placeholder="https://">
                    </div>
                <?php endif; ?>

                <div class="<?= $incluyeSitio ? 'col-md-2' : 'col-md-2' ?> d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fa-solid fa-plus me-1"></i> Agregar
                    </button>
                </div>
            </form>

            <hr>

            <?php if (!$registros): ?>
                <p class="text-secondary mb-0">No hay registros en este apartado.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Estado</th>
                                <th style="min-width: 260px;">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($registros as $registro): ?>
                            <tr>
                                <td class="py-2">
                                    <strong><?= htmlspecialchars($registro['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if (!empty($registro['descripcion'])): ?>
                                        <div class="small text-secondary">
                                            <?= htmlspecialchars(mb_strimwidth($registro['descripcion'], 0, 105, '…'), ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($incluyeSitio && !empty($registro['sitio'])): ?>
                                        <div class="small">
                                            <a href="<?= htmlspecialchars($registro['sitio'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Sitio web</a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2">
                                    <?php if ((int) $registro['activo'] === 1): ?>
                                        <span class="badge bg-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2">
                                    <?php $modalId = 'editar-' . $tipo . '-' . (int) $registro[$campoId]; ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary mb-1"
                                            data-bs-toggle="modal" data-bs-target="#<?= htmlspecialchars($modalId, ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fa-solid fa-pen me-1"></i> Editar
                                    </button>

                                    <div class="modal fade" id="<?= htmlspecialchars($modalId, ENT_QUOTES, 'UTF-8') ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                            <div class="modal-content">
                                                <form method="POST">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Editar <?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8') ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <input type="hidden" name="accion_investigacion" value="editar">
                                                        <input type="hidden" name="tipo_investigacion" value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
                                                        <input type="hidden" name="id" value="<?= (int) $registro[$campoId] ?>">
                                                        <input type="hidden" name="csrf_investigacion" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                                                        <div class="mb-3">
                                                            <label class="form-label">Nombre</label>
                                                            <input type="text" name="nombre" class="form-control form-control-lg"
                                                                   maxlength="250" required
                                                                   value="<?= htmlspecialchars($registro['nombre'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label">Descripción</label>
                                                            <textarea name="descripcion" class="form-control investigacion-editor-descripcion"
                                                                      rows="10"><?= htmlspecialchars($registro['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                                        </div>

                                                        <?php if ($incluyeSitio): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label">Sitio web (opcional)</label>
                                                                <input type="url" name="sitio" class="form-control"
                                                                       maxlength="255" placeholder="https://"
                                                                       value="<?= htmlspecialchars($registro['sitio'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                                                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>

                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="accion_investigacion" value="estado">
                                        <input type="hidden" name="tipo_investigacion" value="<?= htmlspecialchars($tipo, ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="id" value="<?= (int) $registro[$campoId] ?>">
                                        <input type="hidden" name="activo" value="<?= (int) $registro['activo'] === 1 ? 0 : 1 ?>">
                                        <input type="hidden" name="csrf_investigacion" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">

                                        <?php if ((int) $registro['activo'] === 1): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-danger"
                                                    onclick="return confirm('¿Deseas desactivar este registro?');">
                                                <i class="fa-solid fa-ban me-1"></i> Desactivar
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success">
                                                <i class="fa-solid fa-check me-1"></i> Activar
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php
    }
}
?>

<style>
    /* Listados compactos; el espacio de edición se reserva para el modal. */
    .cms-section#cms-investigacion .table td,
    .cms-section#cms-investigacion .table th {
        vertical-align: middle;
    }
    .cms-section#cms-investigacion .investigacion-editor-descripcion {
        min-height: 260px;
        resize: vertical;
    }
    .cms-section#cms-investigacion .modal-dialog {
        max-width: 850px;
    }
</style>

<?php if ($mensajeInvestigacion !== ''): ?>
    <div class="alert alert-<?= htmlspecialchars($tipoMensajeInvestigacion, ENT_QUOTES, 'UTF-8') ?> alert-dismissible fade show" role="alert">
        <?= htmlspecialchars($mensajeInvestigacion, ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
    </div>
<?php endif; ?>

<p class="text-secondary">
    Desde este apartado puedes administrar departamentos, grupos, laboratorios y unidades de apoyo.
    Los registros desactivados se conservan en la base de datos.
</p>

<!-- Navegación directa a cada apartado -->
<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Apartados de Investigación">
    <a class="btn btn-outline-primary" href="#investigacion-departamentos">Departamentos</a>
    <a class="btn btn-outline-primary" href="#investigacion-grupos">Grupos</a>
    <a class="btn btn-outline-primary" href="#investigacion-laboratorios">Laboratorios</a>
    <a class="btn btn-outline-primary" href="#investigacion-unidades-apoyo">Unidades de Apoyo</a>
</nav>

<section id="investigacion-departamentos" class="mb-4">
    <h2 class="h5 mb-3">Departamentos de Investigación</h2>
    <?php investigacionMostrarRegistros('departamento', $departamentosInvestigacion, 'id_departamento', $csrfInvestigacion); ?>
    <a href="#cms-investigacion" class="small">Volver al inicio de Investigación</a>
</section>

<hr>

<section id="investigacion-grupos" class="mb-4">
    <h2 class="h5 mb-3">Grupos</h2>
    <?php investigacionMostrarRegistros('grupo', $gruposInvestigacion, 'id_grupo', $csrfInvestigacion, true); ?>
    <a href="#cms-investigacion" class="small">Volver al inicio de Investigación</a>
</section>

<hr>

<section id="investigacion-laboratorios" class="mb-4">
    <h2 class="h5 mb-3">Laboratorios</h2>
    <?php investigacionMostrarRegistros('laboratorio', $laboratoriosInvestigacion, 'id_laboratorio', $csrfInvestigacion); ?>
    <a href="#cms-investigacion" class="small">Volver al inicio de Investigación</a>
</section>

<hr>

<section id="investigacion-unidades-apoyo" class="mb-4">
    <h2 class="h5 mb-3">Unidades de Apoyo</h2>
    <?php investigacionMostrarRegistros('unidad', $unidadesApoyoInvestigacion, 'id_unidades', $csrfInvestigacion); ?>
    <a href="#cms-investigacion" class="small">Volver al inicio de Investigación</a>
</section>
