<?php
require_once __DIR__ . '/../config/config.php';

// Oferta educativa para el carrusel público
try {
    $sqlOferta = "
        SELECT id, titulo, imagen, micrositio_url
        FROM actividades_academicas
        WHERE publicado = 1
          AND mostrar_carrusel = 1
          AND imagen IS NOT NULL
          AND imagen <> ''
        ORDER BY orden_carrusel ASC, id DESC
    ";

    $stmtOferta = $pdo->query($sqlOferta);
    $ofertaEducativa = $stmtOferta->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al consultar la oferta educativa: " . $e->getMessage());
    $ofertaEducativa = [];
}

// Actas del Comité de Educación Continua
try {
    $sqlActas = "
        SELECT
            a.id AS id_anio,
            a.anio,
            d.id AS id_documento,
            d.titulo,
            d.archivo
        FROM educacion_actas_anios a
        INNER JOIN educacion_actas_documentos d
            ON d.id_anio = a.id
            AND d.activo = 1
        WHERE a.activo = 1
        ORDER BY a.orden ASC, a.anio DESC, d.orden ASC, d.id ASC
    ";

    $stmtActas = $pdo->query($sqlActas);
    $actasPorAnio = [];

    while ($acta = $stmtActas->fetch(PDO::FETCH_ASSOC)) {
        $idAnio = $acta['id_anio'];

        if (!isset($actasPorAnio[$idAnio])) {
            $actasPorAnio[$idAnio] = [
                'anio' => $acta['anio'],
                'documentos' => []
            ];
        }

        $actasPorAnio[$idAnio]['documentos'][] = [
            'titulo' => $acta['titulo'],
            'archivo' => $acta['archivo']
        ];
    }
} catch (PDOException $e) {
    error_log("Error al consultar las actas de Educación Continua: " . $e->getMessage());
    $actasPorAnio = [];
}

// Carrusel de servicios de Educación Continua
try {
    $sqlServicios = "
        SELECT titulo, imagen, texto_boton, enlace
        FROM educacion_servicios
        WHERE activo = 1
        ORDER BY orden ASC, id ASC
    ";
    $stmtServicios = $pdo->query($sqlServicios);
    $servicios = $stmtServicios->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Error al consultar los servicios de Educación Continua: " . $e->getMessage());
    $servicios = [];
}
$sql = "
SELECT
    d.*,
    i.nombre AS responsable_nombre, 
	i.correo,
	i.telefono,
	i.semblanza,
	i.extension,
	i.grado_academico,
	i.foto
FROM unidades d

LEFT JOIN personal i
    ON i.id_personal = d.responsable

WHERE d.id_unidades = 8
";
//echo $sql;
$stmt = $pdo->prepare($sql);
$stmt->execute();

$unidad = $stmt->fetch(PDO::FETCH_ASSOC);

$sql1 = "
SELECT
    *
FROM comites c

INNER JOIN integrantes_comites ic
    ON c.id_comites = ic.id_integrantes_comites

INNER JOIN personal p
    ON p.id_personal = ic.responsable

WHERE c.id_comites = 9
";

try {

    $stmt1 = $pdo->query($sql1);

    if ($stmt1 !== false) {
        $comite = true;
    } else {
        $comite = false;
    }

} catch (PDOException $e) {

    // La consulta falló: por ejemplo, porque las tablas aún no existen.
    $comite = false;

    // Opcional: registrar el error en el log del servidor.
    error_log("Error al consultar el comité: " . $e->getMessage());

}

// El código continúa normalmente a partir de aquí.

$sql2 = "
SELECT
    s.*,
    i.nombre AS responsable_nombre, 
	i.correo,
	i.telefono,
	i.semblanza,
	i.extension,
	i.grado_academico,
	i.foto
FROM secretarias s

LEFT JOIN personal i
    ON i.id_personal = s.responsable

