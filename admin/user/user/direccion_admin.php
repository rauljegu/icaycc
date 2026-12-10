<?php
/*
|--------------------------------------------------------------------------
| MÓDULO ADMINISTRATIVO DE DIRECCIÓN
|--------------------------------------------------------------------------
| Requiere $connect (MySQLi).
*/

if (!isset($connect) || !($connect instanceof mysqli)) {
    echo '<div class="alert alert-danger">No hay conexión disponible.</div>';
    return;
}

function hDireccion($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

// Responsable actual
$sqlDireccion = "
    SELECT
        d.id_direccion,
        d.imagen,
        d.plan,
        p.id_personal,
        p.nombre,
        p.nombres,
        p.apellido_paterno,
        p.apellido_materno,
        p.correo,
        p.telefono,
        p.extension,
        p.grado_academico,
        p.semblanza
    FROM direccion d
    LEFT JOIN personal p
        ON p.id_personal = d.responsable
    WHERE d.activo = 1
    ORDER BY d.id_direccion DESC
    LIMIT 1
";

$resultDireccion = $connect->query($sqlDireccion);
$direccion = $resultDireccion
    ? $resultDireccion->fetch_assoc()
    : null;

$estadoDireccion = $_GET['direccion'] ?? '';

$mensajesDireccion = [
    'imagen_ok' => ['success', 'La imagen institucional se actualizó correctamente.'],
    'plan_ok' => ['success', 'El plan de trabajo se actualizó correctamente.'],
    'manual_ok' => ['success', 'El manual se actualizó correctamente.'],
    'reglamento_ok' => ['success', 'El reglamento se actualizó correctamente.'],
	'error_csrf' => ['danger', 'La solicitud no es válida o el formulario expiró. Recarga la página e inténtalo nuevamente.'],
    'error_imagen' => ['danger', 'No se pudo validar la imagen. Verifica que sea JPG, PNG o WEBP y que no supere 5 MB.'],
    'error_plan' => ['danger', 'El plan debe ser un archivo PDF de máximo 20 MB.'],
    'error_manual' => ['danger', 'El manual debe ser un archivo PDF de máximo 20 MB.'],
    'error_reglamento' => ['danger', 'El reglamento debe ser un archivo PDF de máximo 20 MB.'],
    'error_directorio' => ['danger', 'No fue posible acceder o crear la carpeta de documentos.'],
    'error_guardar' => ['danger', 'No fue posible guardar el archivo en el servidor.'],
    'error_bd' => ['danger', 'No fue posible actualizar la información en la base de datos.'],
    'error_general' => ['danger', 'Ocurrió un error al procesar la solicitud.']
];

$rutaImagen = $direccion['imagen'] ?? 'img/director.jpg';
$rutaPlan = $direccion['plan'] ?? 'sources/plan.pdf';

$nombreResponsable = '';

if ($direccion) {
    $nombreResponsable = trim(
        ($direccion['nombres'] ?: $direccion['nombre'] ?: '') . ' ' .
        ($direccion['apellido_paterno'] ?? '') . ' ' .
        ($direccion['apellido_materno'] ?? '')
    );
}
?>

<div class="card shadow-sm mb-4">
    <div class="card-header bg-primary text-white">
        <i class="fa-solid fa-user-tie me-2"></i>
        Responsable actual de la Dirección
    </div>

    <div class="card-body">

        <?php if ($direccion && !empty($direccion['id_personal'])): ?>

            <div class="row g-3 align-items-center">
                <div class="col-md-8">
                    <h3 class="h5 mb-2">
                        <?= hDireccion($nombreResponsable) ?>
                    </h3>

                    <?php if (!empty($direccion['grado_academico'])): ?>
                        <p class="mb-2">
                            <strong>Grado académico:</strong>
                            <?= hDireccion($direccion['grado_academico']) ?>
                        </p>
                    <?php endif; ?>

                    <p class="mb-1">
                        <strong>Correo:</strong>
                        <?= hDireccion($direccion['correo']) ?>
                    </p>

                    <p class="mb-1">
                        <strong>Teléfono:</strong>
                        <?= hDireccion($direccion['telefono']) ?>

                        <?php if (!empty($direccion['extension'])): ?>
                            Ext. <?= hDireccion($direccion['extension']) ?>
                        <?php endif; ?>
                    </p>
                </div>

                <div class="col-md-4">
                    <span class="badge bg-success">
                        Responsable asignado
                    </span>
                </div>
            </div>

        <?php else: ?>

            <div class="alert alert-warning mb-0">
                No hay un responsable activo asignado en el módulo de Dirección.
            </div>

        <?php endif; ?>

        <hr>

        <p class="text-secondary small mb-0">
            El responsable se asigna desde el módulo superior de Responsables.
            Esta sección únicamente muestra la información registrada en Personal.
        </p>
    </div>
</div>


<?php if (isset($mensajesDireccion[$estadoDireccion])): ?>
    <div class="alert alert-<?= $mensajesDireccion[$estadoDireccion][0] ?> alert-dismissible fade show">
        <?= hDireccion($mensajesDireccion[$estadoDireccion][1]) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>


<!-- IMAGEN INSTITUCIONAL -->
<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="fa-regular fa-image me-2"></i>
        Imagen institucional
    </div>

    <div class="card-body">

        <div class="row g-4 align-items-center">

            <div class="col-md-4 text-center">
                <img
                    src="../../../quienes/<?= hDireccion($rutaImagen) ?>?v=<?= time() ?>"
                    alt="Imagen institucional de Dirección"
                    class="img-fluid rounded shadow-sm"
                    style="max-height: 250px;"
                >
            </div>

            <div class="col-md-8">
			<?php if (isset($puedeEditarQuienesSomos) && $puedeEditarQuienesSomos): ?>
                <form
                    action="<?= hDireccion($_SERVER['PHP_SELF']) ?>?seccion=quienes-somos"
                    method="POST"
                    enctype="multipart/form-data"
                >
				<input type="hidden" name="csrf_direccion" value="<?= htmlspecialchars($_SESSION['csrf_direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="accion_direccion" value="imagen">

                    <label for="imagen_direccion" class="form-label">
                        Sustituir imagen
                    </label>

                    <input
                        type="file"
                        class="form-control mb-3"
                        id="imagen_direccion"
                        name="imagen_direccion"
                        accept=".jpg,.jpeg,.png,.webp"
                        required
                    >

                    <small class="text-secondary d-block mb-3">
                        Formatos permitidos: JPG, PNG y WEBP. Máximo 5 MB.
                        Esta imagen no modifica la fotografía del perfil de Personal.
                    </small>

                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-upload me-1"></i>
                        Actualizar imagen
                    </button>
                </form>
				<?php endif; ?>
            </div>

        </div>
    </div>
</div>


<!-- PLAN DE TRABAJO -->
<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="fa-regular fa-file-pdf me-2"></i>
        Plan de trabajo
    </div>

    <div class="card-body">

        <p class="text-secondary">
            Documento PDF publicado desde la carpeta
            <code>quienes/sources/</code>.
        </p>

        <p>
            <strong>Archivo público:</strong>
            <a
                href="../../../quienes/sources/plan.pdf"
                target="_blank"
                rel="noopener"
            >
                Consultar plan actual
                <i class="fa-solid fa-arrow-up-right-from-square ms-1"></i>
            </a>
        </p>
		<?php if (isset($puedeEditarQuienesSomos) && $puedeEditarQuienesSomos): ?>
        <form
            action="<?= hDireccion($_SERVER['PHP_SELF']) ?>?seccion=quienes-somos"
            method="POST"
            enctype="multipart/form-data"
        >
		<input type="hidden" name="csrf_direccion" value="<?= htmlspecialchars($_SESSION['csrf_direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="accion_direccion" value="plan">

            <label for="plan_pdf" class="form-label">
                Reemplazar plan de trabajo
            </label>

            <input
                type="file"
                class="form-control mb-3"
                id="plan_pdf"
                name="plan_pdf"
                accept=".pdf,application/pdf"
                required
            >

            <small class="text-secondary d-block mb-3">
                PDF de máximo 20 MB. Se guardará como
                <code>sources/plan.pdf</code>.
            </small>

            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-upload me-1"></i>
                Actualizar plan
            </button>
        </form>
	<?php endif; ?>
    </div>
</div>


<!-- DOCUMENTOS INSTITUCIONALES -->
<div class="card shadow-sm mb-4">
    <div class="card-header">
        <i class="fa-solid fa-folder-open me-2"></i>
        Documentos institucionales
    </div>

    <div class="card-body">

        <div class="row g-4">

            <!-- MANUAL -->
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">

                    <h3 class="h5">
                        <i class="fa-regular fa-file-pdf text-danger me-2"></i>
                        Manual
                    </h3>

                    <p>
                        <a
                            href="../../../quienes/sources/manual.pdf"
                            target="_blank"
                            rel="noopener"
                        >
                            Consultar manual actual
                        </a>
                    </p>
					<?php if (isset($puedeEditarQuienesSomos) && $puedeEditarQuienesSomos): ?>
                    <form
                        action="<?= hDireccion($_SERVER['PHP_SELF']) ?>?seccion=quienes-somos"
                        method="POST"
                        enctype="multipart/form-data"
                    >
					<input type="hidden" name="csrf_direccion" value="<?= htmlspecialchars($_SESSION['csrf_direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="accion_direccion" value="manual">

                        <label for="manual_pdf" class="form-label">
                            Sustituir manual.pdf
                        </label>

                        <input
                            type="file"
                            class="form-control mb-3"
                            id="manual_pdf"
                            name="manual_pdf"
                            accept=".pdf,application/pdf"
                            required
                        >

                        <button type="submit" class="btn btn-outline-primary">
                            Actualizar manual
                        </button>
                    </form>
					<?php endif; ?>
                </div>
            </div>


            <!-- REGLAMENTO -->
            <div class="col-md-6">
                <div class="border rounded p-3 h-100">

                    <h3 class="h5">
                        <i class="fa-regular fa-file-pdf text-danger me-2"></i>
                        Reglamento
                    </h3>

                    <p>
                        <a
                            href="../../../quienes/sources/reglamento.pdf"
                            target="_blank"
                            rel="noopener"
                        >
                            Consultar reglamento actual
                        </a>
                    </p>
					<?php if (isset($puedeEditarQuienesSomos) && $puedeEditarQuienesSomos): ?>
                    <form
                        action="<?= hDireccion($_SERVER['PHP_SELF']) ?>?seccion=quienes-somos"
                        method="POST"
                        enctype="multipart/form-data"
                    >
					<input type="hidden" name="csrf_direccion" value="<?= htmlspecialchars($_SESSION['csrf_direccion'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="accion_direccion" value="reglamento">

                        <label for="reglamento_pdf" class="form-label">
                            Sustituir reglamento.pdf
                        </label>

                        <input
                            type="file"
                            class="form-control mb-3"
                            id="reglamento_pdf"
                            name="reglamento_pdf"
                            accept=".pdf,application/pdf"
                            required
                        >

                        <button type="submit" class="btn btn-outline-primary">
                            Actualizar reglamento
                        </button>
                    </form>
					<?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>
