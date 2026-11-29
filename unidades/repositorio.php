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

WHERE d.id_unidades = 11
";
//echo $sql;
$stmt = $pdo->prepare($sql);
$stmt->execute();

$unidad = $stmt->fetch(PDO::FETCH_ASSOC);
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
										<?= htmlspecialchars($unidad['descripcion']??''); ?>
									   <h1> <?= htmlspecialchars($unidad['nombre']); ?></h1>
									   <p>Responsable: <?= htmlspecialchars($unidad['grado_academico'].' '.$unidad['responsable_nombre']); ?></p>
									   <p> Teléfono: <?= htmlspecialchars($unidad['telefono']); ?></p>
									   <p> Correo: <?= htmlspecialchars($unidad['correo']); ?></p>
									</div>
								</div>

							</div>

						</div>

					</div>



					<!-- ================================= -->
					<!-- Que hacemos -->
					<!-- ================================= -->

					<div
						class="tab-pane fade  "
						id="nav-quienes"
						role="tabpanel"
						aria-labelledby="nav-quienes-tab"
						tabindex="0"
					>

						<div class="d-grid gap-4 mt-4">

							<!-- CARD 1 -->
							<div class="card shadow-sm">

								<div class="row g-0">

									<!-- IMAGEN -->
									<div class="col-md-4">
										<?php
											$imagen = __DIR__ . '/img/vinculacion.jpg';

											if (file_exists($imagen)) {
												$imagen = 'img/secretaria_adm.jpg';
											} else {
												$imagen = BASE_URL . 'assets/img/avatar.png';
											}
											?>
                                        <img
                                            src="<?= $imagen; ?>"
                                            class="img-fluid rounded-start
                                                   w-100 h-100 object-fit-cover"
                                            alt="Vinculaci&oacute;n"
                                        >
										

									</div>


									<!-- INFORMACIÓN -->
									<div class="col-md-8">

										<div class="card-body">

											<h3 class="card-title text-center">
												<?= htmlspecialchars($unidad['grado_academico']." ".$unidad["responsable_nombre"]); ?>
											</h3>
											<h4 class="text-center">Responsable de la Unidad <?=$unidad['nombre'];?></h4>

											<hr>
											<p class="card-text">
												<?=$unidad["semblanza"];?>
											</p>
											<p class="card-text">

												<strong>Contacto:</strong><br>

												Tel. <?= htmlspecialchars($unidad['telefono']); ?><br>
												Ext.   <p> <?= htmlspecialchars($unidad['extension']); ?></p>

											</p>


											<p class="card-text">

												<strong>Correo:</strong><br>

												<a
													href="mailto:<?= htmlspecialchars($unidad['correo']); ?>"
												>
												   <?= htmlspecialchars($unidad['correo']); ?>
												</a>

											</p>

										</div>

									</div>

								</div>

							</div>

						</div>

					</div>


					
				</div>

			</div>


		</div>
		

	

		<!-------------------------------------------------
		--
		-- 						ENLACES                  --
		-------------------------------------------------->

        <div class="col-12 col-md-4">
			<div class="card shadow-sm h-100">
				<div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
						<a
							href="https://geocris.unam.mx/collections/64ee8b7c-cc23-43da-b39b-961d080d51e1"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							Productos acad&eacute;micos
											</a>
                   
				</div>
			</div>
		</div>


        <!-- PRESENTACION 3 -->
       <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
					<a
							href="https://uniatmos.atmosfera.unam.mx/#/"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							UNIATMOS
											</a>
                </div>
            </div>
        </div>
		<!-- PRESENTACION 3 -->
       <div class="col-12 col-md-4">
            <div class="card shadow-sm h-100">
                <div class="card-body d-flex flex-column justify-content-center align-items-center text-center card-fondo-verde">
					<a
							href="https://satelites.atmosfera.unam.mx/"
							target="_blank"
							rel="noopener noreferrer"
							class="btn btn-primary boton-fondo-verde"
						>
							LANOT
											</a>
                </div>
            </div>
        </div>
			
      
	
    </div>

</div>


<?php require_once ROOT_PATH . '/includes/footer.php'; ?>