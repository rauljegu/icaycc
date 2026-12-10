<?php
/**
 * CMS Publicaciones ICAyCC
 * Requiere $connect (MySQLi) definido por secciones.php.
 */
$raizProyecto = dirname(__DIR__, 4);

require_once dirname(__DIR__, 3) . '/includes/session_config.php';
require_once $raizProyecto . '/includes/storage.php';
if (!isset($connect) || !($connect instanceof mysqli)) {
    throw new RuntimeException('No está disponible la conexión MySQLi $connect.');
}
$connect->set_charset('utf8mb4');

if (!function_exists('pub_flash')) {
    function pub_flash(string $tipo, string $mensaje): void {
        $_SESSION['pub_flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }
}
if (!function_exists('pub_redirect')) {
    function pub_redirect(): never {
        header('Location: secciones.php?seccion=comunicacion#publicacionesAdmin');
        exit;
    }
}
if (!function_exists('pub_slug')) {
    function pub_slug(string $texto): string {
        $texto = mb_strtolower(trim($texto), 'UTF-8');
        $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto);
        $texto = preg_replace('/[^a-z0-9]+/', '-', (string)$texto);
        return trim($texto, '-') ?: 'elemento';
    }
}
if (!function_exists('pub_terminos')) {
    function pub_terminos(mysqli $db, string $taxonomy): array {
        $stmt = $db->prepare(
            "SELECT t.term_id, t.name, t.slug, tt.term_taxonomy_id
             FROM wp_terms t
             INNER JOIN wp_term_taxonomy tt ON tt.term_id=t.term_id
             WHERE tt.taxonomy=? ORDER BY t.name"
        );
        $stmt->bind_param('s', $taxonomy);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }
}
if (!function_exists('pub_guardar_termino')) {
    function pub_guardar_termino(mysqli $db, string $taxonomy, string $nombre, string $slug): int {
        $nombre = trim($nombre);
        $slug = pub_slug($slug !== '' ? $slug : $nombre);
        if ($nombre === '' || mb_strlen($nombre) > 200) {
            throw new RuntimeException('El nombre del término es obligatorio (máximo 200 caracteres).');
        }
        $stmt = $db->prepare(
            "SELECT t.term_id, tt.term_taxonomy_id FROM wp_terms t
             INNER JOIN wp_term_taxonomy tt ON tt.term_id=t.term_id
             WHERE tt.taxonomy=? AND (t.name=? OR t.slug=?) LIMIT 1"
        );
        $stmt->bind_param('sss', $taxonomy, $nombre, $slug);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($existe) return (int)$existe['term_taxonomy_id'];

        $stmt = $db->prepare("INSERT INTO wp_terms (name, slug, term_group) VALUES (?, ?, 0)");
        $stmt->bind_param('ss', $nombre, $slug);
        $stmt->execute();
        $termId = (int)$db->insert_id;
        $stmt->close();

        $descripcion = '';
        $parent = 0;
        $stmt = $db->prepare(
            "INSERT INTO wp_term_taxonomy (term_id, taxonomy, description, parent, count)
             VALUES (?, ?, ?, ?, 0)"
        );
        $stmt->bind_param('issi', $termId, $taxonomy, $descripcion, $parent);
        $stmt->execute();
        $ttId = (int)$db->insert_id;
        $stmt->close();
        return $ttId;
    }
}
if (!function_exists('pub_recalcular_conteos')) {
    function pub_recalcular_conteos(mysqli $db): void {
        $db->query(
            "UPDATE wp_term_taxonomy tt
             SET tt.count = (
                SELECT COUNT(*) FROM wp_term_relationships tr
                INNER JOIN wp_posts p ON p.ID=tr.object_id
                WHERE tr.term_taxonomy_id=tt.term_taxonomy_id
                  AND p.post_type='post' AND p.post_status='publish'
             )
             WHERE tt.taxonomy IN ('category','post_tag')"
        );
    }
}
if (!function_exists('pub_subir_imagen')) {
    function pub_subir_imagen(array $archivo, string $directorio, int $postId): ?int {
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Error al recibir la imagen. Código: ' . (int)$archivo['error']);
        }
        if (!is_uploaded_file($archivo['tmp_name']) || (int)$archivo['size'] <= 0 || (int)$archivo['size'] > 20*1024*1024) {
            throw new RuntimeException('La imagen no es válida o supera 20 MB.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($archivo['tmp_name']);
        $permitidos = [
            'image/jpeg'=>'jpg', 'image/png'=>'png',
            'image/webp'=>'webp', 'image/gif'=>'gif'
        ];
        if (!isset($permitidos[$mime])) throw new RuntimeException('Formato no permitido. Usa JPG, PNG, WEBP o GIF.');
        $extension = $permitidos[$mime];
        $year = date('Y');
        $month = date('m');
        $relDir = 'comunicacion/publicaciones/' . $year . '/' . $month;
        $destDir = icaycc_storage_path($relDir, true);
        if (!is_writable($destDir)) throw new RuntimeException('El directorio de publicaciones no tiene permisos de escritura.');
        $nombre = bin2hex(random_bytes(16)) . '.' . $extension;
        $destino = $destDir . DIRECTORY_SEPARATOR . $nombre;
        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen en el servidor.');
        }
        $dim = @getimagesize($destino);
        if (!$dim) {
            @unlink($destino);
            throw new RuntimeException('El archivo recibido no es una imagen válida.');
        }

        $rutaRelativa = $relDir . '/' . $nombre;
        $guid = 'https://www.atmosfera.unam.mx/' . $rutaRelativa;
        $titulo = pathinfo((string)($archivo['name'] ?? 'Imagen'), PATHINFO_FILENAME);
        $fecha = date('Y-m-d H:i:s');
        $tipo = 'attachment';
        $estado = 'inherit';
        $contenido = '';
        $excerpt = '';
        $slug = pub_slug($titulo) . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
        $mimePost = $mime;
        $stmt = $GLOBALS['connect']->prepare(
            "INSERT INTO wp_posts
             (post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt,
              post_status, comment_status, ping_status, post_name, to_ping, pinged,
              post_modified, post_modified_gmt, post_content_filtered, post_parent,
              guid, menu_order, post_type, post_mime_type, comment_count)
             VALUES (1, ?, ?, ?, ?, ?, ?, 'closed', 'closed', ?, '', '', ?, ?, '', ?, ?, 0, ?, ?, 0)"
        );
        $stmt->bind_param('sssssssssisss', $fecha, $fecha, $contenido, $titulo, $excerpt,
            $estado, $slug, $fecha, $fecha, $postId, $guid, $tipo, $mimePost);
        $stmt->execute();
        $attachmentId = (int)$GLOBALS['connect']->insert_id;
        $stmt->close();

        $metaFile = $rutaRelativa;
        $metadata = serialize([
            'width'=>(int)$dim[0], 'height'=>(int)$dim[1],
            'file'=>$rutaRelativa, 'sizes'=>[], 'image_meta'=>[]
        ]);
        $stmt = $GLOBALS['connect']->prepare("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, '_wp_attached_file', ?), (?, '_wp_attachment_metadata', ?)");
        $stmt->bind_param('isis', $attachmentId, $metaFile, $attachmentId, $metadata);
        $stmt->execute();
        $stmt->close();
        return $attachmentId;
    }
}

if (empty($_SESSION['csrf_publicaciones'])) {
    $_SESSION['csrf_publicaciones'] = bin2hex(random_bytes(32));
}
// Identificar operaciones propias de Publicaciones
$esPostPublicaciones = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['accion_publicacion'])
);

