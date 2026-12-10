<?php
/* ==========================================
   ADMINISTRADOR: INFORMACIÓN ACADÉMICA
   ========================================== */

if (session_status() === PHP_SESSION_NONE) {
   require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

if (!isset($_SESSION['csrf_academica_info'])) {
    $_SESSION['csrf_academica_info'] = bin2hex(random_bytes(32));
}

// ==========================================
// CONSULTAR SECRETARÍA ACADÉMICA
// ==========================================

$sqlAcademica = "SELECT
                    id_secretarias,
                    nombre,
                    descripcion,
                    imagen
                 FROM secretarias
                 WHERE nombre = 'Académica'
                   AND activo = 1
                 LIMIT 1";

$resultadoAcademica = $connect->query($sqlAcademica);

$datosAcademica = $resultadoAcademica
    ? $resultadoAcademica->fetch_assoc()
    : null;

function hAcademicaInfo($valor): string
{
    return htmlspecialchars(
        (string)($valor ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

$imagenPublica = '/secretarias/img/academica.jpg';

$mensajeAcademica = $_GET['academica_info'] ?? '';

?>

<div class="card shadow-sm mb-4">

    <div class="card-header bg-light">
        <h2 class="h5 mb-0">
            Información institucional
        </h2>
    </div>

    <div class="card-body">

        <?php if (!$datosAcademica): ?>

            <div class="alert alert-danger">
                No se encontró el registro activo de Secretaría Académica.
            </div>

        <?php else: ?>

            <?php
            $mensajes = [
                'guardado' => [
                    'success',
                    'La información se actualizó correctamente.'
                ],
                'descripcion_vacia' => [
                    'warning',
                    'La descripción no puede quedar vacía.'
                ],
                'error_token' => [
                    'danger',
                    'La sesión del formulario expiró. Recarga la página.'
                ],
                'error_secretaria' => [
                    'danger',
                    'No se encontró la Secretaría Académica.'
                ],
                'error_carga' => [
                    'danger',
                    'Ocurrió un error al recibir la imagen.'
                ],
                'imagen_grande' => [
                    'warning',
                    'La imagen supera el límite de 5 MB.'
                ],
                'formato_imagen' => [
                    'warning',
                    'La imagen debe estar en formato JPG o JPEG.'
                ],
                'error_directorio' => [
                    'danger',
                    'La carpeta de imágenes no existe o no tiene permisos de escritura.'
                ],
                'error_guardar_imagen' => [
                    'danger',
                    'No fue posible reemplazar la imagen.'
                ],
                'error_bd' => [
                    'danger',
                    'No fue posible actualizar la información en la base de datos.'
                ],
                'error_conexion' => [
                    'danger',
                    'No se pudo establecer la conexión con la base de datos.'
                ]
            ];

            if (isset($mensajes[$mensajeAcademica])):
                [$tipoMensaje, $textoMensaje] = $mensajes[$mensajeAcademica];
            ?>

                <div class="alert alert-<?= $tipoMensaje ?> alert-dismissible fade show">
                    <?= hAcademicaInfo($textoMensaje) ?>
                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="alert"
                            aria-label="Cerrar">
                    </button>
                </div>

            <?php endif; ?>

            <form method="POST"
                  enctype="multipart/form-data"
                  action="secciones.php?seccion=secretaria-academica">

                <input type="hidden"
                       name="accion_academica"
                       value="guardar_informacion">

                <input type="hidden"
                       name="csrf_academica_info"
                       value="<?= hAcademicaInfo($_SESSION['csrf_academica_info']) ?>">

                <!-- DESCRIPCIÓN -->

                <div class="mb-4">

                    <label for="descripcionAcademica"
                           class="form-label fw-semibold">
                        Descripción de la Secretaría Académica
                    </label>

                    <textarea
                        class="form-control"
                        id="descripcionAcademica"
                        name="descripcion"
                        rows="6"
                        required
                    ><?= hAcademicaInfo($datosAcademica['descripcion']) ?></textarea>

                </div>

                <!-- IMAGEN -->

                <div class="mb-4">

                    <label class="form-label fw-semibold">
                        Imagen institucional
                    </label>

                    <div class="mb-3">

                       <?php
							$raizSitio = dirname(__DIR__, 4);
							$archivoImagen = $raizSitio . '/secretarias/img/academica.jpg';

							$versionImagen = is_file($archivoImagen)
								? filemtime($archivoImagen)
								: time();
							?>

							<img
								src="<?= $imagenPublica ?>?v=<?= $versionImagen ?>"
								id="previewAcademica"
								class="img-fluid rounded border"
								style="max-width: 350px; max-height: 250px; object-fit: contain;"
								alt="Imagen actual de Secretaría Académica"
                    </div>

                    <input
                        type="file"
                        class="form-control"
                        id="imagenAcademica"
                        name="imagen"
                        accept=".jpg,.jpeg,image/jpeg"
                    >

                    <div class="form-text">
                        Selecciona una imagen JPG o JPEG, máximo 5 MB.
                        La nueva imagen reemplazará a la anterior.
                    </div>

                </div>

                <div class="d-flex justify-content-end">

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        Guardar información
                    </button>

                </div>

            </form>

        <?php endif; ?>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const input = document.getElementById('imagenAcademica');
    const preview = document.getElementById('previewAcademica');

    if (!input || !preview) return;

    input.addEventListener('change', function () {

        const archivo = this.files[0];

        if (!archivo) return;

        if (archivo.type !== 'image/jpeg') {
            alert('Selecciona una imagen JPG o JPEG.');
            this.value = '';
            return;
        }

        preview.src = URL.createObjectURL(archivo);

    });

});
</script>
