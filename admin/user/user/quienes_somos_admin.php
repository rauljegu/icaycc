
<?php
/*
 * quienes_somos_admin.php
 * Se incluye dentro del panel cms-quienes-somos.
 * Requiere que secciones.php ya haya definido $connect.
 */

$mensajeQuienes = '';
$errorQuienes = '';
// Generar token CSRF para Quiénes somos
if (empty($_SESSION['csrf_quienes_somos'])) {
    $_SESSION['csrf_quienes_somos'] = bin2hex(random_bytes(32));
}
$puedeEditar = isset($puedeEditarQuienesSomos)
    && $puedeEditarQuienesSomos;

$clavesPermitidas = [
    'historia',
    'mision',
    'vision',
    'objetivos'
];

// ==========================================
// GUARDAR CONTENIDO
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['guardar_quienes_somos'])
) {

    if (!$puedeEditar) {
        http_response_code(403);
        exit('No tienes permiso para modificar estos contenidos.');
    }
	$token = (string)($_POST['csrf_quienes_somos'] ?? '');

	if (
		empty($_SESSION['csrf_quienes_somos']) ||
		!hash_equals($_SESSION['csrf_quienes_somos'], $token)
	) {
		http_response_code(403);
		$errorQuienes = 'La solicitud no es válida o el formulario expiró. Recarga la página.';
		} else {

        $clave = $_POST['clave'] ?? '';

    if (!in_array($clave, $clavesPermitidas, true)) {
        $errorQuienes = 'El contenido seleccionado no es válido.';
    } else {

        $titulo = trim($_POST['titulo'] ?? '');
        $contenido = trim($_POST['contenido'] ?? '');
        $textoAlternativo = trim($_POST['texto_alternativo'] ?? '');

        // Directorio físico de imágenes públicas
        $directorioImagenes = '/var/www/icaycc/html/quienes/img/';

        // Ruta que utilizará la página pública
        $imagen = '';

        // Recuperar imagen actual para conservarla si no se carga otra
        $consultaActual = $connect->prepare(
            "SELECT imagen
             FROM cms_contenidos
             WHERE seccion = 'quienes-somos'
               AND clave = ?"
        );

        if (!$consultaActual) {
            $errorQuienes = 'Error al consultar la imagen actual.';
        } else {

            $consultaActual->bind_param('s', $clave);
            $consultaActual->execute();
            $consultaActual->bind_result($imagenActual);
            $consultaActual->fetch();
            $consultaActual->close();

            $imagen = $imagenActual ?? '';

            if ($titulo === '') {
                $errorQuienes = 'El título no puede quedar vacío.';
            }

            // ==========================================
            // PROCESAR NUEVA IMAGEN
            // ==========================================

            $archivoNuevo = null;

            if (
                $errorQuienes === '' &&
                in_array($clave, ['mision', 'vision'], true) &&
                isset($_FILES['imagen_archivo']) &&
                $_FILES['imagen_archivo']['error'] !== UPLOAD_ERR_NO_FILE
            ) {

                $archivo = $_FILES['imagen_archivo'];

                if ($archivo['error'] !== UPLOAD_ERR_OK) {
                    $errorQuienes = 'Ocurrió un error durante la carga de la imagen.';

                } elseif ($archivo['size'] > 5 * 1024 * 1024) {
                    $errorQuienes = 'La imagen no debe superar los 5 MB.';

                } else {

                    // Validar el tipo MIME real del archivo
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime = $finfo->file($archivo['tmp_name']);

                    $formatosPermitidos = [
                        'image/jpeg' => 'jpg',
                        'image/png'  => 'png',
                        'image/webp' => 'webp'
                    ];

                    if (!isset($formatosPermitidos[$mime])) {
                        $errorQuienes = 'Formato no permitido. Utiliza JPG, PNG o WebP.';

                    } elseif (getimagesize($archivo['tmp_name']) === false) {
                        $errorQuienes = 'El archivo seleccionado no es una imagen válida.';

                    } elseif (
                        !is_dir($directorioImagenes) ||
                        !is_writable($directorioImagenes)
                    ) {
                        $errorQuienes = 'El directorio de imágenes no existe o no tiene permisos de escritura.';

                    } else {

                        // Generar nombre de archivo
                        $extension = $formatosPermitidos[$mime];

                        $nombreArchivo = $clave . '.' . $extension;

                        $destino = $directorioImagenes . $nombreArchivo;

                        if (move_uploaded_file($archivo['tmp_name'], $destino)) {

                            $archivoNuevo = $destino;

                            // Ruta relativa utilizada por la página pública
                            $imagen = 'img/' . $nombreArchivo;

                        } else {
                            $errorQuienes = 'No fue posible guardar la imagen en el servidor.';
                        }
                    }
                }
            }

            // ==========================================
            // ACTUALIZAR BASE DE DATOS
            // ==========================================

            if ($errorQuienes === '') {

                $sql = "UPDATE cms_contenidos
                        SET titulo = ?,
                            contenido = ?,
                            imagen = ?,
                            texto_alternativo = ?
                        WHERE seccion = 'quienes-somos'
                          AND clave = ?";

                $stmt = $connect->prepare($sql);

                if ($stmt) {

                    $stmt->bind_param(
                        'sssss',
                        $titulo,
                        $contenido,
                        $imagen,
                        $textoAlternativo,
                        $clave
                    );

                    if ($stmt->execute()) {

                        $mensajeQuienes = 'Los cambios se guardaron correctamente.';

                    } else {

                        $errorQuienes = 'No fue posible guardar los cambios: '
                                      . $stmt->error;

                        // Si falla la BD, retirar únicamente el archivo nuevo
                        if ($archivoNuevo !== null && is_file($archivoNuevo)) {
                            unlink($archivoNuevo);
                        }
                    }

                    $stmt->close();

                } else {

                    $errorQuienes = 'No fue posible preparar la consulta: '
                                  . $connect->error;

                    if ($archivoNuevo !== null && is_file($archivoNuevo)) {
                        unlink($archivoNuevo);
                    }
                }
            }
        }
    }
    } // Cierra el else de validación CSRF
} // Cierra el if del POST