// Validar sesión y permisos para administrar Publicaciones
if ($esPostPublicaciones) {

    require_once dirname(__DIR__, 3) . '/includes/functions.php';

    if (!isset($chss) || !($chss instanceof Login)) {
        $chss = new Login();
    }

    // Validar sesión
    if (!$chss->SessionCheck()) {
        header('Location: /admin/includes/logout.php');
        exit;
    }

    // Publicaciones pertenece al área de Comunicación
    if (!$chss->CanAccessArea('COMUNICACION', 'puede_ver')) {
        http_response_code(403);
        exit('No tienes autorización para administrar las publicaciones.');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_publicacion'])) {
    $token = (string)($_POST['csrf_publicaciones'] ?? '');
    if (empty($_SESSION['csrf_publicaciones']) || !hash_equals($_SESSION['csrf_publicaciones'], $token)) {
        pub_flash('danger', 'La sesión del formulario expiró. Recarga la página.');
        pub_redirect();
    }

    try {
        $accion = (string)$_POST['accion_publicacion'];

        // Solo se eliminan publicaciones creadas desde este CMS o posteriores al volcado original.
        // Los adjuntos se conservan para proteger imágenes históricas y compartidas.
        if ($accion === 'eliminar') {
            $idEliminar = (int)($_POST['post_id'] ?? 0);
            if ($idEliminar <= 0) {
                throw new RuntimeException('Identificador de publicación no válido.');
            }

            $stmt = $connect->prepare(
                "SELECT ID FROM wp_posts
                 WHERE ID=? AND post_type='post'
                   AND (
                     ID >= 31060 OR EXISTS (
                       SELECT 1 FROM wp_postmeta
                       WHERE post_id=wp_posts.ID
                         AND meta_key='_icaycc_cms_created'
                         AND meta_value='1'
                     )
                   )
                 LIMIT 1"
            );
            $stmt->bind_param('i', $idEliminar);
            $stmt->execute();
            $permitida = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$permitida) {
                throw new RuntimeException('Por seguridad, solo se pueden eliminar publicaciones creadas desde este administrador. Las publicaciones históricas se conservan.');
            }

            $connect->begin_transaction();

            $stmt = $connect->prepare("DELETE FROM wp_term_relationships WHERE object_id=?");
            $stmt->bind_param('i', $idEliminar);
            $stmt->execute();
            $stmt->close();

            $stmt = $connect->prepare("DELETE FROM wp_postmeta WHERE post_id=?");
            $stmt->bind_param('i', $idEliminar);
            $stmt->execute();
            $stmt->close();

            $stmt = $connect->prepare("DELETE FROM wp_posts WHERE ID=? AND post_type='post'");
            $stmt->bind_param('i', $idEliminar);
            $stmt->execute();
            $stmt->close();

            $connect->commit();
            pub_recalcular_conteos($connect);
            pub_flash('success', 'La publicación se eliminó. Los archivos de imagen se conservaron en la biblioteca.');
            pub_redirect();
        }

        if ($accion === 'termino') {
            $tax = (string)($_POST['taxonomia'] ?? '');
            if (!in_array($tax, ['category','post_tag'], true)) throw new RuntimeException('Taxonomía no válida.');
            pub_guardar_termino($connect, $tax, (string)($_POST['nombre_termino'] ?? ''), (string)($_POST['slug_termino'] ?? ''));
            pub_flash('success', 'Término agregado. Ya está disponible para asignarlo a publicaciones.');
            pub_redirect();
        }

        if (!in_array($accion, ['nuevo','guardar'], true)) throw new RuntimeException('Acción no reconocida.');
        $id = (int)($_POST['post_id'] ?? 0);
        $titulo = trim((string)($_POST['post_title'] ?? ''));
        $contenido = (string)($_POST['post_content'] ?? '');
        $resumen = trim((string)($_POST['post_excerpt'] ?? ''));
        $fechaInput = trim((string)($_POST['post_date'] ?? date('Y-m-d\TH:i')));
        $estado = (string)($_POST['post_status'] ?? 'draft');
        if ($titulo === '' || mb_strlen($titulo) > 255) throw new RuntimeException('El título es obligatorio (máximo 255 caracteres).');
        if (!in_array($estado, ['draft','publish','private'], true)) throw new RuntimeException('Estado no válido.');
        $fecha = date('Y-m-d H:i:s', strtotime($fechaInput) ?: time());
        $fechaGmt = gmdate('Y-m-d H:i:s', strtotime($fechaInput) ?: time());
        $slug = pub_slug((string)($_POST['post_name'] ?? $titulo));
        $categorias = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['categorias'] ?? [])))));
        $etiquetas = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['etiquetas'] ?? [])))));
        $imagenExistente = (int)($_POST['imagen_existente'] ?? 0);

        $connect->begin_transaction();
        if ($accion === 'nuevo') {
            $tipo = 'post';
            $comentarios = 'closed';
            $ping = 'closed';
            $stmt = $connect->prepare(
                "INSERT INTO wp_posts
                 (post_author, post_date, post_date_gmt, post_content, post_title, post_excerpt,
                  post_status, comment_status, ping_status, post_name, to_ping, pinged,
                  post_modified, post_modified_gmt, post_content_filtered, post_parent,
                  guid, menu_order, post_type, post_mime_type, comment_count)
                 VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', '', ?, ?, '', 0, '', 0, ?, '', 0)"
            );
            $stmt->bind_param('ssssssssssss', $fecha, $fechaGmt, $contenido, $titulo, $resumen,
                $estado, $comentarios, $ping, $slug, $fecha, $fechaGmt, $tipo);
            $stmt->execute();
            $id = (int)$connect->insert_id;
            $stmt->close();

            $metaMarca = '_icaycc_cms_created';
            $marca = '1';
            $stmt = $connect->prepare(
                "INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, ?, ?)"
            );
            $stmt->bind_param('iss', $id, $metaMarca, $marca);
            $stmt->execute();
            $stmt->close();
        } else {
            if ($id <= 0) throw new RuntimeException('Identificador de publicación no válido.');
            $stmt = $connect->prepare(
                "UPDATE wp_posts SET post_title=?, post_content=?, post_excerpt=?, post_date=?,
                 post_date_gmt=?, post_status=?, post_name=?, post_modified=NOW(), post_modified_gmt=UTC_TIMESTAMP()
                 WHERE ID=? AND post_type='post'"
            );
            $stmt->bind_param('sssssssi', $titulo, $contenido, $resumen, $fecha, $fechaGmt, $estado, $slug, $id);
            $stmt->execute();
            if ($stmt->affected_rows === 0) {
                $check = $connect->prepare("SELECT ID FROM wp_posts WHERE ID=? AND post_type='post'");
                $check->bind_param('i', $id); $check->execute();
                $ok = $check->get_result()->num_rows > 0; $check->close();
                if (!$ok) throw new RuntimeException('La publicación no existe.');
            }
            $stmt->close();
        }

        $stmt = $connect->prepare("DELETE tr FROM wp_term_relationships tr INNER JOIN wp_term_taxonomy tt ON tt.term_taxonomy_id=tr.term_taxonomy_id WHERE tr.object_id=? AND tt.taxonomy IN ('category','post_tag')");
        $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();

        foreach ([['category',$categorias],['post_tag',$etiquetas]] as [$tax,$ids]) {
            foreach ($ids as $ttId) {
                $valid = $connect->prepare("SELECT term_taxonomy_id FROM wp_term_taxonomy WHERE term_taxonomy_id=? AND taxonomy=?");
                $valid->bind_param('is', $ttId, $tax); $valid->execute();
                $exists = $valid->get_result()->num_rows > 0; $valid->close();
                if ($exists) {
                    $rel = $connect->prepare("INSERT INTO wp_term_relationships (object_id, term_taxonomy_id, term_order) VALUES (?, ?, 0)");
                    $rel->bind_param('ii', $id, $ttId); $rel->execute(); $rel->close();
                }
            }
        }

        if ($imagenExistente > 0) {
            $check = $connect->prepare("SELECT ID FROM wp_posts WHERE ID=? AND post_type='attachment' AND post_mime_type LIKE 'image/%'");
            $check->bind_param('i', $imagenExistente); $check->execute();
            if (!$check->get_result()->num_rows) throw new RuntimeException('La imagen seleccionada no es válida.');
            $check->close();
            $meta = (string)$imagenExistente;
            $stmt = $connect->prepare("DELETE FROM wp_postmeta WHERE post_id=? AND meta_key='_thumbnail_id'");
            $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
            $stmt = $connect->prepare("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, '_thumbnail_id', ?)");
            $stmt->bind_param('is', $id, $meta); $stmt->execute(); $stmt->close();
        }

        $connect->commit();

        // La subida se procesa después de guardar el post para poder asignar post_parent.
        if (!empty($_FILES['imagen_nueva']) && ($_FILES['imagen_nueva']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $year = date('Y'); $month = date('m');
            $dir = icaycc_storage_path('comunicacion/publicaciones/' . $year . '/' . $month, true);
            $attachmentId = pub_subir_imagen($_FILES['imagen_nueva'], $dir, $id);
            if ($attachmentId) {
                $meta = (string)$attachmentId;
                $stmt = $connect->prepare("DELETE FROM wp_postmeta WHERE post_id=? AND meta_key='_thumbnail_id'");
                $stmt->bind_param('i', $id); $stmt->execute(); $stmt->close();
                $stmt = $connect->prepare("INSERT INTO wp_postmeta (post_id, meta_key, meta_value) VALUES (?, '_thumbnail_id', ?)");
                $stmt->bind_param('is', $id, $meta); $stmt->execute(); $stmt->close();
            }
        }
        pub_recalcular_conteos($connect);
        pub_flash('success', $accion === 'nuevo' ? 'Publicación creada correctamente.' : 'Publicación actualizada correctamente.');
    } catch (Throwable $e) {
        try { $connect->rollback(); } catch (Throwable $ignorado) {}
        pub_flash('danger', 'No se pudo guardar la publicación: ' . $e->getMessage());
    }
    pub_redirect();
}

