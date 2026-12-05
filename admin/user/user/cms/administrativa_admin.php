<?php
$idAdministrativa = 2;

$stmtAdministrativa = $connect->prepare("
    SELECT descripcion, imagen
    FROM secretarias
    WHERE id_secretarias = ?
      AND activo = 1
    LIMIT 1
");
$stmtAdministrativa->bind_param('i', $idAdministrativa);
$stmtAdministrativa->execute();

$datosAdministrativa = $stmtAdministrativa->get_result()->fetch_assoc() ?: [];

$descripcionAdministrativa = $datosAdministrativa['descripcion'] ?? '';
$imagenAdministrativa = basename($datosAdministrativa['imagen'] ?? '');

$rutaImagenAdministrativa = dirname(__DIR__, 4) . '/secretarias/img/' . $imagenAdministrativa;

$urlImagenAdministrativa = $imagenAdministrativa !== '' && is_file($rutaImagenAdministrativa)
    ? '/secretarias/img/' . rawurlencode($imagenAdministrativa)
    : '/assets/img/avatar.png';

$estadoAdministrativa = $_GET['estado_administrativa'] ?? '';

$mensajesAdministrativa = [
    'descripcion_ok'  => ['success', 'Descripción actualizada correctamente.'],
    'imagen_ok'       => ['success', 'Fotografía actualizada correctamente.'],
    'imagen_error'    => ['danger', 'No se recibió correctamente la fotografía o supera los 5 MB.'],
    'formato_error'   => ['danger', 'Formato no permitido. Utiliza JPG, PNG o WEBP.'],
    'directorio_error'=> ['danger', 'El directorio de imágenes no existe o no permite escritura.'],
    'guardar_error'   => ['danger', 'No fue posible guardar la fotografía.'],
    'bd_error'        => ['danger', 'No fue posible actualizar el registro.'],
    'csrf_error'      => ['danger', 'La sesión del formulario expiró. Recarga la página.'],
    'error'           => ['danger', 'Ocurrió un error al procesar la solicitud.']
];
?>

<?php if (isset($mensajesAdministrativa[$estadoAdministrativa])): ?>
    <div class="alert alert-<?= $mensajesAdministrativa[$estadoAdministrativa][0] ?> alert-dismissible fade show">
        <?= htmlspecialchars($mensajesAdministrativa[$estadoAdministrativa][1], ENT_QUOTES, 'UTF-8') ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="fa-solid fa-align-left me-2"></i>
        Descripción de la Secretaría Administrativa
    </div>

    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="accion_administrativa" value="descripcion">
            <input type="hidden" name="csrf_administrativa"
                   value="<?= htmlspecialchars($_SESSION['csrf_administrativa'], ENT_QUOTES, 'UTF-8') ?>">

            <label for="descripcion_administrativa" class="form-label">
                Descripción institucional
            </label>

            <textarea
                name="descripcion_administrativa"
                id="descripcion_administrativa"
                class="form-control mb-3"
                rows="6"
                required
            ><?= htmlspecialchars($descripcionAdministrativa, ENT_QUOTES, 'UTF-8') ?></textarea>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-save me-1"></i>
                Guardar descripción
            </button>
        </form>
    </div>
</div>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="fa-regular fa-image me-2"></i>
        Fotografía institucional
    </div>

    <div class="card-body">
        <div class="row g-4 align-items-center">
            <div class="col-md-4 text-center">
                <img
                    src="<?= htmlspecialchars($urlImagenAdministrativa, ENT_QUOTES, 'UTF-8') ?>?v=<?= time() ?>"
                    alt="Secretaría Administrativa"
                    class="img-fluid rounded shadow-sm"
                    style="max-height:250px;"
                >
            </div>

            <div class="col-md-8">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="accion_administrativa" value="imagen">
                    <input type="hidden" name="csrf_administrativa"
                           value="<?= htmlspecialchars($_SESSION['csrf_administrativa'], ENT_QUOTES, 'UTF-8') ?>">

                    <label for="imagen_administrativa" class="form-label">
                        Sustituir fotografía
                    </label>

                    <input
                        type="file"
                        name="imagen_administrativa"
                        id="imagen_administrativa"
                        class="form-control mb-3"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                    >

                    <small class="text-secondary d-block mb-3">
                        Formatos permitidos: JPG, PNG y WEBP. Máximo 5 MB.
                    </small>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-upload me-1"></i>
                        Actualizar fotografía
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
