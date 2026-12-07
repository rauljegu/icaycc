<section id="comunicacionEnlaces" class="mt-4">
    <div class="card">
        <div class="card-header text-white" style="background:#004F5C">
            <i class="fa-solid fa-link me-2"></i> Enlaces de la Unidad de Comunicación
        </div>
        <div class="card-body">
            <?php if (!empty($comunicacionEnlacesMensaje)): ?>
                <?php
                $tipoEnlaceMsg = is_array($comunicacionEnlacesMensaje)
                    ? ($comunicacionEnlacesMensaje['tipo'] ?? 'success') : 'danger';
                $textoEnlaceMsg = is_array($comunicacionEnlacesMensaje)
                    ? ($comunicacionEnlacesMensaje['texto'] ?? '') : $comunicacionEnlacesMensaje;
                ?>
                <div class="alert alert-<?= agenda_h($tipoEnlaceMsg) ?>">
                    <?= agenda_h($textoEnlaceMsg) ?>
                </div>
            <?php endif; ?>

            <?php if (empty($comunicacionEnlaces)): ?>
                <div class="alert alert-warning">
                    No hay enlaces registrados. Ejecuta primero comunicacion_enlaces.sql en la base de datos.
                </div>
            <?php else: ?>
                <form method="post" action="secciones.php?seccion=comunicacion#comunicacionEnlaces">
                    <input type="hidden" name="csrf_comunicacion_enlaces"
                           value="<?= agenda_h($_SESSION['csrf_comunicacion_enlaces']) ?>">

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Nombre visible</th>
                                    <th>URL / destino</th>
                                    <th style="width:100px">Orden</th>
                                    <th style="width:110px">Visible</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($comunicacionEnlaces as $enlace): ?>
                                <tr>
                                    <td>
                                        <input type="hidden" name="id_enlace[]"
                                               value="<?= (int)$enlace['id_enlace'] ?>">
                                        <input class="form-control" type="text" name="nombre[]"
                                               maxlength="150" required
                                               value="<?= agenda_h($enlace['nombre']) ?>">
                                    </td>
                                    <td>
                                        <input class="form-control" type="text" name="url[]"
                                               maxlength="500" required
                                               value="<?= agenda_h($enlace['url']) ?>">
                                    </td>
                                    <td>
                                        <input class="form-control" type="number" name="orden[]"
                                               min="1" required value="<?= (int)$enlace['orden'] ?>">
                                    </td>
                                    <td class="text-center">
                                        <input class="form-check-input" type="checkbox"
                                               name="activo[<?= (int)$enlace['id_enlace'] ?>]" value="1"
                                               <?= ((int)$enlace['activo'] === 1) ? 'checked' : '' ?>>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <button class="btn btn-primary" type="submit" name="guardar_enlaces_comunicacion">
                        <i class="fa-solid fa-floppy-disk me-2"></i> Guardar enlaces
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