WHERE s.id_secretarias = 2
";
//echo $sql2;
try {

    $stmt2 = $pdo->query($sql2);

    if ($stmt2 !== false) {
		//$stmt2 = $pdo2->prepare($sql2);
		//$stmt2->execute();

		$sec = $stmt2->fetch(PDO::FETCH_ASSOC);
    } else {
        $sec = false;
    }

} catch (PDOException $e) {

    // La consulta falló: por ejemplo, porque las tablas aún no existen.
    $sec = false;

    // Opcional: registrar el error en el log del servidor.
    error_log("Error al consultar el comité: " . $e->getMessage());

}

?>

<div class="container py-5">

    <h1 class="mb-4">
        <?=htmlspecialchars($unidad['nombre']);?>
    </h1>

    <div class="row g-4">
		<div class="mt-5" id="servicios">

                <?php if (!empty($servicios)): ?>
                    <div id="carouselEducacionServicios"
                         class="carousel slide"
                         data-bs-ride="carousel">

                        <?php if (count($servicios) > 1): ?>
                            <div class="carousel-indicators">
                                <?php foreach ($servicios as $indice => $servicio): ?>
                                    <button type="button"
                                            data-bs-target="#carouselEducacionServicios"
                                            data-bs-slide-to="<?= $indice; ?>"
                                            class="<?= $indice === 0 ? 'active' : ''; ?>"
                                            aria-current="<?= $indice === 0 ? 'true' : 'false'; ?>"
                                            aria-label="Servicio <?= $indice + 1; ?>">
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="carousel-inner">
                            <?php foreach ($servicios as $indice => $servicio): ?>
                                <?php
                                $imagenServicio = trim($servicio['imagen'] ?? '');
                                if (
                                    $imagenServicio !== '' &&
                                    !preg_match('~^(https?:)?//~i', $imagenServicio)
                                ) {
                                    $imagenServicio = rtrim(BASE_URL, '/') . '/' . ltrim($imagenServicio, '/');
                                }
                                ?>
                                <div class="carousel-item <?= $indice === 0 ? 'active' : ''; ?>">
                                    <div class="position-relative">
                                        <img src="<?= htmlspecialchars($imagenServicio, ENT_QUOTES, 'UTF-8'); ?>"
                                             class="d-block w-100"
                                             alt="<?= htmlspecialchars($servicio['titulo'] ?? 'Educación Continua', ENT_QUOTES, 'UTF-8'); ?>"
                                             style="aspect-ratio:1240 / 460; object-fit:cover;">

                                        <a href="<?= htmlspecialchars($servicio['enlace'], ENT_QUOTES, 'UTF-8'); ?>"
                                           class="btn btn-primary boton-fondo-verde position-absolute start-50 translate-middle-x"
                                           style="bottom:15%;"
                                           target="_blank"
                                           rel="noopener noreferrer">
                                            <?= htmlspecialchars($servicio['texto_boton'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (count($servicios) > 1): ?>
                            <button class="carousel-control-prev"
                                    type="button"
                                    data-bs-target="#carouselEducacionServicios"
                                    data-bs-slide="prev"
                                    aria-label="Anterior">
                                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            </button>
                            <button class="carousel-control-next"
                                    type="button"
                                    data-bs-target="#carouselEducacionServicios"
                                    data-bs-slide="next"
                                    aria-label="Siguiente">
                                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

		</div>
		<div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body" >
                    <h2 class="card-title">ICAyCC - UNAM</h2>
					
					<p>El <b>Instituto de Ciencias de la Atmósfera y Cambio Climático</b> de la Universidad Nacional Autónoma de México es una institución líder en investigación 
					de frontera en ciencias atmosféricas y ambientales, multidisciplinaria e integral, partícipe en las soluciones de problemas nacionales en su área y
					generadora de científicos de alto nivel.</p>
					<p>Dentro de la educación continua, el académico puede ofertar cursos de corta duración, congresos, paneles de expertos, foros, 
					simposios, mesas redondas, seminarios, conferencias, sesiones académicas, coloquios, talleres, diplomados, videoconferencias y jornadas. 
					Registrar estas actividades como parte de la educación continua tiene diversos beneficios. 
					Por ejemplo, se extienden constancias con valor curricular por parte de la UNAM, se pueden generar recursos extraordinarios y son actividades 
					que son tomadas en cuenta por las evaluaciones del PRIDE. Además, estas actividades son susceptibles de hacer una equivalencia de créditos en los 
					planes de estudio de licenciaturas, maestrías y doctorados de la UNAM.</p>
					<a
							href="https://www.atmosfera.unam.mx/wp-content/uploads/2026/08/Calendario-de-Sesiones-de-Educacio%CC%81n-Continua-2026-2027.pdf"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							VER CALENDARIO
											</a>
                </div>
            </div>
        </div> 
		<div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body" id="mision">
                    <h2 class="card-title"><?=$unidad['nombre'];?></h2>
					
					<p><?=$unidad['descripcion'];?> a:</p>
					
                    <a href="mailto:educacion_continua@atmosfera.unam.mx" style="text-decoration:none;">
						educacion_continua@atmosfera.unam.mx
					</a>
                    <a href="mailto:<?= htmlspecialchars($unidad['correo']); ?>" style="text-decoration:none;">
						<?= htmlspecialchars($unidad['correo']); ?>
					</a><br>
					<a
							href="https://www.atmosfera.unam.mx/wp-content/uploads/2023/09/Formato-de-educacio%CC%81n-continua-2023.docx"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							DESCARGAR FORMATO
											</a>
                </div>
            </div>
        </div> 
		
		         <!-- ACTAS DEL COMITÉ DE EDUCACIÓN CONTINUA -->
        <div class="col-12">
            <h3 class="text-center">Actas del Comité de Educación Continua</h3>

            <?php if (!empty($actasPorAnio)): ?>
                <?php $primerAnio = array_key_first($actasPorAnio); ?>

                <div class="d-flex flex-column flex-lg-row align-items-stretch">
                    <div class="nav nav-tabs flex-row flex-lg-column me-lg-3 mb-3 mb-lg-0"
                         id="nav-actas"
                         role="tablist"
                         aria-orientation="vertical">

                        <?php foreach ($actasPorAnio as $idAnio => $datosAnio): ?>
                            <button
                                class="nav-link <?= $idAnio === $primerAnio ? 'active' : ''; ?> boton-fondo-verde"
                                id="nav-actas-<?= (int) $idAnio; ?>-tab"
                                data-bs-toggle="tab"
                                data-bs-target="#nav-actas-<?= (int) $idAnio; ?>"
                                type="button"
                                role="tab"
                                aria-controls="nav-actas-<?= (int) $idAnio; ?>"
                                aria-selected="<?= $idAnio === $primerAnio ? 'true' : 'false'; ?>">
                                Actas <?= htmlspecialchars((string) $datosAnio['anio'], ENT_QUOTES, 'UTF-8'); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="tab-content flex-grow-1" id="nav-actas-content">
                        <?php foreach ($actasPorAnio as $idAnio => $datosAnio): ?>
                            <div
                                class="tab-pane fade <?= $idAnio === $primerAnio ? 'show active' : ''; ?>"
                                id="nav-actas-<?= (int) $idAnio; ?>"
                                role="tabpanel"
                                aria-labelledby="nav-actas-<?= (int) $idAnio; ?>-tab"
                                tabindex="0">

                                <div class="d-grid gap-3">
                                    <?php foreach ($datosAnio['documentos'] as $documento): ?>
                                        <?php
                                        $rutaActa = trim($documento['archivo'] ?? '');

                                        if (
                                            $rutaActa !== '' &&
                                            !preg_match('~^(https?:)?//~i', $rutaActa)
                                        ) {
                                            $rutaActa = rtrim(BASE_URL, '/') . '/' . ltrim($rutaActa, '/');
                                        }
                                        ?>

                                        <a href="<?= htmlspecialchars($rutaActa, ENT_QUOTES, 'UTF-8'); ?>"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           class="btn btn-primary boton-fondo-verde">
                                            <?= htmlspecialchars($documento['titulo'], ENT_QUOTES, 'UTF-8'); ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else: ?>
                <p class="text-center">Por el momento no hay actas disponibles.</p>
            <?php endif; ?>
        </div>

<div class="mt-5" id="oferta">
            <h3 class="text-center">Oferta Educativa</h3>

            <?php if (!empty($ofertaEducativa)): ?>
                <div id="carouselOfertaEducativa"
                     class="carousel slide"
                     data-bs-ride="carousel">

                    <?php if (count($ofertaEducativa) > 1): ?>
                        <div class="carousel-indicators">
                            <?php foreach ($ofertaEducativa as $indice => $actividad): ?>
                                <button type="button"
                                        data-bs-target="#carouselOfertaEducativa"
                                        data-bs-slide-to="<?= $indice; ?>"
                                        class="<?= $indice === 0 ? 'active' : ''; ?>"
                                        aria-current="<?= $indice === 0 ? 'true' : 'false'; ?>"
                                        aria-label="Actividad <?= $indice + 1; ?>">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="carousel-inner">
                        <?php foreach ($ofertaEducativa as $indice => $actividad): ?>
                            <?php
                            $imagenActividad = trim($actividad['imagen'] ?? '');
                            if (
                                $imagenActividad !== '' &&
                                !preg_match('~^(https?:)?//~i', $imagenActividad)
                            ) {
                                $imagenActividad = rtrim(BASE_URL, '/') . '/' . ltrim($imagenActividad, '/');
                            }

                            $enlaceActividad = trim($actividad['micrositio_url'] ?? '');
                            ?>

                            <div class="carousel-item <?= $indice === 0 ? 'active' : ''; ?>">
                                <?php if ($enlaceActividad !== ''): ?>
                                    <a href="<?= htmlspecialchars($enlaceActividad, ENT_QUOTES, 'UTF-8'); ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       class="d-block text-decoration-none">
                                <?php endif; ?>

                                <img src="<?= htmlspecialchars($imagenActividad, ENT_QUOTES, 'UTF-8'); ?>"
                                     class="d-block w-100"
                                     alt="<?= htmlspecialchars($actividad['titulo'], ENT_QUOTES, 'UTF-8'); ?>"
                                     style="aspect-ratio:1200 / 450; object-fit:cover;">

                                <div class="carousel-caption d-block">
                                    <h5><?= htmlspecialchars($actividad['titulo'], ENT_QUOTES, 'UTF-8'); ?></h5>
                                </div>

                                <?php if ($enlaceActividad !== ''): ?>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (count($ofertaEducativa) > 1): ?>
                        <button class="carousel-control-prev"
                                type="button"
                                data-bs-target="#carouselOfertaEducativa"
                                data-bs-slide="prev"
                                aria-label="Anterior">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        </button>
                        <button class="carousel-control-next"
                                type="button"
                                data-bs-target="#carouselOfertaEducativa"
                                data-bs-slide="next"
                                aria-label="Siguiente">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="text-center">Por el momento no hay actividades disponibles.</p>
            <?php endif; ?>
        </div>
		
		
		
		
		<!--ENLACES RECURSOS -->
		<div class="row g-4" style="background:#F2FAFF;" id="recursos">
			<h3 class="text-center" >Recursos para Docentes</h3>
			<!-- PRESENTACION 2 -->
			<div class="col-12 col-md-3">
				<div class="card shadow-sm h-100">
					<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
						<h2 class="card-title"><i class="bi bi-person-wheelchair"></i></h2><br>
						<p>Recomendaciones a docentes para la atenci&oacute;n a distancia a estudiantes con discapacidad</p>
						<a href="https://www.atmosfera.unam.mx/wp-content/uploads/2020/08/Recomendaciones-para-docentes-DDU.DGACO_.UNAPDI.pdf"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							DESCARGAR
						</a>
                    </div>
				</div>
			</div>
			


			<!-- PRESENTACION 3 -->
		   <div class="col-12 col-md-3">
				<div class="card shadow-sm h-100">
					<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
						<h2 class="card-title"><i class="bi bi-display"></i></h2><br>
						<p>Recomendaciones para la transici&oacute;n a la docencia no presencial</p>
						<a href="https://www.atmosfera.unam.mx/wp-content/uploads/2020/08/UNAM-%E2%80%A2-Recomendaciones-para-la-transicio%CC%81n-a-la-docencia-no-presencial.pdf"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							DESCARGAR
						</a>
					</div>
				</div>
			</div>
				 <!-- PRESENTACION 1 -->
			<div class="col-12 col-md-3">
				<div class="card shadow-sm h-100">
					<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
						<h2 class="card-title">	<i class="bi bi-gender-ambiguous"></i></h2><br>
						<p>Recomendaciones de la Comisi&oacute;n de Derechos Humanos y G&eacute;nero para las Unidades de Educaci&oacute;n Continua</p>
						<a href="https://www.atmosfera.unam.mx/wp-content/uploads/2020/08/REDEC-%E2%80%A2-Comisi%C3%B3n-de-Derechos-Humanos-y-G%C3%A9nero-%E2%80%A2-Recomendaciones-para-las-Unidades-de-Educaci%C3%B3n-Continua-.pdf"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							DESCARGAR
						</a>
					</div>
				</div>
			</div>
			<!-- PRESENTACION 1 -->
			<div class="col-12 col-md-3">
				<div class="card shadow-sm h-100">
					<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
						<h2 class="card-title">	<i class="bi bi-book"></i></h2><br>
						<p>Código de ética para una cultura de la igualdad de INFORMES Y ATENCIÓN</p>
						<a href="https://www.atmosfera.unam.mx/wp-content/uploads/2020/08/CODIGO-DE-ETICA-PARA-LA-IGUALDAD-DE-GENERO_CCA_EC.pdf"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							DESCARGAR
						</a>
					</div>
				</div>
			</div>
			<p></p>
		</div>
		
		<h3 class="text-center" >INFORMES Y ATENCI&Oacute;N</h3>
		<div class="row g-3" style="background:#F2FAFF;">
			<div class="col-12 col-md-4">
				<div class="card shadow-sm h-100">
					<div class="card-body  flex-column justify-content-center align-items-center  card-fondo-medium">
						<h3 class="card-title text-center">	<i class="bi bi-journal-bookmark-fill"></i></h3><br>
						<p class="text-center"><?=htmlspecialchars($unidad['nombre']);?></p>
						<p>Comit&eacute;</p>
						<?php
							if (isset($stmt1) && $stmt1 !== false) {
								while ($comite = $stmt1->fetch(PDO::FETCH_ASSOC)) {
							?>
									<p><?= htmlspecialchars($comite['integrante'] ?? '', ENT_QUOTES, 'UTF-8'); ?></p>
							<?php
								}
							}
							?>
					</div>
				</div>
			</div>
		
		

			<div class="col-12 col-md-4">
				<div class="card shadow-sm h-100">
					<div class="card-body flex-column justify-content-center align-items-center  card-fondo-medium">
						<h3 class="card-title text-center">	<i class="bi bi-pencil-square"></i></h3><br>
						<p class="text-center">Inscripciones</p>
						<p>Dr. Agust&iacute;n Garc&iacute;a Reynoso</p>
						<p><?=htmlspecialchars($unidad['grado_academico']." ".$unidad['responsable_nombre']);?></p>
						<p><?=htmlspecialchars($unidad['nombre']);?></p>
						<p>Tel&eacute;fono: 5622-4070</p>
						<p>educación.continua@atmosfera.unam.mx</p>
					</div>
				</div>
			</div>
	
		
		
			<div class="col-12 col-md-4">
				<div class="card shadow-sm h-100">
					<div class="card-body  flex-column justify-content-center align-items-center  card-fondo-medium">
						<h3 class="card-title text-center">	<i class="bi bi-house-door-fill"></i></h3><br>
						<p class="text-center">Secretar&iacute;a Administrativa</p>
						<p><?=htmlspecialchars($sec['grado_academico']." ".$sec['responsable_nombre']);?></p>
						<p><?=htmlspecialchars($sec['correo']);?></p>
						<p>Tel. <?=htmlspecialchars($sec['nombre']);?> Ext. <?=htmlspecialchars($sec['extension']);?> </p>
					</div>
				</div>
			</div>
		</div>
			
      
	
    </div>

</div>


<?php 
require_once ROOT_PATH . '/includes/footer.php'; ?>