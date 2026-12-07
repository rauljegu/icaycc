<?php
    // La configuración y la validación de sesión deben ejecutarse antes de cualquier HTML.
    $name = basename($_SERVER['PHP_SELF']);
    require_once 'settings.php';
    require_once '../../includes/connect.php';
	$directorio = basename(__DIR__);
    $connect = $conn;
	// Obtener lista de personal
	$dir="SELECT p.id_personal AS NoPersonal, p.nombre, c.nombre AS Cargo, ps.id_direccion AS ips, ps.rol, d.responsable AS responsable, d.id_direccion AS idd 
	FROM personal p 
	INNER JOIN personal_direccion ps ON p.id_personal = ps.id_personal 
	INNER JOIN direccion d ON p.id_personal = d.responsable 
	INNER JOIN cargos c ON p.cargo = c.id_cargo 
	WHERE c.activo = 1 AND ps.rol = 'responsable' AND p.activo = 1 
	ORDER BY `p`.`nombre` ASC;
;";
	$resultdir = $connect->query($dir);

	$aca="SELECT p.id_personal AS NoPersonal, p.nombre, c.nombre AS Cargo, ps.id_personal_secretarias AS ips, ps.id_secretarias AS idd, ps.rol,s.nombre AS secretaria, s.responsable 
	FROM personal p 
	INNER JOIN personal_secretarias ps ON p.id_personal = ps.id_personal 
	INNER JOIN cargos c ON p.cargo = c.id_cargo 
	INNER JOIN secretarias s ON ps.id_secretarias=s.id_secretarias 
	WHERE ps.id_secretarias = 1 AND c.activo = 1 AND ps.rol = 'responsable' AND p.activo = 1 
	ORDER BY ps.rol ASC, `p`.`nombre` ASC
;";
	$resultaca = $connect->query($aca);

	$tec="SELECT p.id_personal AS NoPersonal, p.nombre, c.nombre AS Cargo, ps.id_personal_secretarias AS ips, ps.id_secretarias AS idd, ps.rol,s.nombre AS secretaria, s.responsable 
	FROM personal p 
	INNER JOIN personal_secretarias ps ON p.id_personal = ps.id_personal 
	INNER JOIN cargos c ON p.cargo = c.id_cargo 
	INNER JOIN secretarias s ON ps.id_secretarias=s.id_secretarias 
	WHERE ps.id_secretarias = 3 AND c.activo = 1 AND ps.rol = 'responsable' AND p.activo = 1 
	ORDER BY ps.rol ASC, `p`.`nombre` ASC";
	$resulttec = $connect->query($tec);

	$admin = "
	SELECT p.id_personal AS NoPersonal, p.nombre, c.nombre AS Cargo, ps.id_personal_secretarias AS ips, ps.id_secretarias AS idd, ps.rol,s.nombre AS secretaria, s.responsable 
	FROM personal p 
	INNER JOIN personal_secretarias ps ON p.id_personal = ps.id_personal 
	INNER JOIN cargos c ON p.cargo = c.id_cargo 
	INNER JOIN secretarias s ON ps.id_secretarias=s.id_secretarias 
	WHERE ps.id_secretarias = 2 AND c.activo = 1 AND ps.rol = 'responsable' AND (p.id_tipo_personal = 2 OR p.id_tipo_personal = 3) AND p.activo = 1 AND ps.id_subarea = 0 
	ORDER BY ps.rol ASC, `p`.`nombre` ASC;
							
";
	$resultadmin = $connect->query($admin);
							

	if ($resultdir === false) {
		die("Error en la consulta: " . $connect->error);
	}
	if ($resultaca === false) {
		die("Error en la consulta: " . $connect->error);
	}
	if ($resulttec === false) {
		die("Error en la consulta: " . $connect->error);
	}
	if ($resultadmin === false) {
		die("Error en la consulta: " . $connect->error);
	}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Perfil de usuario">
	<meta name="author" content="RdJG">
    <title><?= $name1 = ucfirst(substr($name, 0, -4));?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet"href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
   
    <link href="../../assets/estilo.css" rel="stylesheet">
</head>
<body>
	<nav class="navbar navbar-dark fixed-top" >
        <div class="container-fluid" id="menu-container">
            <?php 	include 'menu.php';
					include 'funciones1.php'; 
						switch ((int)($_GET['ok'] ?? 0)) {

    case 1:
        actualizarResponsableArea();
        break;

    case 2:
        eliminarResponsableArea();
        break;
}
			?>
        </div>
    </nav>


