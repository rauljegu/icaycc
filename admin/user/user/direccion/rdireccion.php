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
					// Comprobar si existen registros
					if ($resultdir->num_rows > 0):

						

						while ($rowdir = $resultdir->fetch_assoc()):

							$cargo = $rowdir['Cargo'] ?? '';
							$rol = $rowdir['rol'] ?? '';
							$nombrec = $rowdir['nombre'] ?? '';
							$responsable = $rowdir['responsable'] ?? '';
							$idpd = $rowdir['ips'] ?? '';
							$idd = $rowdir['idd'] ?? '';
					?>

						<tr>
							<td><?= ucfirst(htmlspecialchars($rol)); ?></td>
							<td><?= ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?= ucfirst(htmlspecialchars($cargo)); ?></td>
							<td>
								<a class="btn btn-danger"
								   href="responsables.php?ok=2&area=1&idpd=<?= (int)$idpd; ?>&idd=<?= (int)$idd; ?>&resp=<?= urlencode($responsable); ?>"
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
							<td colspan="4"><center>Seleccione un responsable</center></td>
						</tr>

					<?php endif; ?>

				</tbody>
				</table>
			</div>
	<?php if($responsable === NULL):?>	

<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#aiaD"
    aria-expanded="false"
    aria-controls="aiaD">
   Seleccionar nuevo responsable
</button>

<div class="collapse" id="aiaD">
    <div class="card card-body">

        <form action="responsables.php?ok=1&area=1" method="POST">

            <input type="text" id="buscador"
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

                <tbody id="tablaCuerpo">
                    <?php
                    $npd = "SELECT p.nombre, p.id_personal
                            FROM personal p
                            WHERE p.id_personal 
							NOT IN (
                                SELECT pd.id_personal
                                FROM personal_direccion pd
                                WHERE pd.rol = 'responsable'
								)
                            AND p.id_tipo_personal = 1 AND p.activo = 1
                            ORDER BY p.nombre ASC";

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