// ==========================================
// CONSULTAR CONTENIDOS
// ==========================================

$contenidosQuienes = [];

$sql = "SELECT id_contenido, clave, titulo, contenido,
               imagen, texto_alternativo, orden
        FROM cms_contenidos
        WHERE seccion = 'quienes-somos'
          AND activo = 1
        ORDER BY orden ASC";

$resultadoQuienes = $connect->query($sql);

if ($resultadoQuienes) {
    while ($fila = $resultadoQuienes->fetch_assoc()) {
        $contenidosQuienes[$fila['clave']] = $fila;
    }
}

function hQuienes($valor): string
{
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}
?>

<div class="card shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap justify-content-between
                    align-items-center mb-4">

            <div>
                <h2 class="h5 mb-1">Contenidos institucionales</h2>
                <p class="text-secondary mb-0">
                    Consulta la información que aparece en la página pública.
                </p>
            </div>

        </div>

        <?php if ($mensajeQuienes !== ''): ?>

            <div class="alert alert-success alert-dismissible fade show">
                <?= hQuienes($mensajeQuienes) ?>

                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>

        <?php endif; ?>

        <?php if ($errorQuienes !== ''): ?>

            <div class="alert alert-danger">
                <?= hQuienes($errorQuienes) ?>
            </div>

        <?php endif; ?>

        <?php
        $etiquetasQuienes = [
            'historia' => 'Historia',
            'mision' => 'Misión',
            'vision' => 'Visión',
            'objetivos' => 'Objetivos'
        ];
        ?>

        <div class="accordion" id="acordeonQuienesSomos">

            <?php foreach ($etiquetasQuienes as $clave => $etiqueta): ?>

                <?php
                $item = $contenidosQuienes[$clave] ?? null;
                ?>

                <div class="accordion-item">

                    <h3 class="accordion-header"
                        id="heading-<?= hQuienes($clave) ?>">

                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#contenido-<?= hQuienes($clave) ?>">

                            <?= hQuienes($etiqueta) ?>

                        </button>

                    </h3>

                    <div id="contenido-<?= hQuienes($clave) ?>"
                         class="accordion-collapse collapse"
                         data-bs-parent="#acordeonQuienesSomos">

                        <div class="accordion-body">

                            <?php if (!$item): ?>

                                <div class="alert alert-warning">
                                    No existe el registro de
                                    <?= hQuienes($etiqueta) ?> en
                                    cms_contenidos.
                                </div>

                            <?php else: ?>

                                <form method="POST"
                                      enctype="multipart/form-data"
                                      action="<?= hQuienes($_SERVER['PHP_SELF']) ?>?seccion=quienes-somos">

                                    <input type="hidden"
                                           name="guardar_quienes_somos"
                                           value="1">
									<input type="hidden"
										   name="csrf_quienes_somos"
										   value="<?= hQuienes($_SESSION['csrf_quienes_somos'] ?? '') ?>">
                                    <input type="hidden"
                                           name="clave"
                                           value="<?= hQuienes($clave) ?>">

                                    <!-- TÍTULO -->

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Título
                                        </label>

                                        <input type="text"
                                               name="titulo"
                                               class="form-control"
                                               maxlength="150"
                                               required
                                               value="<?= hQuienes($item['titulo']) ?>"
                                               <?= !$puedeEditar ? 'readonly' : '' ?>>

                                    </div>

                                    <!-- CONTENIDO -->

                                    <div class="mb-3">

                                        <label class="form-label">
                                            Contenido
                                        </label>

                                        <textarea name="contenido"
                                                  class="form-control"
                                                  rows="7"
                                                  <?= !$puedeEditar ? 'readonly' : '' ?>><?= hQuienes($item['contenido']) ?></textarea>

                                    </div>

                                    <!-- IMÁGENES DE MISIÓN Y VISIÓN -->

                                    <?php if (in_array($clave, ['mision', 'vision'], true)): ?>

                                        <div class="mb-3">

                                            <label class="form-label">
                                                Imagen actual
                                            </label>

                                            <?php if (!empty($item['imagen'])): ?>

                                                <div class="mb-3">

                                                    <img
                                                        id="preview-imagen-<?= hQuienes($clave) ?>"
                                                        src="/quienes/<?= hQuienes(ltrim($item['imagen'], '/')) ?>"
                                                        alt="<?= hQuienes($item['texto_alternativo']) ?>"
                                                        class="img-thumbnail"
                                                        style="max-width: 280px; max-height: 180px;">

                                                </div>

                                            <?php endif; ?>

                                        </div>

                                        <?php if ($puedeEditar): ?>

                                            <div class="mb-3">

                                                <label class="form-label">
                                                    Seleccionar nueva imagen
                                                </label>

                                                <input
                                                    type="file"
                                                    name="imagen_archivo"
                                                    id="archivo-imagen-<?= hQuienes($clave) ?>"
                                                    class="form-control"
                                                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                                                <div class="form-text">
                                                    Formatos permitidos: JPG, PNG y WebP. Tamaño máximo: 5 MB.
                                                    Si no seleccionas una imagen, se conservará la actual.
                                                </div>

                                            </div>

                                            <div class="mb-3">

                                                <label class="form-label">
                                                    Texto alternativo de la imagen
                                                </label>

                                                <input
                                                    type="text"
                                                    name="texto_alternativo"
                                                    class="form-control"
                                                    maxlength="255"
                                                    value="<?= hQuienes($item['texto_alternativo']) ?>">

                                            </div>

                                        <?php else: ?>

                                            <input type="hidden"
                                                   name="texto_alternativo"
                                                   value="<?= hQuienes($item['texto_alternativo']) ?>">

                                        <?php endif; ?>

                                    <?php else: ?>

                                        <input type="hidden"
                                               name="imagen"
                                               value="<?= hQuienes($item['imagen']) ?>">

                                        <input type="hidden"
                                               name="texto_alternativo"
                                               value="<?= hQuienes($item['texto_alternativo']) ?>">

                                    <?php endif; ?>

                                    <!-- BOTÓN GUARDAR -->

                                    <?php if ($puedeEditar): ?>

                                        <div class="text-end">

                                            <button type="submit"
                                                    class="btn btn-primary">

                                                <i class="fa-solid fa-floppy-disk me-1"></i>
                                                Guardar <?= hQuienes($etiqueta) ?>

                                            </button>

                                        </div>

                                    <?php endif; ?>

                                </form>

                            <?php endif; ?>

                        </div>
                    </div>
                </div>

            <?php endforeach; ?>

        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    ['mision', 'vision'].forEach(function (clave) {

        const input = document.getElementById(
            'archivo-imagen-' + clave
        );

        const preview = document.getElementById(
            'preview-imagen-' + clave
        );

        if (!input) return;

        input.addEventListener('change', function () {

            const archivo = this.files[0];

            if (!archivo) return;

            if (preview) {

                preview.src = URL.createObjectURL(archivo);

            } else {

                const nuevaImagen = document.createElement('img');

                nuevaImagen.id = 'preview-imagen-' + clave;
                nuevaImagen.className = 'img-thumbnail mt-2';
                nuevaImagen.style.maxWidth = '280px';
                nuevaImagen.style.maxHeight = '180px';
                nuevaImagen.src = URL.createObjectURL(archivo);

                input.parentElement.appendChild(nuevaImagen);
            }

        });

    });

});
</script>