<div class="container mt-5 pt-5 content">

    <div class="row">
        <div class="col-md-12 mx-auto">

            <div class="accordion" id="acordeonInstitucional">

                <!-- DIRECCIÓN -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingDireccion">
                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseDireccion"
                                aria-expanded="false"
                                aria-controls="collapseDireccion">
                            Dirección
                        </button>
                    </h2>

                    <div id="collapseDireccion"
                         class="accordion-collapse collapse"
                         aria-labelledby="headingDireccion"
                         data-bs-parent="#acordeonInstitucional">

                        <div class="accordion-body">
                            <?php  include  'direccion/rdireccion.php'; ?>
                        </div>
                    </div>
                </div>

                <!-- SECRETARÍAS -->
                <div class="accordion-item">
                    <h1 class="accordion-header" id="headingSecretarias">
                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseSecretarias"
                                aria-expanded="false"
                                aria-controls="collapseSecretarias">
                            Secretarías
                        </button>
                    </h1>

                    <div id="collapseSecretarias"
                         class="accordion-collapse collapse"
                         aria-labelledby="headingSecretarias"
                         data-bs-parent="#acordeonInstitucional">

                        <div class="accordion-body">
                            <div class="card mb-3 bg-primary text-white">
                                <div class="card-header">
                                    <h2>Secretaría Académica</h2>
                                </div>
								
                                <?php include  'secretaria/racademica.php'; ?>
                            </div>
							<br>
							<br>
							<br>
                            <div class="card mb-3 bg-primary text-white">
                                <div class="card-header">
                                   <h2> Secretaría Administrativa</h2>
                                </div>
                                <?php include  'secretaria/radministrativa.php'; ?>
                            </div>
							<br>
							<br>
							<br>

                            <div class="card mb-3 bg-primary text-white">
                                <div class="card-header">
                                   <h2> Secretaría Técnica</h2>
                                </div>
                                <?php  include  'secretaria/rtecnica.php'; ?>
                            </div>

                        </div>
                    </div>
                </div>

                <!-- DEPARTAMENTOS -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingDepartamentos">
                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseDepartamentos"
                                aria-expanded="false"
                                aria-controls="collapseDepartamentos">
                            Departamentos
                        </button>
                    </h2>

                    <div id="collapseDepartamentos"
                         class="accordion-collapse collapse"
                         aria-labelledby="headingDepartamentos"
                         data-bs-parent="#acordeonInstitucional">

                        <div class="accordion-body">
                            <?php 
							// include  'departamentos/contenido.php'; 
							$departamentos = "SELECT id_departamento, nombre AS departamento FROM departamentos WHERE activo = 1 ORDER BY nombre ASC";
							$resultdepartamentos = $connect->query($departamentos);
							if ($resultdepartamentos === false) {
								die("Error en la consulta: " . $connect->error);
							}
							?>
							<?php 
							while ($rowdpto = $resultdepartamentos->fetch_assoc()):
							$nombreD = $rowdpto['departamento'] ?? '';
							$iddepto = $rowdpto['id_departamento'] ?? '';
							?>
							 <div class="card mb-3 bg-primary text-white">
                                <div class="card-header">
                                    <h2><?php echo ucfirst(htmlspecialchars($nombreD)); ?></h2>
                                </div>
								
                                <?php include  'departamento/rcontenido.php'; ?>
                            </div>
							<br>
							<br>
							<br>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>
				<script>
document.addEventListener("input", function(e) {

    // Identificar si el elemento es un buscador
    const buscador = e.target.closest("[data-filter-table]");

    if (!buscador) return;

    // Obtener la tabla correspondiente
    const idTabla = buscador.dataset.filterTable;
    const tabla = document.getElementById(idTabla);

    if (!tabla) return;

    // Obtener las columnas que se van a buscar
    const columnas = buscador.dataset.filterColumns
        .split(",")
        .map(Number);

    const filtro = buscador.value.trim().toLowerCase();

    // Recorrer las filas
    tabla.querySelectorAll("tr").forEach(fila => {

        const coincide = columnas.some(indice => {

            const celda = fila.cells[indice];

            return celda &&
                celda.textContent.toLowerCase().includes(filtro);

        });

        fila.style.display = coincide ? "" : "none";

    });

});
</script>
                <!-- GRUPOS -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingGrupos">
                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseGrupos"
                                aria-expanded="false"
                                aria-controls="collapseGrupos">
                            Grupos
                        </button>
                    </h2>

                    <div id="collapseGrupos"
                         class="accordion-collapse collapse"
                         aria-labelledby="headingGrupos"
                         data-bs-parent="#acordeonInstitucional">

                        <div class="accordion-body">
                            <?php // include  'grupos/contenido.php'; 
							$grupos = "SELECT id_grupo, nombre AS grupo FROM grupos WHERE activo = 1 ORDER BY nombre ASC";
							$resultgrupos = $connect->query($grupos);
							if ($resultgrupos === false) {
								die("Error en la consulta: " . $connect->error);
							}
							?>
							<?php 
							while ($rowgpo = $resultgrupos->fetch_assoc()):
							$nombreG = $rowgpo['grupo'] ?? '';
							$idgpo = $rowgpo['id_grupo'] ?? '';
							?>
							 <div class="card mb-3 bg-primary text-white">
                                <div class="card-header">
                                    <h2><?php echo ucfirst(htmlspecialchars($nombreG)); ?></h2>
                                </div>
								
                                <?php include  'grupos/rcontenido.php'; ?>
                            </div>
							<br>
							<br>
							<br>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

                <!-- UNIDADES DE APOYO -->
                <div class="accordion-item">
                    <h2 class="accordion-header" id="headingUnidades">
                        <button class="accordion-button collapsed"
                                type="button"
                                data-bs-toggle="collapse"
                                data-bs-target="#collapseUnidades"
                                aria-expanded="false"
                                aria-controls="collapseUnidades">
                            Unidades de apoyo
                        </button>
                    </h2>

                    <div id="collapseUnidades"
                         class="accordion-collapse collapse"
                         aria-labelledby="headingUnidades"
                         data-bs-parent="#acordeonInstitucional">

                        <div class="accordion-body">
                            <?php 
							// include  'unidades/contenido.php'; 
							$unidades = "SELECT id_unidades, nombre AS unidad FROM unidades WHERE activo = 1 AND id_unidades != 7 ORDER BY nombre ASC";
							$resultunidades = $connect->query($unidades);
							if ($resultunidades === false) {
								die("Error en la consulta: " . $connect->error);
							}
							?>
							<?php 
							while ($rowuni = $resultunidades->fetch_assoc()):
								$nombreU = $rowuni['unidad'] ?? '';
								$iduni = $rowuni['id_unidades'] ?? '';
								?>
								 <div class="card mb-3 bg-primary text-white">
									<div class="card-header">
										<h2><?php echo ucfirst(htmlspecialchars($nombreU)); ?></h2>
									</div>
									
									<?php include  'unidades/rcontenido.php'; ?>
								
								</div>
								<br>
								<br>
								<br>
                            <?php endwhile; ?>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>
