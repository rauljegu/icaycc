<div class="card-body bg-light text-dark">                       					  
	<div class="d-grid gap-2">					
		<h2>
			Responsable
		</h2>				
	
			<div class="card card-body">
				<table class="table table-bordered">
					<thead class="table-dark">
						<tr>
							<th>Tipo</th>
							<th>Nombre</th>
							<th>Cargo</th>
							<th>Acciones</th>
						</tr>
					</thead>
					<tbody id="tablaCuerpo">

					<?php
					// Indicador de responsable
						$responsable = NULL;
						$idd = 2;
					// Comprobar si existen registros
					if ($resultadmin->num_rows > 0):

						//$responsable = NULL;

						while ($rowadm = $resultadmin->fetch_assoc()):

							$cargo = $rowadm['Cargo'] ?? '';
							$rol = $rowadm['rol'] ?? '';
							$nombrec = $rowadm['nombre'] ?? '';
							$responsable = $rowadm['responsable'] ?? '';
							$idpd = $rowadm['ips'] ?? '';
							$idd = $rowadm['idd'] ?? '';
					?>

						<tr>
							<td><?= ucfirst(htmlspecialchars($rol)); ?></td>
							<td><?= ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?= ucfirst(htmlspecialchars($cargo)); ?></td>
							<td>
								<a class="btn btn-danger"
								   href="responsables.php?ok=2&area=2&idpd=<?= (int)$idpd; ?>&idd=<?= (int)$idd; ?>&resp=<?= urlencode($responsable); ?>"
								   style="text-decoration:none">
									Quitar
								</a>
							</td>
						</tr>

					<?php
						endwhile;

					else:
					?>

						<tr>
							<td colspan="4"><center>Seleccione nuevo responsable</center></td>
						</tr>

					<?php endif; ?>

				</tbody>
				</table>
			</div>
	<?php if($responsable === NULL):?>	

<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#resSAD"
    aria-expanded="false"
    aria-controls="resSAD">
   Seleccionar nuevo responsable
</button>

<div class="collapse" id="resSAD">
    <div class="card card-body">

        <form action="responsables.php?ok=1&area=2&sa=<?=$idd;?>" method="POST">

            <input type="text" id="buscador2"
                class="form-control mb-3"
                placeholder="Buscar por nombre">
				<div class="text-start">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-person-plus"></i>
                     Seleccionar como Responsable
                </button>
            </div>
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Seleccionar</th>
                        <th>Nombre</th>
                      
                    </tr>
                </thead>

                <tbody id="tablaCuerpo2">
                    <?php
                    $npd = "SELECT p.nombre, p.id_personal, c.nombre AS cargo 
					FROM personal p LEFT JOIN cargos c ON p.cargo = c.id_cargo 
					WHERE p.id_personal 
					NOT IN ( SELECT ps.id_personal FROM personal_secretarias ps WHERE ps.id_secretarias = 2 ) 
					AND (p.id_tipo_personal = 1 OR p.id_tipo_personal = 3) 
					ORDER BY p.nombre ASC;";

                    $resultnpd = $connect->query($npd);

                    while ($rownpd = $resultnpd->fetch_assoc()):
                        $cargo = $rownpd['cargo'] ?? '';
                        $id = $rownpd['id_personal'];
                        $nombrec = $rownpd['nombre'] ?? '';
                    ?>

                    <tr>
                        <td>
                            <input type="radio"
                                name="personal"
                                value="<?= (int)$id; ?>">
                        </td>

                        <td>
                            <?= ucfirst(htmlspecialchars($nombrec)); ?>
                        </td>                        
                    </tr>

                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="text-end">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-person-plus"></i>
                     Seleccionar como Responsable
                </button>
            </div>

        </form>

    </div>
</div>
	<?php endif; ?>			
		<br>
	</div>
</div>
