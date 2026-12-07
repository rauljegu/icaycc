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

WHERE u.id_unidades = 11 ORDER BY u.rol;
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
					<!-- Quienes -->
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
        alt="<?= htmlspecialchars($row['nombre'] ?? 'Personal de Repositorios', ENT_QUOTES, 'UTF-8'); ?>"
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