</div>

	<?php include'footer.php';?>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
		 <script>
			// Filtrado en tiempo real
			document.getElementById("buscador").addEventListener("keyup", function() {
				let filtro = this.value.toLowerCase();
				let filas = document.querySelectorAll("#tablaCuerpo tr");

				filas.forEach(fila => {
					let nombre = fila.cells[0].textContent.toLowerCase();
					let correo = fila.cells[1].textContent.toLowerCase();

					if (nombre.includes(filtro) || correo.includes(filtro)) {
						fila.style.display = "";
					} else {
						fila.style.display = "none";
					}
				});
			});
		</script>
		<script>
			// Filtrado en tiempo real
			document.getElementById("buscador1").addEventListener("keyup", function() {
				let filtro = this.value.toLowerCase();
				let filas = document.querySelectorAll("#tablaCuerpo1 tr");

				filas.forEach(fila => {
					let nombre1 = fila.cells[0].textContent.toLowerCase();
					let correo1 = fila.cells[1].textContent.toLowerCase();

					if (nombre1.includes(filtro) || correo1.includes(filtro)) {
						fila.style.display = "";
					} else {
						fila.style.display = "none";
					}
				});
			});
			
		</script>
		<script>
			// Filtrado en tiempo real
			document.getElementById("buscador2").addEventListener("keyup", function() {
				let filtro = this.value.toLowerCase();
				let filas = document.querySelectorAll("#tablaCuerpo2 tr");

				filas.forEach(fila => {
					let nombre2 = fila.cells[0].textContent.toLowerCase();
					let correo2 = fila.cells[1].textContent.toLowerCase();

					if (nombre2.includes(filtro) || correo2.includes(filtro)) {
						fila.style.display = "";
					} else {
						fila.style.display = "none";
					}
				});
			});
			
		</script>
		<script>
			// Filtrado en tiempo real
			document.getElementById("buscador3").addEventListener("keyup", function() {
				let filtro = this.value.toLowerCase();
				let filas = document.querySelectorAll("#tablaCuerpo3 tr");

				filas.forEach(fila => {
					let nombre2 = fila.cells[0].textContent.toLowerCase();
					let correo2 = fila.cells[1].textContent.toLowerCase();

					if (nombre2.includes(filtro) || correo2.includes(filtro)) {
						fila.style.display = "";
					} else {
						fila.style.display = "none";
					}
				});
			});
			
		</script>
		<script>
			// Filtrado en tiempo real
			document.getElementById("buscador4").addEventListener("keyup", function() {
				let filtro = this.value.toLowerCase();
				let filas = document.querySelectorAll("#tablaCuerpo4 tr");

				filas.forEach(fila => {
					let nombre2 = fila.cells[0].textContent.toLowerCase();
					let correo2 = fila.cells[1].textContent.toLowerCase();

					if (nombre2.includes(filtro) || correo2.includes(filtro)) {
						fila.style.display = "";
					} else {
						fila.style.display = "none";
					}
				});
			});
			
		</script>
				<script>
			// Filtrado en tiempo real
			document.getElementById("buscador5").addEventListener("keyup", function() {
				let filtro = this.value.toLowerCase();
				let filas = document.querySelectorAll("#tablaCuerpo5 tr");

				filas.forEach(fila => {
					let nombre2 = fila.cells[0].textContent.toLowerCase();
					let correo2 = fila.cells[1].textContent.toLowerCase();

					if (nombre2.includes(filtro) || correo2.includes(filtro)) {
						fila.style.display = "";
					} else {
						fila.style.display = "none";
					}
				});
			});
			
		</script>

