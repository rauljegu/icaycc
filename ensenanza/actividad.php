<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Convierte rutas relativas del CMS en URLs públicas.
 * Las URLs absolutas se conservan.
 */
function educacionUrlPublica(?string $ruta): string
{
    $ruta = trim($ruta ?? '');

    if ($ruta === '') {
        return '';
    }

    if (preg_match('~^(https?:)?//~i', $ruta)) {
        return $ruta;
    }

    return rtrim(BASE_URL, '/') . '/' . ltrim($ruta, '/');
}

function educacionTexto(?string $valor): string
{
    return nl2br(htmlspecialchars(trim($valor ?? ''), ENT_QUOTES, 'UTF-8'));
}

function educacionFecha(?string $fecha): string
{
    if (empty($fecha) || $fecha === '0000-00-00') {
        return '';
    }

    try {
        return (new DateTime($fecha))->format('d/m/Y');
    } catch (Exception $e) {
        return '';
    }
}

$idActividad = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$idActividad || $idActividad < 1) {
    http_response_code(404);
    $actividad = null;
} else {
    try {
        $sqlActividad = "
            SELECT
                id,
                tipo,
                titulo,
                fecha_limite_inicio,
                fecha_limite_fin,
                enlace_registro,
                duracion_horas,
                responsable_nombre,
                responsable_semblanza,
                objetivos,
                modalidad,
                cupo_maximo,
                requerimientos_tecnicos,
                requisitos_ingreso,
                requisitos_permanencia,
                requisitos_egreso,
                criterios_evaluacion,
                costo,
                imagen,
                micrositio_url,
                temario_tipo,
                temario_texto,
                temario_archivo
            FROM actividades_academicas
            WHERE id = :id
              AND publicado = 1
            LIMIT 1
        ";

        $stmtActividad = $pdo->prepare($sqlActividad);
        $stmtActividad->execute([':id' => $idActividad]);
        $actividad = $stmtActividad->fetch(PDO::FETCH_ASSOC);

        if (!$actividad) {
            http_response_code(404);
        }
    } catch (PDOException $e) {
        error_log('Error al consultar actividad educativa: ' . $e->getMessage());
        $actividad = null;
        http_response_code(500);
    }
}

$fechasActividad = [];
$profesoresActividad = [];
$detalleDiplomado = null;

