<?php 
	$peruni="
	SELECT p.id_personal AS NoPersonal, p.nombre, pu.id AS ips, tp.tipo, pu.rol, u.nombre AS unidad, u.responsable 
	FROM personal p 
	INNER JOIN unidades u ON p.id_personal = u.responsable 
	INNER JOIN personal_unidades pu ON u.id_unidades = pu.id_unidades AND pu.id_personal = p.id_personal 
	LEFT JOIN tipo_personal tp ON p.id_tipo_personal = tp.id_tipo_personal
	WHERE p.activo = 1 AND pu.id_unidades = $iduni AND pu.id_subarea = 0 
	ORDER BY pu.rol ASC, p.nombre ASC;
;";
	$resultperuni= $connect->query($peruni);
	if ($resultperuni === false) {
		die("Error en la consulta: " . $connect->error);
	}
?>


<div class="card-body bg-light text-dark">                       					  
	<div class="d-grid gap-2">					
		<h2>
			Responsable
		</h2>						
			<div class="card card-body">
				<table class="table table-bordered">
					<thead class="table-dark">
						<tr>
							<th>Nombre</th>
							<th>Tipo</th>
							<th>Rol</th>							
							<th>Acciones</th>
						</tr>
					</thead>
					<tbody id="tablaCuerpoA<?=$iduni;?>">
						<?php 
							// Indicador de responsable
							$responsable = NULL;
							$idd = $iduni;
							// Comprobar si existen registros
					if ($resultperuni->num_rows > 0):

						//$responsable = NULL;
							while ($rowperdep = $resultperuni->fetch_assoc()): 
							$tipo = $rowperdep['tipo'] ?? '';
							$rol = $rowperdep['rol'] ?? '';
							$nombrec = $rowperdep['nombre'] ?? '';
							$responsable = $rowperdep['responsable'] ?? '';
							$idpd = $rowperdep['ips'] ?? '';
							//$idd = $rowtec['idd'] ?? '';
						?>
						<tr>
							<td><?php echo ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($tipo)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($rol)); ?></td>
							<td>
								<a class='btn btn-danger' href='responsables.php?ok=2&area=3&idpd=<?= (int)$idpd; ?>&idd=<?= (int)$idd; ?>&resp=<?= urlencode($responsable); ?>' style='text-decoration:none'>Quitar</a>	
																				
								
							</td>
						</tr>
						<?php endwhile; 	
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
    data-bs-target="#aia<?=$iduni;?>"
    aria-expanded="false"
    aria-controls="aia<?=$iduni;?>">
    Seleccionar nuevo responsable
</button>

<div class="collapse" id="aia<?=$iduni;?>">
    <div class="card card-body">
		<form action="responsables.php?ok=1&area=3&sa=<?=$iduni;?>" method="POST">
			<input type="text"    id="buscadorB<?=$iduni;?>" data-filter-table="tablaCuerpoB<?=$iduni;?>" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">	
				<div class="text-start">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-person-plus"></i>
                    Seleccionar como Responsable
                </button>
            </div>
			<h2>Integrantes de <?=$nombreU?></h2>
            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Seleccionar</th>
                        <th>Nombre</th>
                        <th>Tipo</th>
                      
                    </tr>
                </thead>

                <tbody id="tablaCuerpoB<?=$iduni;?>">
                    <?php
                    $npt = "
					SELECT p.nombre, p.id_personal, tp.tipo 
					FROM personal p 
					LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal 
					WHERE p.id_personal 
					 IN ( SELECT pu.id_personal FROM personal_unidades pu WHERE pu.id_unidades = $iduni  AND pu.id_subarea = 0) 
					AND p.activo = 1 AND (p.id_tipo_personal = 1 OR p.id_tipo_personal= 3 )ORDER BY p.nombre ASC;"
					
					
					;
				//	echo $npt;
                    $resultnpt = $connect->query($npt);

                    while ($rownpt = $resultnpt->fetch_assoc()):
                        $tipo = $rownpt['tipo'] ?? '';
                        $id = $rownpt['id_personal'];
                        $nombrec = $rownpt['nombre'] ?? '';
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

                        <td>
                            <?= ucfirst(htmlspecialchars($tipo)); ?>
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
