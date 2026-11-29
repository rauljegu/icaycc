<div class="card-body bg-light text-dark">                       					  
	<div class="d-grid gap-2">					
		<button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#IntegrantesASA" aria-expanded="false" aria-controls="IntegrantesASA">
			 Integrantes
		</button>					
		<div class="collapse" id="IntegrantesASA">
			<div class="card card-body">
				<input type="text" id="buscadorASA" data-filter-table="tablaCuerpoASA" data-filter-columns="0,1,2" class="form-control mb-3" placeholder="Buscar por nombre, tipo o rol">
				<table class="table table-bordered">
					<thead class="table-dark">
						<tr>
							<th>Tipo</th>
							<th>Nombre</th>
							<th>Cargo</th>
							<th>Acciones</th>
						</tr>
					</thead>
					<tbody id="tablaCuerpoASA">
						<?php 
							while ($rowadm = $resultadmin->fetch_assoc()): 
							$cargo = $rowadm['Cargo'] ?? '';
							$rol = $rowadm['rol'] ?? '';
							//$nombre = trim(($rowasi['nombres'] ?? '') . ' ' . ($rowasi['apellido_paterno'] ?? '') . ' ' . ($rowasi['apellido_materno'] ?? ''));
							$nombrec = $rowadm['nombre'] ?? '';
						?>
						<tr>
							<td><?php echo ucfirst(htmlspecialchars($rol)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($cargo)); ?></td>
							<td>
								<a class='btn btn-danger' href='adscripciones.php?ok=6&area=1&id=<?=$rowadm["ips"];?>' style='text-decoration:none'>Quitar</a>												
								
							</td>
						</tr>
						<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>

<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#aiaSA"
    aria-expanded="false"
    aria-controls="aiaSA">
    Añadir integrante administrativo
</button>

<div class="collapse" id="aiaSA">
    <div class="card card-body">

        <form action="adscripciones.php?ok=8&area=1&sa=2&in=3&tp=2" method="POST">

            <input type="text"    id="buscadorBSA" data-filter-table="tablaCuerpoBSA" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">	
				<div class="text-start">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-person-plus"></i>
                    Añadir seleccionados
                </button>
            </div>
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Seleccionar</th>
                        <th>Nombre</th>
                        <th>Cargo</th>
                      
                    </tr>
                </thead>

                <tbody id="tablaCuerpoBSA">
                    <?php
                    $npa = "SELECT p.nombre, p.id_personal,
                                   c.nombre AS cargo
                            FROM personal p
                            LEFT JOIN cargos c
                                ON p.cargo = c.id_cargo
                            WHERE p.id_personal NOT IN (
                                SELECT ps.id_personal
                                FROM personal_secretarias ps
                                WHERE ps.id_secretarias = 2
                            )
                            AND p.id_tipo_personal = 2
                            ORDER BY p.nombre ASC";

                    $resultnpa = $connect->query($npa);

                    while ($rownpa = $resultnpa->fetch_assoc()):
                        $cargo = $rownpa['cargo'] ?? '';
                        $id = $rownpa['id_personal'];
                        $nombrec = $rownpa['nombre'] ?? '';
                    ?>

                    <tr>
                        <td>
                            <input type="checkbox"
                                name="personal[]"
                                value="<?= (int)$id; ?>">
                        </td>

                        <td>
                            <?= ucfirst(htmlspecialchars($nombrec)); ?>
                        </td>

                        <td>
                            <?= ucfirst(htmlspecialchars($cargo)); ?>
                        </td>

                        
                    </tr>

                    <?php endwhile; ?>
                </tbody>
            </table>

            <div class="text-end">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-person-plus"></i>
                    Añadir seleccionados
                </button>
            </div>

        </form>

    </div>
</div>
				
		<br>
		
		<?php 
			$subarea="SELECT id_subarea, subarea, id_area FROM subareas WHERE id_organigrama = 2 AND id_area = 2";
								$resultsubarea = $connect->query($subarea);
								if ($resultsubarea === false) {
									die("Error en la consulta: " . $connect->error);
								}
								while ($rowsubarea = $resultsubarea->fetch_assoc()):
									 $sua = $rowsubarea["subarea"];
									 $idsua = $rowsubarea["id_subarea"];

		?>
									<div class="card-header ">
										<h4><?php echo ucfirst(htmlspecialchars($sua)); ?></h4>
									</div>
							
								<?php
								if($sua !== "") { include'secretaria/subarea.php';}
								?>
									
								<?php endwhile; ?>
								
	</div>
</div>