if ($actividad) {
    try {
        $stmtFechas = $pdo->prepare("
            SELECT fecha_inicio, fecha_fin, horario
            FROM actividad_fechas
            WHERE id_actividad = ?
            ORDER BY orden ASC, id ASC
        ");
        $stmtFechas->execute([(int) $actividad['id']]);
        $fechasActividad = $stmtFechas->fetchAll(PDO::FETCH_ASSOC);

        $stmtProfesores = $pdo->prepare("
            SELECT nombre, semblanza
            FROM actividad_profesores
            WHERE id_actividad = ?
            ORDER BY orden ASC, id ASC
        ");
        $stmtProfesores->execute([(int) $actividad['id']]);
        $profesoresActividad = $stmtProfesores->fetchAll(PDO::FETCH_ASSOC);

        if ($actividad['tipo'] === 'diplomado') {
            $stmtDiplomado = $pdo->prepare("
                SELECT *
                FROM actividad_diplomado_detalles
                WHERE id_actividad = ?
                LIMIT 1
            ");
            $stmtDiplomado->execute([(int) $actividad['id']]);
            $detalleDiplomado = $stmtDiplomado->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (PDOException $e) {
        error_log('Error al consultar los detalles de la actividad educativa: ' . $e->getMessage());
    }
}

$tiposActividad = [
    'curso' => 'Curso',
    'taller' => 'Taller',
    'diplomado' => 'Diplomado'
];

$modalidades = [
    'presencial' => 'Presencial',
    'en_linea' => 'En línea',
    'mixta' => 'Mixta'
];

$tituloPagina = $actividad['titulo'] ?? 'Actividad no disponible';
$imagenActividad = $actividad ? educacionUrlPublica($actividad['imagen'] ?? '') : '';
$temarioArchivo = $actividad ? educacionUrlPublica($actividad['temario_archivo'] ?? '') : '';
?>

<div class="container py-5">
    <?php if (!$actividad): ?>
        <div class="text-center py-5">
            <h1 class="mb-3">Actividad no disponible</h1>
            <p class="text-muted">La actividad solicitada no existe, no está publicada o el enlace es incorrecto.</p>
            <a href="continua.php#oferta" class="btn btn-primary boton-fondo-verde">
                Volver a Educación Continua
            </a>
        </div>
    <?php else: ?>

        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="continua.php">Educación Continua</a></li>
                <li class="breadcrumb-item active" aria-current="page">
                    <?= htmlspecialchars($tiposActividad[$actividad['tipo']] ?? 'Actividad', ENT_QUOTES, 'UTF-8'); ?>
                </li>
            </ol>
        </nav>

        <header class="mb-5">
            <span class="badge bg-secondary mb-3">
                <?= htmlspecialchars($tiposActividad[$actividad['tipo']] ?? 'Actividad', ENT_QUOTES, 'UTF-8'); ?>
            </span>
            <h1 class="display-5 fw-bold mb-3">
                <?= htmlspecialchars($actividad['titulo'], ENT_QUOTES, 'UTF-8'); ?>
            </h1>

            <?php if ($imagenActividad !== ''): ?>
                <img
                    src="<?= htmlspecialchars($imagenActividad, ENT_QUOTES, 'UTF-8'); ?>"
                    alt="<?= htmlspecialchars($actividad['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                    class="img-fluid w-100 rounded shadow-sm mb-4"
                    style="max-height: 460px; object-fit: cover;"
                >
            <?php endif; ?>

            <div class="d-flex flex-wrap gap-2 mb-3">
                <?php if (!empty($actividad['modalidad'])): ?>
                    <span class="badge text-bg-light border">
                        <?= htmlspecialchars($modalidades[$actividad['modalidad']] ?? $actividad['modalidad'], ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                <?php endif; ?>
                <?php if ($actividad['duracion_horas'] !== null && $actividad['duracion_horas'] !== ''): ?>
                    <span class="badge text-bg-light border">
                        <?= htmlspecialchars((string) $actividad['duracion_horas'], ENT_QUOTES, 'UTF-8'); ?> horas
                    </span>
                <?php endif; ?>
                <?php if (!empty($actividad['cupo_maximo'])): ?>
                    <span class="badge text-bg-light border">
                        Cupo: <?= (int) $actividad['cupo_maximo']; ?> participantes
                    </span>
                <?php endif; ?>
            </div>

            <?php if (!empty($actividad['objetivos'])): ?>
                <div class="lead" style="white-space: pre-line;">
                    <?= educacionTexto($actividad['objetivos']); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($actividad['enlace_registro'])): ?>
                <a
                    href="<?= htmlspecialchars($actividad['enlace_registro'], ENT_QUOTES, 'UTF-8'); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-primary boton-fondo-verde mt-3"
                >
                    Registro e inscripciones
                </a>
            <?php endif; ?>

            <?php if (!empty($actividad['micrositio_url'])): ?>
                <a
                    href="<?= htmlspecialchars($actividad['micrositio_url'], ENT_QUOTES, 'UTF-8'); ?>"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="btn btn-outline-secondary mt-3"
                >
                    Visitar micrositio
                </a>
            <?php endif; ?>
        </header>

        <div class="row g-4">
            <div class="col-12 col-lg-8">

                <?php if (!empty($fechasActividad)): ?>
                    <section class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h4 mb-3">Fechas y horarios</h2>
                            <div class="table-responsive">
                                <table class="table table-striped align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Horario</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($fechasActividad as $fecha): ?>
                                            <tr>
                                                <td>
                                                    <?= educacionFecha($fecha['fecha_inicio']); ?>
                                                    <?php if (!empty($fecha['fecha_fin']) && $fecha['fecha_fin'] !== $fecha['fecha_inicio']): ?>
                                                        al <?= educacionFecha($fecha['fecha_fin']); ?>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($fecha['horario'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($actividad['responsable_nombre']) || !empty($actividad['responsable_semblanza'])): ?>
                    <section class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h4 mb-3">Responsable académico</h2>
                            <?php if (!empty($actividad['responsable_nombre'])): ?>
                                <h3 class="h5"><?= htmlspecialchars($actividad['responsable_nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                            <?php endif; ?>
                            <?php if (!empty($actividad['responsable_semblanza'])): ?>
                                <div><?= educacionTexto($actividad['responsable_semblanza']); ?></div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($profesoresActividad)): ?>
                    <section class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h4 mb-3">Profesorado</h2>
                            <?php foreach ($profesoresActividad as $profesor): ?>
                                <div class="mb-3">
                                    <h3 class="h6 mb-1"><?= htmlspecialchars($profesor['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <?php if (!empty($profesor['semblanza'])): ?>
                                        <div><?= educacionTexto($profesor['semblanza']); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if (!empty($actividad['temario_texto'])): ?>
                    <section class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h4 mb-3">Temario</h2>
                            <div><?= educacionTexto($actividad['temario_texto']); ?></div>
                        </div>
                    </section>
                <?php endif; ?>

                <?php if ($temarioArchivo !== ''): ?>
                    <section class="card shadow-sm mb-4">
                        <div class="card-body">
                            <h2 class="h4 mb-3">Material del programa</h2>
                            <?php if (($actividad['temario_tipo'] ?? '') === 'imagen'): ?>
                                <img
                                    src="<?= htmlspecialchars($temarioArchivo, ENT_QUOTES, 'UTF-8'); ?>"
                                    alt="Temario de la actividad"
                                    class="img-fluid rounded"
                                >
                            <?php else: ?>
                                <a href="<?= htmlspecialchars($temarioArchivo, ENT_QUOTES, 'UTF-8'); ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-outline-primary">
                                    <i class="bi bi-file-earmark-pdf"></i> Consultar temario PDF
                                </a>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <?php
                $seccionesTexto = [
                    'requisitos_ingreso' => 'Requisitos de ingreso',
                    'requisitos_permanencia' => 'Requisitos de permanencia',
                    'requisitos_egreso' => 'Requisitos de egreso',
                    'criterios_evaluacion' => 'Criterios de evaluación',
                    'requerimientos_tecnicos' => 'Requerimientos técnicos'
                ];
                foreach ($seccionesTexto as $campo => $etiqueta):
                    if (!empty($actividad[$campo])):
                ?>
                    <section class="card shadow-sm mb-3">
                        <div class="card-body">
                            <h2 class="h5"><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8'); ?></h2>
                            <div><?= educacionTexto($actividad[$campo]); ?></div>
                        </div>
                    </section>
                <?php
                    endif;
                endforeach;
                ?>

                <?php if (!empty($detalleDiplomado)): ?>
                    <section class="mt-5 mb-4">
                        <h2 class="h3 mb-4">Información del diplomado</h2>

                        <?php if (!empty($detalleDiplomado['edicion'])): ?>
                            <p class="lead"><?= htmlspecialchars($detalleDiplomado['edicion'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>

                        <?php
                        $camposDiplomadoTexto = [
                            'modalidades_participacion' => 'Modalidades de participación',
                            'modalidad_asistencia' => 'Modalidad de asistencia',
                            'publico_objetivo' => 'Público objetivo',
                            'perfil_ingreso' => 'Perfil de ingreso',
                            'opcion_titulacion' => 'Opción de titulación',
                            'acreditacion' => 'Acreditación',
                            'precios_detalle' => 'Costos',
                            'metodos_pago' => 'Métodos de pago',
                            'becas' => 'Becas',
                            'descuentos' => 'Descuentos',
                            'instrucciones_pago' => 'Información para realizar el pago',
                            'documentacion_requerida' => 'Documentación requerida',
                            'proceso_inscripcion' => 'Proceso de inscripción',
                            'periodos_atencion' => 'Atención a dudas y consultas'
                        ];

                        foreach ($camposDiplomadoTexto as $campo => $etiqueta):
                            if (!empty($detalleDiplomado[$campo])):
                        ?>
                            <section class="card shadow-sm mb-3">
                                <div class="card-body">
                                    <h3 class="h5"><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8'); ?></h3>
                                    <div><?= educacionTexto($detalleDiplomado[$campo]); ?></div>
                                </div>
                            </section>
                        <?php
                            endif;
                        endforeach;
                        ?>

                        <?php
                        $fechasImportantes = [
                            'fecha_resultados' => 'Publicación de resultados',
                            'fecha_inicio_pagos' => 'Inicio del periodo de pagos',
                            'fecha_fin_pagos' => 'Fin del periodo de pagos',
                            'fecha_inicio_clases' => 'Inicio de clases',
                            'fecha_fin_clases' => 'Fin de clases',
                            'fecha_clausura' => 'Clausura'
                        ];
                        $hayFechasImportantes = false;
                        foreach ($fechasImportantes as $campo => $etiqueta) {
                            if (!empty($detalleDiplomado[$campo])) {
                                $hayFechasImportantes = true;
                                break;
                            }
                        }
                        ?>

                        <?php if ($hayFechasImportantes): ?>
                            <section class="card shadow-sm mb-3">
                                <div class="card-body">
                                    <h3 class="h5">Fechas importantes</h3>
                                    <ul class="mb-0">
                                        <?php foreach ($fechasImportantes as $campo => $etiqueta): ?>
                                            <?php if (!empty($detalleDiplomado[$campo])): ?>
                                                <li>
                                                    <strong><?= htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8'); ?>:</strong>
                                                    <?= educacionFecha($detalleDiplomado[$campo]); ?>
                                                </li>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($detalleDiplomado['horas_tiempo_completo']) || !empty($detalleDiplomado['horas_medio_tiempo']) || !empty($detalleDiplomado['grupo_minimo'])): ?>
                            <section class="card shadow-sm mb-3">
                                <div class="card-body">
                                    <h3 class="h5">Duración y apertura</h3>
                                    <?php if (!empty($detalleDiplomado['horas_tiempo_completo'])): ?>
                                        <p class="mb-1"><strong>Tiempo completo:</strong> <?= htmlspecialchars((string) $detalleDiplomado['horas_tiempo_completo'], ENT_QUOTES, 'UTF-8'); ?> horas</p>
                                    <?php endif; ?>
                                    <?php if (!empty($detalleDiplomado['horas_medio_tiempo'])): ?>
                                        <p class="mb-1"><strong>Medio tiempo:</strong> <?= htmlspecialchars((string) $detalleDiplomado['horas_medio_tiempo'], ENT_QUOTES, 'UTF-8'); ?> horas</p>
                                    <?php endif; ?>
                                    <?php if (!empty($detalleDiplomado['grupo_minimo'])): ?>
                                        <p class="mb-0"><strong>Grupo mínimo:</strong> <?= (int) $detalleDiplomado['grupo_minimo']; ?> participantes</p>
                                    <?php endif; ?>
                                </div>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($detalleDiplomado['correo_contacto'])): ?>
                            <p class="mt-3">
                                <strong>Correo de contacto:</strong>
                                <a href="mailto:<?= htmlspecialchars($detalleDiplomado['correo_contacto'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <?= htmlspecialchars($detalleDiplomado['correo_contacto'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

            </div>

            <aside class="col-12 col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h2 class="h5">Información general</h2>

                        <?php if (!empty($actividad['fecha_limite_inicio']) || !empty($actividad['fecha_limite_fin'])): ?>
                            <p class="mb-2">
                                <strong>Periodo de inscripción</strong><br>
                                <?= educacionFecha($actividad['fecha_limite_inicio']); ?>
                                <?php if (!empty($actividad['fecha_limite_fin'])): ?>
                                    al <?= educacionFecha($actividad['fecha_limite_fin']); ?>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!empty($actividad['costo'])): ?>
                            <p class="mb-2"><strong>Costo:</strong><br><?= educacionTexto($actividad['costo']); ?></p>
                        <?php endif; ?>

                        <?php if (!empty($actividad['modalidad'])): ?>
                            <p class="mb-2"><strong>Modalidad:</strong><br><?= htmlspecialchars($modalidades[$actividad['modalidad']] ?? $actividad['modalidad'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>

                        <?php if (!empty($actividad['duracion_horas'])): ?>
                            <p class="mb-0"><strong>Duración:</strong><br><?= htmlspecialchars((string) $actividad['duracion_horas'], ENT_QUOTES, 'UTF-8'); ?> horas</p>
                        <?php endif; ?>

                        <?php if (!empty($actividad['enlace_registro'])): ?>
                            <a href="<?= htmlspecialchars($actividad['enlace_registro'], ENT_QUOTES, 'UTF-8'); ?>"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-primary boton-fondo-verde w-100 mt-3">
                                Inscribirme
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <a href="continua.php#oferta" class="btn btn-outline-secondary w-100">
                    <i class="bi bi-arrow-left"></i> Regresar a la oferta educativa
                </a>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
