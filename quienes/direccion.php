<?php
require_once __DIR__ . '/../config/config.php';

// Función para escapar los datos
function hDireccionPublica($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

// Recuperar información de Dirección y su responsable
$sqlDireccion = "
    SELECT
        d.id_direccion,
        d.nombre AS nombre_direccion,
        d.imagen,
        d.plan,

        p.id_personal,
        p.nombre,
        p.nombres,
        p.apellido_paterno,
        p.apellido_materno,
        p.grado_academico,
        p.correo,
        p.telefono,
        p.extension,
        p.semblanza,

		(
			SELECT dep.nombre
			FROM investigador_departamento idp
			INNER JOIN departamentos dep
				ON dep.id_departamento = idp.id_departamento
			WHERE idp.id_investigador = p.id_personal
			  AND dep.activo = 1
			LIMIT 1
		) AS departamento,

        (
            SELECT g.nombre
            FROM investigador_grupo ig
            INNER JOIN grupos g
                ON g.id_grupo = ig.id_grupo
            WHERE ig.id_investigador = p.id_personal
              AND g.activo = 1
            ORDER BY
                (ig.rol = 'responsable') DESC,
                g.nombre ASC
            LIMIT 1
        ) AS grupo

    FROM direccion d

    INNER JOIN personal p
        ON p.id_personal = d.responsable
       AND p.activo = 1

    WHERE d.activo = 1

    ORDER BY d.id_direccion DESC
    LIMIT 1
";

$stmtDireccion = $pdo->prepare($sqlDireccion);
$stmtDireccion->execute();

$direccion = $stmtDireccion->fetch(PDO::FETCH_ASSOC);

// Nombre completo
$nombreResponsable = '';

if ($direccion) {
    $nombreResponsable = trim(
        ($direccion['nombres'] ?: $direccion['nombre']) . ' ' .
        ($direccion['apellido_paterno'] ?? '') . ' ' .
        ($direccion['apellido_materno'] ?? '')
    );
}

// Imagen institucional
$imagenDireccion = !empty($direccion['imagen'])
    ? $direccion['imagen']
    : 'img/director.jpg';

// Plan de trabajo
$planDireccion = $direccion['plan'] ?? '';
?>

<!--
<div class="container py-5">

    <h1 class="mb-4">
        Direcci&oacute;n
    </h1>

    <div class="row g-4">
       
        <div class="col-12 col-md-4">
			<div class="card shadow-sm h-100">
				<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-naranja">

					<h2 class="card-title">
						<i class="bi bi-person-circle"></i>
					</h2>

					<p>Director</p>
					<p>Dr. Michel Grutter de la Mora</p>

				</div>
			</div>
		</div>
	
        <div class="col-12 col-md-4">
			<div class="card shadow-sm h-100">
				<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
					<h2 class="card-title"><i class="bi bi-envelope-at-fill"></i></h2><br>
                    <p>Email</p>
                    <p>grutter@atmosfera.unam.mx</p>
				</div>
			</div>
		</div>


        
       <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
					<h2 class="card-title"><i class="bi bi-telephone"></i></h2>
                    <p>Tel&eacute;no</p>
                    <p>(55) 5622 4076</p>
                </div>
            </div>
        </div>

      
        <div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body" id="mision">
                    <h2 class="card-title">Dr. Michel Grutter de la Mora</h2>
					<h3> Departamento y Grupo de Investigación:</h3> <p>Grupo de Espectroscopía y Percepción Remota</p>
					<h3>Semblanza:</h3>
					<p>El Dr. Michel Grutter de la Mora es Investigador Titular en la UNAM y encabeza el grupo de Espectroscopía y Percepción Remota 
					en el Instituto de Ciencias de la Atmósfera y Cambio Climático.
					Estudió química en la Universidad de Texas y sus estudios de maestría y doctorado los realizó en la Universidad de Basilea en Suiza, investigando 
					con espectroscopía molecular la composición del medio interestelar.
					En su trayectoria de más de 25 años en la UNAM ha implementado una gran variedad de metodologías para el estudio de la composición de la 
					atmósfera terrestre y su variabilidad mediante novedosas técnicas de percepción remota, tanto desde la superficie como de plataformas 
					satelitales.
					Entre los objetivos de sus investigaciones está el estudio del cambio en las concentraciones de contaminantes atmosféricos y de los gases
					de efecto invernadero, que se presentan en el tiempo debido a los ciclos naturales y la actividad humana.
					Ha publicado más de un centenar de artículos científicos en revistas internacionales y capítulos en libros que han sido citados en más de 
					mil doscientos trabajos.
					También participa activa y continuamente en la impartición de conferencias en congresos y diferentes foros en el ámbito nacional e 
					internacional. Ha sido miembro del comité científico de la iniciativa “International Global Atmospheric Chemistry” (IGAC) del 2016 a 2020, 
					de la “Coalición de Clima y Aire Limpio” de las Naciones Unidas (2021 a 2022) y del 2023 a la fecha forma parte del “Scientific Steering 
					Committee” de la comisión internacional iCACGP (International Commission on Atmospheric Chemistry and Global Pollution). Actualmente
					participa de otros comités científicos como es el “Programa Mexicano del Carbono” y el equipo de validación de la misión satelital 
					“Tropospheric Monitor of Pollution” (TEMPO), entre otros.
					El Dr. Grutter imparte cursos de manera regular en la Escuela Nacional y el Posgrado en Ciencias de la Tierra de la UNAM.</p>
                </div>
            </div>
        </div> 
	
		<div class="col-12 col-md-6">
			<div class="card shadow-sm h-100">
				<div class="card-body card-fondo-verde d-flex align-items-center justify-content-center">
					
					<img 
						src="img/director.jpg"
						class="img-fluid"
						alt="director del ICAyCC"
					>

				</div>
			</div>
		</div>



    </div>
</div>-->

<?php //require_once ROOT_PATH . '/includes/footer.php'; ?>

<div class="container py-5">

    <h1 class="mb-4">
        Dirección
    </h1>

    <?php if ($direccion): ?>

        <div class="row g-4">

            <!-- RESPONSABLE -->
            <div class="col-12 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-naranja">

                        <h2 class="card-title">
                            <i class="bi bi-person-circle"></i>
                        </h2>

                        <p>Director</p>

                        <p>
                            <?= hDireccionPublica($nombreResponsable) ?>
                        </p>

                        <?php if (!empty($direccion['grado_academico'])): ?>
                            <p>
                                <?= hDireccionPublica($direccion['grado_academico']) ?>
                            </p>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

            <!-- CORREO -->
            <div class="col-12 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">

                        <h2 class="card-title">
                            <i class="bi bi-envelope-at-fill"></i>
                        </h2>

                        <p>Email</p>

                        <?php if (!empty($direccion['correo'])): ?>
                            <p>
                                <a style="text-decoration:none; color:#fff" href="mailto:<?= hDireccionPublica($direccion['correo']) ?>">
                                    <?= hDireccionPublica($direccion['correo']) ?>
                                </a>
                            </p>
                        <?php else: ?>
                            <p>No disponible</p>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

            <!-- TELEFONO -->
            <div class="col-12 col-md-4">
                <div class="card shadow-sm h-100">
                    <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">

                        <h2 class="card-title">
                            <i class="bi bi-telephone"></i>
                        </h2>

                        <p>Teléfono</p>

                        <?php if (!empty($direccion['telefono'])): ?>
                            <p>
                                
                                    <?= hDireccionPublica($direccion['telefono']) ?>
                               

                                <?php if (!empty($direccion['extension'])): ?>
                                    Ext. <?= hDireccionPublica($direccion['extension']) ?>
                                <?php endif; ?>
                            </p>
                        <?php else: ?>
                            <p>No disponible</p>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

            <!-- SEMBLANZA -->
            <div class="col-12 col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body" id="mision">

                        <h2 class="card-title">
                            <?= hDireccionPublica($nombreResponsable) ?>
                        </h2>

                        <?php if (!empty($direccion['departamento']) || !empty($direccion['grupo'])): ?>

                            <h3>Departamento y Grupo de Investigación:</h3>

                            <?php if (!empty($direccion['departamento'])): ?>
                                <p>
                                    <?= hDireccionPublica($direccion['departamento']) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($direccion['grupo'])): ?>
                                <p>
                                    <?= hDireccionPublica($direccion['grupo']) ?>
                                </p>
                            <?php endif; ?>

                        <?php endif; ?>

                        <?php if (!empty($direccion['semblanza'])): ?>

                            <h3>Semblanza:</h3>

                            <p>
                                <?= nl2br(hDireccionPublica($direccion['semblanza'])) ?>
                            </p>

                        <?php endif; ?>

                    </div>
                </div>
            </div>

            <!-- IMAGEN INSTITUCIONAL -->
            <div class="col-12 col-md-6">
                <div class="card shadow-sm h-100">
                    <div class="card-body card-fondo-verde d-flex align-items-center justify-content-center">

                        <img
                            src="<?= hDireccionPublica($imagenDireccion) ?>"
                            class="img-fluid"
                            alt="Dirección del ICAyCC"
                        >

                    </div>
                </div>
            </div>

            <!-- PLAN DE TRABAJO -->
            <?php if (!empty($planDireccion)): ?>

                <div class="col-12">
                    <div class="card shadow-sm">
                        <div class="card-body">

                            <h2 class="h4">
                                <i class="bi bi-file-earmark-pdf me-2"></i>
                                Plan de trabajo
                            </h2>

                            <a
                                href="<?= hDireccionPublica($planDireccion) ?>"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-outline-primary"
                            >
                                Consultar plan de trabajo
                            </a>

                        </div>
                    </div>
                </div>

            <?php endif; ?>

        </div>

    <?php else: ?>

        <div class="alert alert-warning">
            Actualmente no hay información de un responsable activo
            en el módulo de Dirección.
        </div>

    <?php endif; ?>

</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>
