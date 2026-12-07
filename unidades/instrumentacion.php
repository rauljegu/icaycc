<?php
require_once __DIR__ . '/../config/config.php';
require_once ROOT_PATH . '/includes/slider-revolution.php';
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

WHERE d.id_unidades = 1
";
//echo $sql;
// Personal
$sql1 = "
  SELECT 
	u.*,
	p.nombre, 
	p.correo,
	p.telefono,
	p.semblanza,
	p.extension,
	p.grado_academico,
	p.foto
    FROM personal p
   LEFT JOIN personal_unidades u
    ON u.id_personal = p.id_personal   

WHERE u.id_unidades = 1 ORDER BY u.rol;
";

$stmt1 = $pdo->prepare($sql1);
$stmt1->execute();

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

?>

<div class="container py-5">

    <h1 class="mb-4">
       Unidad de <?= htmlspecialchars($unidad['nombre']); ?>
    </h1>

    <div class="row g-4">
        <!-- MENÚS Y CONTENIDO -->
		<div class="col-12">
			<div class="d-flex flex-column">

				<!-- ========================= -->
				<!-- MENÚ HORIZONTAL -->
				<!-- ========================= -->

				<div
					class="nav nav-tabs"
					id="nav-tab"
					role="tablist"
				>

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
						¿Qu&eacute; hacemos?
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
					   ¿Qui&eacute;nes lo hacemos?
					</button>

				</div>


				<!-- ========================= -->
				<!-- CONTENIDO DE LAS TABS -->
				<!-- ========================= -->

				<div
					class="tab-content"
					id="nav-tabContent"
				>
					<!-- ================================= -->
					<!-- Que hacemos -->
					<!-- ================================= -->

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
										<?= htmlspecialchars($unidad['descripcion']); ?>
									   <p> <?= htmlspecialchars($unidad['nombre']); ?></p>
									   <p> <?= htmlspecialchars($unidad['grado_academico'].' '.$unidad['responsable_nombre']); ?></p>
									   <p> Teléfono: <?= htmlspecialchars($unidad['telefono']); ?></p>
									   <p> Correo: <?= htmlspecialchars($unidad['correo']); ?></p>
									</div>
								</div>

							</div>

						</div>

					</div>



					<!-- ================================= -->
					<!-- quienes -->
					<!-- ================================= -->

					<div
						class="tab-pane fade  "
						id="nav-quienes"
						role="tabpanel"
						aria-labelledby="nav-quienes-tab"
						tabindex="0"
					>

						<div class="d-grid gap-4 mt-4">
							<?php while ($row = $stmt1->fetch(PDO::FETCH_ASSOC)) { 
							
							if(isset($row["grado_academico"])){
								switch($row["grado_academico"]){
									case 'Doctorado'; $row["grado_academico"] = "Dr(a)."; break;
									case 'Maestria'; $row["grado_academico"] = "Mtra.(o)."; break;
									case 'Licenciatura'; $row["grado_academico"] = "Lic."; break;
									default: $row["grado_academico"] = "";
								}
							}
							?>
							<!-- CARD 1 -->
							<div class="card shadow-sm overflow-hidden">

								<div class="row g-0">

								
<!-- IMAGEN -->
<div class="col-md-4 d-flex justify-content-center align-items-center p-3">

    <?php
        $foto = trim((string)($row['foto'] ?? ''));
        $nombreArchivo = ($foto !== '') ? basename($foto) : '';
        $rutaFisica = ROOT_PATH . '/investigadores/img/' . $nombreArchivo;

        if ($nombreArchivo !== '' && is_file($rutaFisica)) {
            $imagen = rtrim(BASE_URL, '/') .
                      '/investigadores/img/' .
                      rawurlencode($nombreArchivo);
        } else {
            $imagen = rtrim(BASE_URL, '/') . '/assets/img/avatar.png';
        }
    ?>

    <img
        src="<?= htmlspecialchars($imagen, ENT_QUOTES, 'UTF-8'); ?>"
        class="rounded-3 border shadow-sm"
        style="
            display: block;
            width: 180px;
            max-width: 100%;
            height: 220px;
            object-fit: cover;
            object-position: center;
        "
        alt="<?= htmlspecialchars($row['nombre'] ?? 'Personal de Instrumentacion', ENT_QUOTES, 'UTF-8'); ?>"
    >

</div>

								


									<!-- INFORMACIÓN -->
									<div class="col-md-8">

										<div class="card-body">

											<h3 class="card-title text-center">
												<?= htmlspecialchars($row['grado_academico']." ".$row["nombre"]); ?>
											</h3>
											<h4 class="text-center"><?= ucfirst(htmlspecialchars($row['rol'])); ?> de la Unidad <?=htmlspecialchars($unidad['nombre']);?></h4>

											<hr>
											<p class="card-text">
												<?=$row["semblanza"];?>
											</p>
											<p class="card-text">

												<strong>Contacto:</strong><br>

												Tel. <?= htmlspecialchars($row['telefono']); ?><br>
												Ext.   <p> <?= htmlspecialchars($row['extension']); ?></p>

											</p>


											<p class="card-text">

												<strong>Correo:</strong><br>

												<a
													href="mailto:<?= htmlspecialchars($row['correo']); ?>"
												>
												   <?= htmlspecialchars($row['correo']); ?>
												</a>

											</p>

										</div>

									</div>

								</div>

							</div>
							<?php } ?>
						</div>

					</div>


					
				</div>

			</div>

			<!-- ========================= -->
			<!-- SLIDER LABORATORIOS -->
			<!-- FUERA DEL COMPONENTE TABS -->
			<!-- ========================= -->

			<!--<div class="mt-5" id="servicios">

				<?php
				/*
				mostrarSliderRevolution(
					'https://www.atmosfera.unam.mx/secretaria-academica/vinculacion/',
					'Laboratorios'
				);*/
				?>

			</div>-->

		</div>
		

		<!-- RUOA -->
        <div class="col-12 col-md-4">
			<a href="https://ruoa.unam.mx/" target="_blank">	
				<div class="card shadow-sm h-100">				
					<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">					
						<h2 class="card-title">RUOA</h2>
						<p> Red Universitaria de Observatorios Atmosf&eacute;ricos </p>                  
					</div>					
				</div>
			</a>	
		</div>


        <!-- PEMBU -->
       <div class="col-12 col-md-4">
		   <a href="https://pembu.atmosfera.unam.mx/" target="_blank">	
				<div class="card shadow-sm h-100">					
					<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">					
					   <h2 class="card-title">PEMBU</h2>
					   <p>Programa de Estaciones Meteorol&oacute;gicas del Bachillerato Universitario</p>
					</div>						
				</div>
			</a>	
        </div>
			 <!-- REMA  -->
        <div class="col-12 col-md-4">
			<a href="https://rema.atmosfera.unam.mx/ " target="_blank">	
				<div class="card shadow-sm h-100">				
						<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
							<h2 class="card-title">REMA</h2>
							<p>Red Mexicana de Aerobiolog&iacute;a </p>
						</div>				
				</div>
			</a>	
		</div>
		
		<!-- PRESENTACION 2 -->
        <div class="col-12 col-md-4">
			<div class="card shadow-sm h-100">
				<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">
					<h2 class="card-title"><i class="bi bi-envelope-at-fill"></i></h2><br>
                    <p>Email</p>
                    <a href="mailto:<?= htmlspecialchars($unidad['correo']); ?>" style="text-decoration:none;color:#fff">
						<?= htmlspecialchars($unidad['correo']); ?>
					</a>
				</div>
			</div>
		</div>


        <!-- PRESENTACION 3 -->
       <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
					<h2 class="card-title"><i class="bi bi-telephone"></i></h2>
                    Tel. <?= htmlspecialchars($unidad['telefono']); ?><br>
					Ext.   <p> <?= htmlspecialchars($unidad['extension']); ?></p>
					Laboratorio: 5556224076
                </div>
            </div>
        </div>
			 <!-- PRESENTACION 1 -->
        <div class="col-12 col-md-4">
			<div class="card shadow-sm h-100">
				<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-medium">

					<h2 class="card-title">
						<i class="bi bi-geo-alt"></i>
					</h2>

					<p>Circuito Exterior s/n, Coyoacan, Ciudad Universitaria, 04510 Ciudad de México, CDMX.</p>

				</div>
			</div>
		</div>

		<!-------------------------------------------------
		--
		-- 						ENLACES                  --
		-------------------------------------------------->
		<!-- PRESENTACION 2 -->
        <div class="col-12 col-md-6">
			<div class="card shadow-sm h-100">
				<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
						<a
							href="<?= BASE_URL ?>ensenanza/convenios.php"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							CONVENIOS DE COLABORACI&Oacute;N
											</a>
                   
				</div>
			</div>
		</div>


        <!-- PRESENTACION 3 -->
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