// Filtros y paginación del listado
$busqueda = trim((string)($_GET['pub_q'] ?? ''));
$estadoFiltro = (string)($_GET['pub_estado'] ?? '');
$publicacionesPorPagina = 15;
$paginaPublicaciones = max(1, (int)($_GET['pub_pagina'] ?? 1));

$where = " FROM wp_posts p WHERE p.post_type='post'";
$params = [];
$types = '';

if ($busqueda !== '') {
    $where .= " AND (p.post_title LIKE ? OR p.post_content LIKE ? OR p.post_excerpt LIKE ?)";
    $like = '%' . $busqueda . '%';
    $params = [$like, $like, $like];
    $types = 'sss';
}
if (in_array($estadoFiltro, ['publish','draft','private','pending','trash'], true)) {
    $where .= " AND p.post_status=?";
    $params[] = $estadoFiltro;
    $types .= 's';
}

$stmt = $connect->prepare("SELECT COUNT(*) AS total" . $where);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$totalPublicacionesCMS = (int)$stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$totalPaginasPublicaciones = max(1, (int)ceil($totalPublicacionesCMS / $publicacionesPorPagina));
$paginaPublicaciones = min($paginaPublicaciones, $totalPaginasPublicaciones);
$offsetPublicaciones = ($paginaPublicaciones - 1) * $publicacionesPorPagina;

