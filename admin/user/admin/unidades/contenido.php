<?php 
	$peruni="SELECT p.id_personal AS NoPersonal, p.nombre, p.id_tipo_personal, pu.id AS ips, tp.tipo, pu.rol,pu.id_subarea 
	FROM personal p 
	INNER JOIN personal_unidades pu ON p.id_personal = pu.id_personal
	LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal
	WHERE p.activo = 1 AND pu.id_unidades = $iduni AND pu.id_subarea = 0
	ORDER BY pu.rol ASC,`p`.`nombre` ASC;
;";
	$resultperuni= $connect->query($peruni);
	if ($resultperuni === false) {
		die("Error en la consulta: " . $connect->error);
	}
?>


<div class="card-body bg-light text-dark">                       					  
	<div class="d-grid gap-2">					
		<button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#IntegrantesU<?=$iduni;?>" aria-expanded="false" aria-controls="IntegrantesU<?=$iduni;?>">
			 Integrantes de la Unidad
		</button>					
		<div class="collapse" id="IntegrantesU<?=$iduni;?>">
			<div class="card card-body">
				<!--<input type="text" id="buscadorA<?=$iduni;?>" class="form-control mb-3" placeholder="Buscar por nombre o correo ">-->
				<input type="text" id="buscadorUA<?=$iduni;?>" data-filter-table="tablaCuerpoUA<?=$iduni;?>" data-filter-columns="0,1,2" class="form-control mb-3" placeholder="Buscar por nombre, tipo o rol">
				<table class="table table-bordered">
					<thead class="table-dark">
						<tr>
							<th>Nombre</th>
							<th>Tipo</th>
							<th>Rol</th>							
							<th>Acciones</th>
						</tr>
					</thead>
					<tbody id="tablaCuerpoUA<?=$iduni;?>">
						<?php 
							while ($rowperuni = $resultperuni->fetch_assoc()): 
							$tipo = $rowperuni['tipo'] ?? '';
							$rol = $rowperuni['rol'] ?? '';
							$nombrec = $rowperuni['nombre'] ?? '';
						?>
						<tr>
							<td><?php echo ucfirst(htmlspecialchars($nombrec)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($tipo)); ?></td>
							<td><?php echo ucfirst(htmlspecialchars($rol)); ?></td>
							<td>
								<a class='btn btn-danger' href='adscripciones.php?ok=6&area=2&id=<?=$rowperuni["ips"];?>' style='text-decoration:none'>Quitar</a>												
								
							</td>
						</tr>
						<?php endwhile; ?>
					</tbody>
				</table>
			</div>
		</div>
<button class="btn btn-primary" type="button"
    data-bs-toggle="collapse"
    data-bs-target="#aiaU<?=$iduni;?>"
    aria-expanded="false"
    aria-controls="aiaU<?=$iduni;?>">
    Añadir Acad&eacute;mico a la Unidad
</button>

<div class="collapse" id="aiaU<?=$iduni;?>">
    <div class="card card-body">

        <form action="adscripciones.php?ok=8&area=2&sa=<?=$iduni;?>&in=2&tp=1" method="POST">

           <!-- <input type="text" id="buscadorB<?=$iduni;?>" class="form-control mb-3" placeholder="Buscar por nombre">-->
			<input type="text"    id="buscadorUB<?=$iduni;?>" data-filter-table="tablaCuerpoUB<?=$iduni;?>" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">	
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

                <tbody id="tablaCuerpoUB<?=$iduni;?>">
                    <?php
                    $npt = "SELECT p.nombre, p.id_personal, tp.tipo 
					FROM personal p 
					LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal 
					WHERE p.id_personal 
					NOT IN ( SELECT pu.id_personal FROM personal_unidades pu WHERE pu.id_unidades = $iduni  AND pu.id_subarea = 0) 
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
    data-bs-target="#aiadU<?=$iduni;?>"
    aria-expanded="false"
    aria-controls="aiadU<?=$iduni;?>">
    Añadir Administrativo a la Unidad
</button>

<div class="collapse" id="aiadU<?=$iduni;?>">
    <div class="card card-body">

        <form action="adscripciones.php?ok=8&area=2&sa=<?=$iduni;?>&in=3&tp=2" method="POST">

           <!-- <input type="text" id="buscadorC<?=$iduni;?>" class="form-control mb-3" placeholder="Buscar por nombre">-->
			<input type="text" id="buscadorUC<?=$iduni;?>" data-filter-table="tablaCuerpoUC<?=$iduni;?>" data-filter-columns="1,2" class="form-control mb-3" placeholder="Buscar por nombre o tipo">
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

                <tbody id="tablaCuerpoUC<?=$iduni;?>">
                    <?php
                    $npt = "SELECT p.nombre, p.id_personal, tp.tipo 
					FROM personal p 
					LEFT JOIN tipo_personal tp ON p.id_tipo_personal=tp.id_tipo_personal 
					WHERE p.id_personal 
					NOT IN ( SELECT pu.id_personal FROM personal_unidades pu WHERE pu.id_unidades = $iduni  AND pu.id_subarea = 0)  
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
