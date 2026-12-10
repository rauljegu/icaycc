<?php
if (!isset($comunicacionDescargables)) {
    echo '<div class="alert alert-warning">No se cargó el listado de descargables.</div>';
    return;
}

function com_desc_h($valor): string {
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

$gruposDescargables = [
    'documentos' => 'Documentos institucionales',
    'logos_horizontales' => 'Logos horizontales',
    'logos_verticales' => 'Logos verticales'
];

$flashDesc = $_SESSION['com_desc_flash'] ?? null;
unset($_SESSION['com_desc_flash']);
?>

<div class="card shadow-sm mb-4" id="descargablesAdmin">
    <div class="card-header">
        <h2 class="h5 mb-0">Administración de descargables</h2>
    </div>
    <div class="card-body">

        <?php if ($flashDesc): ?>
            <div class="alert alert-<?= com_desc_h($flashDesc['tipo']) ?> alert-dismissible fade show" role="alert">
                <?= com_desc_h($flashDesc['mensaje']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <p class="text-muted">
            Administra los documentos y las versiones PNG/SVG de los logotipos que aparecen en la página pública.
            Si no seleccionas un archivo nuevo al editar, se conserva el archivo actual.
        </p>

        <?php foreach ($gruposDescargables as $claveGrupo => $nombreGrupo): ?>
            <h3 class="h6 mt-4 mb-3"><?= com_desc_h($nombreGrupo) ?></h3>

            <?php
            $registrosGrupo = array_filter(
                $comunicacionDescargables,
                static fn($item) => $item['grupo'] === $claveGrupo
            );
            ?>

            <?php if (!$registrosGrupo): ?>
                <p class="text-muted">No hay elementos registrados en este grupo.</p>
            <?php endif; ?>

            <?php foreach ($registrosGrupo as $item): ?>
                <form method="post" enctype="multipart/form-data" class="border rounded p-3 mb-3">
                    <input type="hidden" name="csrf_comunicacion_descargables"
                           value="<?= com_desc_h($_SESSION['csrf_comunicacion_descargables'] ?? '') ?>">
                    <input type="hidden" name="accion_descargable" value="guardar">
                    <input type="hidden" name="id_descargable" value="<?= (int)$item['id_descargable'] ?>">
                    <input type="hidden" name="archivo_actual" value="<?= com_desc_h($item['archivo']) ?>">
                    <input type="hidden" name="vista_previa_actual" value="<?= com_desc_h($item['vista_previa']) ?>">

                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-lg-5">
                            <label class="form-label">Nombre del descargable</label>
                            <input type="text" name="titulo" class="form-control" maxlength="255"
                                   value="<?= com_desc_h($item['titulo']) ?>" required>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label">Grupo</label>
                            <select name="grupo" class="form-select" required>
                                <?php foreach ($gruposDescargables as $valor => $etiqueta): ?>
                                    <option value="<?= com_desc_h($valor) ?>"
                                        <?= $item['grupo'] === $valor ? 'selected' : '' ?>>
                                        <?= com_desc_h($etiqueta) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-6 col-md-3 col-lg-2">
                            <label class="form-label">Orden</label>
                            <input type="number" name="orden" class="form-control"
                                   value="<?= (int)$item['orden'] ?>">
                        </div>

                        <div class="col-6 col-md-3 col-lg-2">
                            <div class="form-check mb-2">
                                <input type="checkbox" name="activo" value="1" class="form-check-input"
                                       id="descActivo<?= (int)$item['id_descargable'] ?>"
                                       <?= (int)$item['activo'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="descActivo<?= (int)$item['id_descargable'] ?>">
                                    Publicado
                                </label>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label">Reemplazar archivo (opcional)</label>
                            <input type="file" name="archivo" class="form-control"
                                   accept=".pdf,.ppt,.pptx,.doc,.docx,.png,.jpg,.jpeg,.webp,.svg">
                            <small class="text-muted">Actual: <?= com_desc_h(basename($item['archivo'])) ?></small>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label">Reemplazar imagen de vista previa (opcional)</label>
                            <input type="file" name="vista_previa" class="form-control"
                                   accept=".png,.jpg,.jpeg,.webp">
                            <?php if (!empty($item['vista_previa'])): ?>
                                <small class="text-muted">Actual: <?= com_desc_h(basename($item['vista_previa'])) ?></small>
                            <?php else: ?>
                                <small class="text-muted">Sin imagen de vista previa.</small>
                            <?php endif; ?>
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-floppy-disk me-1"></i> Guardar cambios
                            </button>
                        </div>
                    </div>
                </form>

                <form method="post" class="mb-4"
                      onsubmit="return confirm('¿Eliminar este descargable? Esta acción no se puede deshacer.');">
                    <input type="hidden" name="csrf_comunicacion_descargables"
                           value="<?= com_desc_h($_SESSION['csrf_comunicacion_descargables'] ?? '') ?>">
                    <input type="hidden" name="accion_descargable" value="eliminar">
                    <input type="hidden" name="id_descargable" value="<?= (int)$item['id_descargable'] ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="fa-solid fa-trash me-1"></i> Eliminar «<?= com_desc_h($item['titulo']) ?>»
                    </button>
                </form>
            <?php endforeach; ?>
        <?php endforeach; ?>

        <hr class="my-4">

        <h3 class="h6">Agregar un descargable</h3>
        <form method="post" enctype="multipart/form-data" class="border rounded p-3">
            <input type="hidden" name="csrf_comunicacion_descargables"
                   value="<?= com_desc_h($_SESSION['csrf_comunicacion_descargables'] ?? '') ?>">
            <input type="hidden" name="accion_descargable" value="nuevo">

            <div class="row g-3">
                <div class="col-12 col-lg-5">
                    <label class="form-label">Nombre</label>
                    <input type="text" name="titulo" class="form-control" maxlength="255" required>
                </div>

                <div class="col-12 col-md-6 col-lg-3">
                    <label class="form-label">Grupo</label>
                    <select name="grupo" class="form-select" required>
                        <?php foreach ($gruposDescargables as $valor => $etiqueta): ?>
                            <option value="<?= com_desc_h($valor) ?>"><?= com_desc_h($etiqueta) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-6 col-md-3 col-lg-2">
                    <label class="form-label">Orden</label>
                    <input type="number" name="orden" class="form-control" value="99">
                </div>

                <div class="col-6 col-md-3 col-lg-2 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input type="checkbox" name="activo" value="1" class="form-check-input" id="descNuevoActivo" checked>
                        <label class="form-check-label" for="descNuevoActivo">Publicado</label>
                    </div>
                </div>

                <div class="col-12 col-lg-6">
                    <label class="form-label">Archivo</label>
                    <input type="file" name="archivo" class="form-control"
                           accept=".pdf,.ppt,.pptx,.doc,.docx,.png,.jpg,.jpeg,.webp,.svg" required>
                </div>

                <div class="col-12 col-lg-6">
                    <label class="form-label">Imagen de vista previa (opcional)</label>
                    <input type="file" name="vista_previa" class="form-control" accept=".png,.jpg,.jpeg,.webp">
                </div>

                <div class="col-12">
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-plus me-1"></i> Agregar descargable
                    </button>
                    <small class="d-block text-muted mt-2">Tamaño máximo por archivo: 30 MB.</small>
                </div>
            </div>
        </form>
    </div>
</div>
