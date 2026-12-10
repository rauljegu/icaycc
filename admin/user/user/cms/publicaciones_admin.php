<?php
if (!isset($publicacionesCMS, $categoriasCMS, $etiquetasCMS, $imagenesCMS)) {
    echo '<div class="alert alert-warning">No se cargó el módulo de Publicaciones.</div>';
    return;
}
if (!function_exists('pub_h')) {
    function pub_h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}
$flashPub = $_SESSION['pub_flash'] ?? null;
unset($_SESSION['pub_flash']);
$pubActual = $edicionCMS ?? null;
$fechaForm = $pubActual ? date('Y-m-d\TH:i', strtotime($pubActual['post_date'])) : date('Y-m-d\TH:i');
$catsSeleccionadas = $pubActual['pub_categorias'] ?? [];
$tagsSeleccionadas = $pubActual['pub_etiquetas'] ?? [];
$thumbSeleccionada = (int)($pubActual['pub_thumbnail'] ?? 0);
?>

<div class="card shadow-sm mb-4" id="publicacionesAdmin">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="h5 mb-0">Administración de Publicaciones</h2>
    <?php if ($pubActual): ?>
      <a class="btn btn-outline-secondary btn-sm" href="secciones.php?seccion=comunicacion#publicacionesAdmin">Cancelar edición</a>
    <?php endif; ?>
  </div>
  <div class="card-body">
    <?php if ($flashPub): ?>
      <div class="alert alert-<?= pub_h($flashPub['tipo']) ?> alert-dismissible fade show" role="alert">
        <?= pub_h($flashPub['mensaje']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <p class="text-muted">Administra los artículos que se muestran en Publicaciones, Medios y Divulgación. Las imágenes existentes de WordPress se conservan en su ubicación original.</p>

    <h3 class="h6 mb-3"><?= $pubActual ? 'Editar publicación #' . (int)$pubActual['ID'] : 'Nueva publicación' ?></h3>
    <form method="post" enctype="multipart/form-data" class="border rounded p-3 mb-4">
      <input type="hidden" name="csrf_publicaciones" value="<?= pub_h($_SESSION['csrf_publicaciones'] ?? '') ?>">
      <input type="hidden" name="accion_publicacion" value="<?= $pubActual ? 'guardar' : 'nuevo' ?>">
      <input type="hidden" name="post_id" value="<?= (int)($pubActual['ID'] ?? 0) ?>">

      <div class="row g-3">
        <div class="col-12 col-lg-8">
          <label class="form-label">Título</label>
          <input class="form-control" type="text" name="post_title" maxlength="255" required value="<?= pub_h($pubActual['post_title'] ?? '') ?>">
        </div>
        <div class="col-12 col-md-6 col-lg-2">
          <label class="form-label">Fecha de publicación</label>
          <input class="form-control" type="datetime-local" name="post_date" required value="<?= pub_h($fechaForm) ?>">
        </div>
        <div class="col-12 col-md-6 col-lg-2">
          <label class="form-label">Estado</label>
          <select class="form-select" name="post_status">
            <?php foreach (['draft'=>'Borrador','publish'=>'Publicado','private'=>'Privado'] as $v=>$label): ?>
              <option value="<?= $v ?>" <?= ($pubActual['post_status'] ?? 'draft') === $v ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label">Resumen</label>
          <textarea class="form-control" name="post_excerpt" rows="3"><?= pub_h($pubActual['post_excerpt'] ?? '') ?></textarea>
        </div>
        <div class="col-12">
          <label class="form-label">Contenido del artículo (HTML permitido)</label>
          <textarea class="form-control font-monospace" name="post_content" rows="14"><?= pub_h($pubActual['post_content'] ?? '') ?></textarea>
          <small class="text-muted">Puedes pegar el contenido HTML del artículo. No se modifica ni se procesa el marcado.</small>
        </div>
        <div class="col-12 col-lg-6">
          <label class="form-label">Slug / URL amigable (opcional)</label>
          <input class="form-control" type="text" name="post_name" value="<?= pub_h($pubActual['post_name'] ?? '') ?>" placeholder="se-genera-desde-el-titulo">
        </div>
        <div class="col-12 col-lg-6">
          <label class="form-label">Categorías</label>
          <select class="form-select" name="categorias[]" multiple size="5">
            <?php foreach ($categoriasCMS as $cat): ?>
              <option value="<?= (int)$cat['term_taxonomy_id'] ?>" <?= in_array((int)$cat['term_taxonomy_id'], $catsSeleccionadas, true) ? 'selected' : '' ?>><?= pub_h($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Puedes seleccionar varias. Incluye las categorías existentes: Publicaciones, ICAyCC en los medios y Divulgación de la ciencia.</small>
        </div>
        <div class="col-12 col-lg-6">
          <label class="form-label">Etiquetas</label>
          <select class="form-select" name="etiquetas[]" multiple size="5">
            <?php foreach ($etiquetasCMS as $tag): ?>
              <option value="<?= (int)$tag['term_taxonomy_id'] ?>" <?= in_array((int)$tag['term_taxonomy_id'], $tagsSeleccionadas, true) ? 'selected' : '' ?>><?= pub_h($tag['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12 col-lg-6">
          <label class="form-label">Usar imagen existente de la biblioteca</label>
          <select class="form-select" name="imagen_existente">
            <option value="0">Conservar imagen actual / Sin cambio</option>
            <?php foreach ($imagenesCMS as $img): ?>
              <option value="<?= (int)$img['ID'] ?>" <?= $thumbSeleccionada === (int)$img['ID'] ? 'selected' : '' ?>>#<?= (int)$img['ID'] ?> — <?= pub_h($img['post_title'] ?: basename(parse_url($img['guid'], PHP_URL_PATH))) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Seleccionar una imagen existente no mueve ni elimina el archivo original.</small>
        </div>
        <div class="col-12 col-lg-6">
          <label class="form-label">Subir una imagen nueva (opcional)</label>
          <input class="form-control" type="file" name="imagen_nueva" accept="image/jpeg,image/png,image/webp,image/gif">
          <small class="text-muted">Máximo 20 MB. Se guardará en comunicacion/publicaciones/AAAA/MM.</small>
        </div>
        <div class="col-12 d-flex gap-2 flex-wrap">
          <button class="btn btn-primary" type="submit"><i class="fa-solid fa-floppy-disk me-1"></i><?= $pubActual ? 'Guardar cambios' : 'Crear publicación' ?></button>
          <?php if ($pubActual): ?><a class="btn btn-outline-secondary" href="secciones.php?seccion=comunicacion#publicacionesAdmin">Cancelar</a><?php endif; ?>
        </div>
      </div>
    </form>

    <hr>
    <h3 class="h6">Agregar categorías o etiquetas</h3>
    <form method="post" class="row g-2 align-items-end border rounded p-3 mb-4">
      <input type="hidden" name="csrf_publicaciones" value="<?= pub_h($_SESSION['csrf_publicaciones'] ?? '') ?>">
      <input type="hidden" name="accion_publicacion" value="termino">
      <div class="col-12 col-md-3">
        <label class="form-label">Tipo</label>
        <select class="form-select" name="taxonomia"><option value="category">Categoría</option><option value="post_tag">Etiqueta</option></select>
      </div>
      <div class="col-12 col-md-4">
        <label class="form-label">Nombre</label>
        <input class="form-control" name="nombre_termino" maxlength="200" required>
      </div>
      <div class="col-12 col-md-3">
        <label class="form-label">Slug (opcional)</label>
        <input class="form-control" name="slug_termino">
      </div>
      <div class="col-12 col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Agregar término</button></div>
    </form>

    <hr>
    <h3 class="h6">Publicaciones registradas</h3>
    <form method="get" action="secciones.php" class="row g-2 mb-3">
      <input type="hidden" name="seccion" value="comunicacion">
      <div class="col-12 col-md-7"><input class="form-control" name="pub_q" value="<?= pub_h($busqueda ?? '') ?>" placeholder="Buscar por título, contenido o resumen"></div>
      <div class="col-12 col-md-3">
        <select class="form-select" name="pub_estado">
          <option value="">Todos los estados</option>
          <?php foreach (['publish'=>'Publicado','draft'=>'Borrador','private'=>'Privado','pending'=>'Pendiente','trash'=>'Papelera'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($estadoFiltro ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-12 col-md-2"><button class="btn btn-outline-secondary w-100">Buscar</button></div>
    </form>

    <div class="table-responsive">
      <table class="table table-sm table-striped align-middle">
        <thead><tr><th>ID</th><th>Título</th><th>Fecha</th><th>Estado</th><th>Imagen</th><th></th></tr></thead>
        <tbody>
        <?php if (!$publicacionesCMS): ?><tr><td colspan="6" class="text-center text-muted">No hay publicaciones para mostrar.</td></tr><?php endif; ?>
        <?php foreach ($publicacionesCMS as $p): ?>
          <tr>
            <td><?= (int)$p['ID'] ?></td>
            <td><?= pub_h($p['post_title']) ?></td>
            <td><?= pub_h(date('d/m/Y H:i', strtotime($p['post_date']))) ?></td>
            <td><span class="badge text-bg-<?= $p['post_status']==='publish'?'success':'secondary' ?>"><?= pub_h($p['post_status']) ?></span></td>
            <td><?= $p['imagen'] ? 'Sí' : '—' ?></td>
            <td class="text-nowrap">
              <a class="btn btn-sm btn-outline-primary"
                 href="secciones.php?seccion=comunicacion&amp;editar_publicacion=<?= (int)$p['ID'] ?>#publicacionesAdmin">Editar</a>
              <?php if (!empty($p['creada_cms'])): ?>
                <form method="post" class="d-inline"
                      onsubmit="return confirm('¿Eliminar definitivamente esta publicación? Los archivos de imagen se conservarán.');">
                  <input type="hidden" name="csrf_publicaciones" value="<?= pub_h($_SESSION['csrf_publicaciones'] ?? '') ?>">
                  <input type="hidden" name="accion_publicacion" value="eliminar">
                  <input type="hidden" name="post_id" value="<?= (int)$p['ID'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (($totalPublicacionesCMS ?? 0) > 0): ?>
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
        <small class="text-muted">
          Mostrando <?= count($publicacionesCMS) ?> de <?= (int)$totalPublicacionesCMS ?> publicaciones
          · Página <?= (int)$paginaPublicaciones ?> de <?= (int)$totalPaginasPublicaciones ?>
        </small>

        <?php if ($totalPaginasPublicaciones > 1): ?>
          <nav aria-label="Paginación de publicaciones">
            <ul class="pagination pagination-sm mb-0">
              <?php
                $paginaAnterior = max(1, $paginaPublicaciones - 1);
                $paginaSiguiente = min($totalPaginasPublicaciones, $paginaPublicaciones + 1);
                $queryPaginacion = [
                    'seccion' => 'comunicacion',
                    'pub_q' => $busqueda ?? '',
                    'pub_estado' => $estadoFiltro ?? ''
                ];
              ?>
              <li class="page-item <?= $paginaPublicaciones <= 1 ? 'disabled' : '' ?>">
                <a class="page-link" href="secciones.php?<?= pub_h(http_build_query($queryPaginacion + ['pub_pagina' => $paginaAnterior])) ?>#publicacionesAdmin">Anterior</a>
              </li>

              <?php
                $inicioPaginas = max(1, $paginaPublicaciones - 2);
                $finPaginas = min($totalPaginasPublicaciones, $paginaPublicaciones + 2);
                for ($numPagina = $inicioPaginas; $numPagina <= $finPaginas; $numPagina++):
              ?>
                <li class="page-item <?= $numPagina === $paginaPublicaciones ? 'active' : '' ?>">
                  <a class="page-link" href="secciones.php?<?= pub_h(http_build_query($queryPaginacion + ['pub_pagina' => $numPagina])) ?>#publicacionesAdmin"><?= $numPagina ?></a>
                </li>
              <?php endfor; ?>

              <li class="page-item <?= $paginaPublicaciones >= $totalPaginasPublicaciones ? 'disabled' : '' ?>">
                <a class="page-link" href="secciones.php?<?= pub_h(http_build_query($queryPaginacion + ['pub_pagina' => $paginaSiguiente])) ?>#publicacionesAdmin">Siguiente</a>
              </li>
            </ul>
          </nav>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
