<?php 
	$persua="SELECT p.id_personal AS NoPersonal, p.nombre, p.id_tipo_personal, pu.id AS ips, tp.tipo, pu.rol,pu.id_subarea 
	FROM personal p 
	INNER JOIN personal_unidades pu ON p.id_personal = pu.id_personal
	LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal
	WHERE p.activo = 1 AND pu.id_unidades = $iduni AND pu.id_subarea = $idsua
	ORDER BY pu.rol ASC,`p`.`nombre` ASC;
;";
	$resultsua= $connect->query($persua);
	if ($resultsua === false) {
		die("Error en la consulta: " . $connect->error);
	}
?>


<div class="card-body bg-light text-dark">                       					  
	<div class="d-grid gap-2">					
		<button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#IntegrantesSU<?=$idsua;?>" aria-expanded="false" aria-controls="IntegrantesSU<?=$idsua;?>">
			 Integrantes de la Unidad
		</button>					
		<div class="collapse" id="IntegrantesSU<?=$idsua;?>">
			<div class="card card-body">
				<!--<input type="text" id="buscadorA<?=$idsua;?>" class="form-control mb-3" placeholder="Buscar por nombre o correo ">-->
				<input type="text" id="buscadorSUA<?=$idsua;?>" data-filter-table="tablaCuerpoSUA<?=$idsua;?>" data-filter-columns="0,1,2" class="form-control mb-3" placeholder="Buscar por nombre, tipo o rol">
				<table class="table table-bordered">
					<thead class="table-dark">
						<tr>
							<th>Nombre</th>
							<th>Tipo</th>
							<th>Rol</th>							
							<th>Acciones</th>
						</tr>
					</thead>
					<tbody id="tablaCuerpoSUA<?=$idsua;?>">
						<?php 
							while ($rowsua = $resultsua->fetch_assoc()): 
							$tipo = $rowsua['tipo'] ?? '';
							$rol = $rowsua['rol'] ?? '';
							$nombrec = $rowsua['nombre'] ?? '';
						?>
						<tr>
							<td><?php echo ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($tipo)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($rol)); ?></td>
							<td>
								<a class='btn btn-danger' href='adscripciones.php?ok=6&area=2&id=<?=$rowsua["ips"];?>' style='text-decoration:none'>Quitar</a>												
								
							</td>
						</tr>
						<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>
<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#aiaSU<?=$idsua;?>"
    aria-expanded="false"
    aria-controls="aiaSU<?=$idsua;?>">
    Añadir Acad&eacute;mico a la Unidad
</button>

<div class="collapse" id="aiaSU<?=$idsua;?>">
    <div class="card card-body">

        <form action="adscripciones.php?ok=7&uni=<?=$iduni;?>&sa=<?=$idsua;?>&in=2&tp=1" method="POST">

           <!-- <input type="text" id="buscadorB<?=$idsua;?>" class="form-control mb-3" placeholder="Buscar por nombre">-->
			<input type="text"    id="buscadorSUB<?=$idsua;?>" data-filter-table="tablaCuerpoSUB<?=$idsua;?>" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">	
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

                <tbody id="tablaCuerpoSUB<?=$idsua;?>">
                    <?php
                    $npt = "SELECT p.nombre, p.id_personal, tp.tipo 
					FROM personal p 
					LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal 
					WHERE p.id_personal 
					NOT IN ( SELECT pu.id_personal FROM personal_unidades pu WHERE pu.id_unidades = $iduni  AND pu.id_subarea = $idsua) 
					AND p.activo = 1 AND p.id_tipo_personal = 1 ORDER BY p.nombre ASC;";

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
	
<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#aiadSU<?=$idsua;?>"
    aria-expanded="false"
    aria-controls="aiadSU<?=$idsua;?>">
    Añadir Administrativo a la Unidad
</button>

<div class="collapse" id="aiadSU<?=$idsua;?>">
    <div class="card card-body">

        <form action="adscripciones.php?ok=7&uni=<?=$iduni;?>&sa=<?=$idsua;?>&in=3&tp=2" method="POST">

           <!-- <input type="text" id="buscadorC<?=$idsua;?>" class="form-control mb-3" placeholder="Buscar por nombre">-->
			<input type="text" id="buscadorSUC<?=$idsua;?>" data-filter-table="tablaCuerpoSUC<?=$idsua;?>" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">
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

                <tbody id="tablaCuerpoSUC<?=$idsua;?>">
                    <?php
                    $npt = "SELECT p.nombre, p.id_personal, tp.tipo 
					FROM personal p 
					LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal 
					WHERE p.id_personal 
					NOT IN ( SELECT pu.id_personal FROM personal_unidades pu WHERE pu.id_unidades = $iduni  AND pu.id_subarea = $idsua)  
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
