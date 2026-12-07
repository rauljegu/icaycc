<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/includes/slider-revolution.php';

$sql = "
SELECT
    d.*,
    i.nombre AS responsable_nombre,
    i.correo,
    i.telefono AS telefono_personal,
    i.semblanza,
    i.extension,
    i.grado_academico,
    i.foto
FROM unidades d
LEFT JOIN personal i
    ON i.id_personal = d.responsable
WHERE d.id_unidades = 4
LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$unidad = $stmt->fetch(PDO::FETCH_ASSOC);
if(isset($unidad["grado_academico"])){
	switch($unidad["grado_academico"]){
		case 'Doctorado'; $unidad["grado_academico"] = "Dr(a)."; break;
		case 'Maestria'; $unidad["grado_academico"] = "Mtra.(o)."; break;
		case 'Licenciatura'; $unidad["grado_academico"] = "Lic."; break;
		default: $unidad["grado_academico"] = "";
	}
}
/*
 * Foto del directorio institucional.
 * Si no hay responsable, no hay foto o el archivo no existe,
 * se conserva el avatar institucional.
 */
$imagenResponsable = BASE_URL . 'assets/img/avatar.png';

if (
    $unidad &&
    !empty($unidad['responsable']) &&
    !empty($unidad['foto'])
) {
    $nombreFoto = basename((string)$unidad['foto']);
    $rutaFotoFisica = ROOT_PATH . '/investigadores/img/' . $nombreFoto;

    if (is_file($rutaFotoFisica)) {
        $imagenResponsable = BASE_URL . 'investigadores/img/' . rawurlencode($nombreFoto);
    }
}
?>

<div class="container py-5">
    <h1 class="mb-4">Vinculación</h1>

    <div class="row g-4">
        <div class="col-12">
            <div class="d-flex flex-column">
                <div class="nav nav-tabs" id="nav-tab" role="tablist">
                    <button
                        class="nav-link active boton-fondo-verde"
                        id="nav-hacemos-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#nav-hacemos"
                        type="button"
                        role="tab"
                        aria-controls="nav-hacemos"
                        aria-selected="true"
                    >
                        ¿Qué hacemos?
                    </button>

                    <button
                        class="nav-link boton-fondo-verde"
                        id="nav-quienes-tab"
                        data-bs-toggle="tab"
                        data-bs-target="#nav-quienes"
                        type="button"
                        role="tab"
                        aria-controls="nav-quienes"
                        aria-selected="false"
                    >
                        ¿Quiénes lo hacemos?
                    </button>
                </div>

                <div class="tab-content" id="nav-tabContent">
                    <div
                        class="tab-pane fade show active"
                        id="nav-hacemos"
                        role="tabpanel"
                        aria-labelledby="nav-hacemos-tab"
                        tabindex="0"
                    >
                        <div class="d-grid gap-4 mt-4">
                            <div class="card shadow-sm">
                                <div class="card-body card-text">
                                    <div style="white-space: pre-line;">
                                        <?= htmlspecialchars((string)($unidad['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                        <p><?= htmlspecialchars((string)($unidad['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p><?= htmlspecialchars((string)($unidad['responsable_nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p>Teléfono: <?= htmlspecialchars((string)($unidad['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                        <p>Correo: <?= htmlspecialchars((string)($unidad['correo'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="tab-pane fade"
                        id="nav-quienes"
                        role="tabpanel"
                        aria-labelledby="nav-quienes-tab"
                        tabindex="0"
                    >
                        <div class="d-grid gap-4 mt-4">
							<div class="card shadow-sm overflow-hidden">
                        
                                <div class="row g-0">
								<div class="col-md-4 d-flex justify-content-center align-items-center p-3">

                                        <img
                                            src="<?= htmlspecialchars($imagenResponsable, ENT_QUOTES, 'UTF-8') ?>"
											 class="rounded-3 border shadow-sm"
        style="
            display: block;
            width: 180px;
            max-width: 100%;
            height: 220px;
            object-fit: cover;
            object-position: center;
        "
                                           
                                            alt="Fotografía de la persona responsable de Vinculación"
                                        >
                                    </div>

                                    <div class="col-md-8">
                                        <div class="card-body">
                                            <?php if (!empty($unidad['responsable'])): ?>
                                                <h3 class="card-title text-center">
                                                    <?= htmlspecialchars(
                                                        trim(($unidad['grado_academico'] ?? '') . ' ' . ($unidad['responsable_nombre'] ?? '')),
                                                        ENT_QUOTES,
                                                        'UTF-8'
                                                    ) ?>
                                                </h3>
                                                <h4 class="text-center">
                                                    Responsable de la Unidad <?= htmlspecialchars((string)($unidad['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                </h4>
                                                <hr>
                                                <p class="card-text">
                                                    <?= nl2br(htmlspecialchars((string)($unidad['semblanza'] ?? ''), ENT_QUOTES, 'UTF-8')) ?>
                                                </p>
                                                <p class="card-text">
                                                    <strong>Contacto:</strong><br>
                                                    Tel. <?= htmlspecialchars((string)($unidad['telefono_personal'] ?? ''), ENT_QUOTES, 'UTF-8') ?><br>
                                                    Ext. <?= htmlspecialchars((string)($unidad['extension'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                </p>
                                                <p class="card-text">
                                                    <strong>Correo:</strong><br>
                                                    <?php if (!empty($unidad['correo'])): ?>
                                                        <a href="mailto:<?= htmlspecialchars((string)$unidad['correo'], ENT_QUOTES, 'UTF-8') ?>">
                                                            <?= htmlspecialchars((string)$unidad['correo'], ENT_QUOTES, 'UTF-8') ?>
                                                        </a>
                                                    <?php endif; ?>
                                                </p>
                                            <?php else: ?>
                                                <h3 class="card-title text-center">Unidad de Vinculación</h3>
                                                <p class="text-center text-muted">
                                                    Actualmente no hay una persona responsable asignada.
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-5" id="servicios">
                <?php
                /*
                mostrarSliderRevolution(
                    'https://www.atmosfera.unam.mx/secretaria-academica/vinculacion/',
                    'Laboratorios'
                );
                */
                ?>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
                    <h2 class="card-title"><i class="bi bi-envelope-at-fill"></i></h2>
                    <p>Email</p>
                    <a href="mailto:<?= htmlspecialchars((string)($unidad['correo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" style="text-decoration:none;color:#fff">
                        <?= htmlspecialchars((string)($unidad['correo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
                    <h2 class="card-title"><i class="bi bi-telephone"></i></h2>
                    Tel. <?= htmlspecialchars((string)($unidad['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?><br>
                    Laboratorio: 5556224076
                </div>
            </div>
        </div>

        <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
                    <h2 class="card-title"><i class="bi bi-geo-alt"></i></h2>
                    <p>Circuito Exterior s/n, Coyoacan, Ciudad Universitaria, 04510 Ciudad de México, CDMX.</p>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
                    <a
                        href="<?= BASE_URL ?>ensenanza/convenios.php"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-primary boton-fondo-verde"
                    >
                        CONVENIOS DE COLABORACIÓN
                    </a>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
                    <a
                        href="https://tlaloc.atmosfera.unam.mx/cca-ucar/derechosautor/derechoAutor/"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="btn btn-primary boton-fondo-verde"
                    >
                        REGISTRO DE DERECHOS DE AUTOR
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