$sql = "SELECT p.ID,p.post_title,p.post_excerpt,p.post_date,p.post_status,p.post_name,
        (SELECT a.guid FROM wp_postmeta pm INNER JOIN wp_posts a ON a.ID=CAST(pm.meta_value AS UNSIGNED)
         WHERE pm.post_id=p.ID AND pm.meta_key='_thumbnail_id' AND a.post_type='attachment' LIMIT 1) AS imagen,
        (EXISTS(
            SELECT 1 FROM wp_postmeta marca
            WHERE marca.post_id=p.ID
              AND marca.meta_key='_icaycc_cms_created'
              AND marca.meta_value='1'
        ) OR p.ID >= 31060) AS creada_cms
        " . $where . " ORDER BY p.post_date DESC LIMIT ? OFFSET ?";

$paramsListado = $params;
$typesListado = $types . 'ii';
$paramsListado[] = $publicacionesPorPagina;
$paramsListado[] = $offsetPublicaciones;

$stmt = $connect->prepare($sql);
$stmt->bind_param($typesListado, ...$paramsListado);
$stmt->execute();
$publicacionesCMS = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$categoriasCMS = pub_terminos($connect, 'category');
$etiquetasCMS = pub_terminos($connect, 'post_tag');
$imagenesCMS = $connect->query(
    "SELECT ID,post_title,guid,post_date FROM wp_posts
     WHERE post_type='attachment' AND post_mime_type LIKE 'image/%'
     ORDER BY post_date DESC LIMIT 250"
)->fetch_all(MYSQLI_ASSOC);
$edicionCMS = null;
$editarId = filter_input(INPUT_GET, 'editar_publicacion', FILTER_VALIDATE_INT);
if ($editarId) {
    $stmt = $connect->prepare("SELECT * FROM wp_posts WHERE ID=? AND post_type='post' LIMIT 1");
    $stmt->bind_param('i', $editarId); $stmt->execute();
    $edicionCMS = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if ($edicionCMS) {
        $stmt = $connect->prepare("SELECT term_taxonomy_id FROM wp_term_relationships WHERE object_id=?");
        $stmt->bind_param('i', $editarId); $stmt->execute();
        $relaciones = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        $edicionCMS['pub_categorias'] = []; $edicionCMS['pub_etiquetas'] = [];
        $catsIds = array_column($categoriasCMS, 'term_taxonomy_id');
        $tagsIds = array_column($etiquetasCMS, 'term_taxonomy_id');
        foreach ($relaciones as $rel) {
            $tt = (int)$rel['term_taxonomy_id'];
            if (in_array($tt, $catsIds, true)) $edicionCMS['pub_categorias'][] = $tt;
            if (in_array($tt, $tagsIds, true)) $edicionCMS['pub_etiquetas'][] = $tt;
        }
        $stmt = $connect->prepare("SELECT meta_value FROM wp_postmeta WHERE post_id=? AND meta_key='_thumbnail_id' LIMIT 1");
        $stmt->bind_param('i', $editarId); $stmt->execute();
        $thumb = $stmt->get_result()->fetch_assoc(); $stmt->close();
        $edicionCMS['pub_thumbnail'] = (int)($thumb['meta_value'] ?? 0);
    }
}
