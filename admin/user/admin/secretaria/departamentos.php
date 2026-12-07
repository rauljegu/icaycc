<?php 
	$perdsua="SELECT p.id_personal AS NoPersonal, p.nombre, ps.id_personal_secretarias AS ips, ps.rol, c.nombre AS cargo 
	FROM personal p 
	INNER JOIN personal_secretarias ps ON p.id_personal = ps.id_personal 
	LEFT JOIN cargos c ON p.cargo = c.id_cargo 
	WHERE p.activo = 1 AND ps.id_secretarias = 2 AND ps.id_subarea = $idsua AND ps.id_dep_subarea = $iddsua
	ORDER BY c.id_cargo ASC, ps.rol ASC,`p`.`nombre` ASC;
;";
	$resultdsua= $connect->query($perdsua);
	if ($resultdsua === false) {
		die("Error en la consulta: " . $connect->error);
	}
?>


<div class="card-body bg-light text-dark">                       					  
	<div class="d-grid gap-2">					
		<button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#IntegrantesSUD<?=$iddsua;?>" aria-expanded="false" aria-controls="IntegrantesSUD<?=$iddsua;?>">
			 Integrantes de <?=$dsua;?>
		</button>					
		<div class="collapse" id="IntegrantesSUD<?=$iddsua;?>">
			<div class="card card-body">
				<!--<input type="text" id="buscadorA<?=$idsua;?>" class="form-control mb-3" placeholder="Buscar por nombre o correo ">-->
				<input type="text" id="buscadorDSUA<?=$iddsua;?>" data-filter-table="tablaCuerpoDSUA<?=$iddsua;?>" data-filter-columns="0,1,2" class="form-control mb-3" placeholder="Buscar por nombre, tipo o rol">
				<table class="table table-bordered">
					<thead class="table-dark">
						<tr>
							<th>Nombre</th>
							<th>Cargo</th>
							<th>Rol</th>							
							<th>Acciones</th>
						</tr>
					</thead>
					<tbody id="tablaCuerpoDSUA<?=$iddsua;?>">
						<?php 
							while ($rowdsua = $resultdsua->fetch_assoc()): 
							$tipo = $rowdsua['cargo'] ?? '';
							$rol = $rowdsua['rol'] ?? '';
							$nombrec = $rowdsua['nombre'] ?? '';
						?>
						<tr>
							<td><?php echo ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($tipo)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($rol)); ?></td>
							<td>
								<a class='btn btn-danger' href='adscripciones.php?ok=6&area=1&id=<?=$rowdsua["ips"];?>' style='text-decoration:none'>Quitar</a>												
								
							</td>
						</tr>
						<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>
	
<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#aiadSUD<?=$iddsua;?>"
    aria-expanded="false"
    aria-controls="aiadSUD<?=$iddsua;?>">
    Añadir Administrativo a <?=$dsua;?>
</button>

<div class="collapse" id="aiadSUD<?=$iddsua;?>">
    <div class="card card-body">

        <form action="adscripciones.php?ok=5&sec=2&sa=<?=$idsua;?>&dep=<?=$iddsua;?>&in=1&tp=2" method="POST">

           <!-- <input type="text" id="buscadorC<?=$idsua;?>" class="form-control mb-3" placeholder="Buscar por nombre">-->
			<input type="text" id="buscadorDSUC<?=$iddsua;?>" data-filter-table="tablaCuerpoDSUC<?=$iddsua;?>" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">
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
                        <th>Tipo</th>
                      
                    </tr>
                </thead>

                <tbody id="tablaCuerpoDSUC<?=$iddsua;?>">
                    <?php
                    $npt = "SELECT p.nombre, p.id_personal, tp.tipo 
					FROM personal p 
					LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal 
					WHERE p.id_personal 
					NOT IN ( SELECT pu.id_personal FROM personal_secretarias pu WHERE pu.id_secretarias = 2  AND pu.id_subarea = $idsua)  
					AND p.activo = 1 AND p.id_tipo_personal = 2 ORDER BY p.nombre ASC;";

                    $resultnpt = $connect->query($npt);

                    while ($rownpt = $resultnpt->fetch_assoc()):
                        $tipo = $rownpt['tipo'] ?? '';
                        $id = $rownpt['id_personal'];
                        $nombrec = $rownpt['nombre'] ?? '';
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
                            <?= ucfirst(htmlspecialchars($tipo)); ?>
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
	</div>
</div>
