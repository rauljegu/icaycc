<?php //

	include 'settings.php'; 
	$name =basename($_SERVER["PHP_SELF"]);	
	$directorio = basename(__DIR__);
	 include '../../includes/connect.php';
	include '../../../config/config_admin.php';										 
	$connect = $conn;
	$mensajeActualidad = '';
	
/* ==========================================
   ADMINISTRACIÓN DE ACTUALIDAD
   ========================================== */

/*if (session_status() === PHP_SESSION_NONE) {
    session_start();
}*/
require_once __DIR__ . '/../../includes/session_config.php';
// ==========================================
// ADMINISTRACIÓN DE USUARIOS
// ==========================================

$sqlUsuarios = "
    SELECT
        u.id,
        u.id_personal,
        u.name,
        u.paterno,
        u.materno,
        u.login,
        u.correo,
        u.role,
        u.activo,
        GROUP_CONCAT(
            DISTINCT a.nombre
            ORDER BY a.nombre
            SEPARATOR ', '
        ) AS areas,
GROUP_CONCAT(
    DISTINCT ua.id_area
    ORDER BY ua.id_area
    SEPARATOR ','
) AS areas_ids
    FROM users u
    LEFT JOIN cms_user_areas ua
        ON ua.id_usuario = u.id
    LEFT JOIN cms_areas a
        ON a.id_area = ua.id_area
    GROUP BY
        u.id,
        u.id_personal,
        u.name,
        u.paterno,
        u.materno,
        u.login,
        u.correo,
        u.role,
        u.activo
    ORDER BY u.id ASC
";

$resultUsuarios = $conn->query($sqlUsuarios);
// ==========================================
// PERSONAL DISPONIBLE PARA VINCULAR
// ==========================================

$sqlPersonalDisponible = "
    SELECT
        p.id_personal,
        p.nombres,
        p.apellido_paterno,
        p.apellido_materno,
        p.correo
    FROM personal p
    LEFT JOIN users u
        ON u.id_personal = p.id_personal
    WHERE u.id IS NULL
      AND p.activo = 1
    ORDER BY
        p.apellido_paterno,
        p.apellido_materno,
        p.nombres
";
// Token CSRF para administración de usuarios
if (empty($_SESSION['csrf_usuarios'])) {
    $_SESSION['csrf_usuarios'] = bin2hex(random_bytes(32));
}
$resultPersonalDisponible = $conn->query($sqlPersonalDisponible);
// ==========================================
// CATÁLOGO DE ÁREAS DEL CMS
// ==========================================

$sqlAreas = "
    SELECT id_area, codigo, nombre
    FROM cms_areas
    WHERE activo = 1
    ORDER BY nombre
";

$resultAreas = $conn->query($sqlAreas);

if (!$resultAreas) {
    die("Error al consultar áreas: " . $conn->error);
}

$areasDisponibles = [];

while ($area = $resultAreas->fetch_assoc()) {
    $areasDisponibles[] = $area;
}

if (!$resultPersonalDisponible) {
    die("Error al consultar personal: " . $conn->error);
}

$personalDisponible = [];

while ($persona = $resultPersonalDisponible->fetch_assoc()) {
    $personalDisponible[] = $persona;
}
if (!$resultUsuarios) {
    die("Error al consultar usuarios: " . $conn->error);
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
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
   
    <link href="../../assets/estilo.css" rel="stylesheet">
    <link href="../../assets/cms.css" rel="stylesheet">
</head>
<body>
	<nav class="navbar navbar-dark fixed-top" >
        <div class="container-fluid" id="menu-container">
            <?php 	include 'menu.php';
			?>
        </div>
    </nav>


<div class="container-fluid cms-shell content">
    <div class="cms-layout">

        <!-- Navegación lateral de las secciones públicas -->
        <aside class="cms-sidebar" aria-label="Navegación de secciones">
            <div class="cms-sidebar-title">Administración de contenidos</div>
						<nav class="cms-nav" id="cmsSectionNav">
			<button type="button" class="cms-nav-button active"
					data-section="usuarios" aria-current="page">
				<i class="fa-solid fa-users-gear"></i> Usuarios y permisos
			</button>
			</nav>
        </aside>

        <!-- Área principal de trabajo -->
        <main class="cms-main">

		<section class="cms-section active" id="cms-usuarios">
			<div class="cms-page-heading">
				<h1>USUARIOS Y PERMISOS</h1>
				<p>Administración de cuentas, roles, áreas y permisos del sistema ICAyCC.</p>
			</div>

			<div class="card shadow-sm">
				<div class="card-header d-flex justify-content-between align-items-center">
					<h2 class="h5 mb-0">Cuentas registradas</h2>

					<div class="d-flex align-items-center gap-2">
						<span class="badge bg-primary">
							<?= $resultUsuarios->num_rows ?> usuarios
						</span>

						<button type="button" class="btn btn-success btn-sm"
								id="btnNuevoUsuario">
							<i class="fa-solid fa-user-plus me-1"></i>
							Crear usuario
						</button>
					</div>
				</div>

				<div class="card-body">
					<div class="table-responsive">
						<table class="table table-hover table-striped align-middle">
							<thead class="table-dark">
								<tr>
									<th>ID</th>
									<th>Nombre</th>
									<th>Usuario</th>
									<th>Correo</th>
									<th>Rol</th>
									<th>Estado</th>
									<th>Áreas asignadas</th>
									<th>Acciones</th>
								</tr>
							</thead>
							<tbody>
								<?php while ($usuario = $resultUsuarios->fetch_assoc()): ?>
									<tr>
										<td><?= (int)$usuario['id'] ?></td>

										<td>
											<?= htmlspecialchars(
												trim($usuario['name'] . ' ' . $usuario['paterno'] . ' ' . $usuario['materno']),
												ENT_QUOTES,
												'UTF-8'
											) ?>
										</td>

										<td>
											<?= htmlspecialchars($usuario['login'], ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td>
											<?= htmlspecialchars($usuario['correo'], ENT_QUOTES, 'UTF-8') ?>
										</td>

										<td>
											<?= (int)$usuario['role'] === 1
												? 'Superadministrador'
												: 'Usuario' ?>
										</td>

										<td>
											<?= (int)$usuario['activo'] === 1
												? '<span class="badge bg-success">Activo</span>'
												: '<span class="badge bg-secondary">Inactivo</span>' ?>
										</td>

										<td>
											<?= htmlspecialchars(
												(int)$usuario['role'] === 1
													? 'Acceso global'
													: ($usuario['areas'] ?? 'Sin áreas asignadas'),
												ENT_QUOTES,
												'UTF-8'
											) ?>
										</td>
										<td>
											<button
												type="button"
												class="btn btn-primary btn-sm btnEditarUsuario"

												data-id="<?= (int)$usuario['id'] ?>"
												data-id-personal="<?= (int)($usuario['id_personal'] ?? 0) ?>"
												data-name="<?= htmlspecialchars($usuario['name'], ENT_QUOTES, 'UTF-8') ?>"
												data-paterno="<?= htmlspecialchars($usuario['paterno'], ENT_QUOTES, 'UTF-8') ?>"
												data-materno="<?= htmlspecialchars($usuario['materno'], ENT_QUOTES, 'UTF-8') ?>"
												data-login="<?= htmlspecialchars($usuario['login'], ENT_QUOTES, 'UTF-8') ?>"
												data-correo="<?= htmlspecialchars($usuario['correo'], ENT_QUOTES, 'UTF-8') ?>"
												data-role="<?= (int)$usuario['role'] ?>"
												data-activo="<?= (int)$usuario['activo'] ?>"
												data-areas="<?= htmlspecialchars($usuario['areas_ids'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
											>
												<i class="fa-solid fa-pen-to-square me-1"></i>
												Editar
											</button>
										</td>
									</tr>
								<?php endwhile; ?>
							</tbody>
						</table>
					</div>
				</div>
			</div>


			<!-- FORMULARIO DE NUEVO USUARIO -->
			<div class="card shadow-sm mt-4 d-none" id="formularioNuevoUsuario">

				<div class="card-header d-flex justify-content-between align-items-center">
					<h2 class="h5 mb-0" id="tituloFormularioUsuario">Crear nueva cuenta</h2>

					<button type="button" class="btn-close"
							id="cerrarFormularioUsuario"
							aria-label="Cerrar"></button>
				</div>

				<div class="card-body">

					<form id="formNuevoUsuario" method="POST"
						  action="usuarios_procesar.php">

						<input type="hidden" name="accion" id="accionUsuario" value="crear">
						<input type="hidden" name="id_usuario" id="idUsuario" value="">
						<input type="hidden" name="csrf_usuarios" value="<?= htmlspecialchars($_SESSION['csrf_usuarios'], ENT_QUOTES, 'UTF-8') ?>">
						<div class="mb-3">
							<label class="form-label">Vincular con personal</label>

							<select class="form-select" id="id_personal" name="id_personal">
								<option value="">Sin vinculación</option>

								<?php foreach ($personalDisponible as $persona): ?>
									<option
										value="<?= (int)$persona['id_personal'] ?>"
										data-nombres="<?= htmlspecialchars($persona['nombres'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
										data-paterno="<?= htmlspecialchars($persona['apellido_paterno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
										data-materno="<?= htmlspecialchars($persona['apellido_materno'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
										data-correo="<?= htmlspecialchars($persona['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

										<?= htmlspecialchars(
											trim($persona['apellido_paterno'] . ' ' .
												 $persona['apellido_materno'] . ' ' .
												 $persona['nombres']),
											ENT_QUOTES,
											'UTF-8'
										) ?>

									</option>
								<?php endforeach; ?>

							</select>
						</div>

						<div class="row">
							<div class="col-md-4 mb-3">
								<label class="form-label">Nombre(s)</label>
								<input type="text" class="form-control"
									   name="name" id="usuarioNombre" required>
							</div>

							<div class="col-md-4 mb-3">
								<label class="form-label">Apellido paterno</label>
								<input type="text" class="form-control"
									   name="paterno" id="usuarioPaterno" required>
							</div>

							<div class="col-md-4 mb-3">
								<label class="form-label">Apellido materno</label>
								<input type="text" class="form-control"
									   name="materno" id="usuarioMaterno" required>
							</div>
						</div>

						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Usuario de acceso</label>
								<input type="text" class="form-control"
									   name="login" required maxlength="250">
							</div>

							<div class="col-md-6 mb-3">
								<label class="form-label">Correo electrónico</label>
								<input type="email" class="form-control"
									   name="correo" id="usuarioCorreo"
									   required maxlength="255">
							</div>
						</div>

						<div class="mb-3">
							<label class="form-label">Contraseña</label>
							<input type="password" class="form-control"
								   name="password" id="usuarioPassword" minlength="12">
							<small class="text-muted" id="ayudaPassword">
								Mínimo 12 caracteres.
							</small>
						</div>

						<div class="row">
							<div class="col-md-6 mb-3">
								<label class="form-label">Rol</label>
								<select class="form-select" name="role" required>
									<option value="0">Usuario</option>
									<option value="1">Superadministrador</option>
								</select>
							</div>

							<div class="col-md-6 mb-3">
								<label class="form-label">Estado</label>
								<select class="form-select" name="activo" required>
									<option value="1">Activo</option>
									<option value="0">Inactivo</option>
								</select>
							</div>
						</div>
						
						<!-- ASIGNACIÓN DE ÁREAS -->
						<div class="card border-primary mb-4" id="contenedorPermisos">

							<div class="card-header">
								<strong>Áreas con acceso al CMS</strong>
							</div>

							<div class="card-body">

								<p class="text-muted">
									Selecciona las áreas a las que tendrá acceso el usuario.
									La asignación concede permisos para consultar, crear,
									editar, eliminar y publicar.
								</p>

								<?php foreach ($areasDisponibles as $area): ?>

									<div class="border rounded p-3 mb-2">

										<div class="form-check">

											<input
												class="form-check-input area-checkbox"
												type="checkbox"
												name="areas[<?= (int)$area['id_area'] ?>][asignada]"
												value="1"
												id="area_<?= (int)$area['id_area'] ?>">

											<label
												class="form-check-label fw-bold"
												for="area_<?= (int)$area['id_area'] ?>">

												<?= htmlspecialchars(
													$area['codigo'] === 'DIRECCION'
														? 'Dirección / Quiénes somos'
														: $area['nombre'],
													ENT_QUOTES,
													'UTF-8'
												) ?>

											</label>

										</div>

									</div>

								<?php endforeach; ?>

							</div>
						</div>
						<div class="d-flex justify-content-end gap-2">
							<button type="button" class="btn btn-secondary"
									id="cancelarNuevoUsuario">
								Cancelar
							</button>

							<button type="submit" class="btn btn-primary">
								<i class="fa-solid fa-floppy-disk me-1"></i>
								Guardar usuario
							</button>
						</div>

					</form>

				</div>
			</div>
		</section>

        </main>
    </div>
</div>

<?php include'footer.php';?>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>


<script>

document.addEventListener('DOMContentLoaded', function () {
	<?php
if (isset($_GET['response'])):

    $respuesta = json_decode($_GET['response'], true);

    if (is_array($respuesta) && isset($respuesta['message'])):
?>
    const Toast = Swal.mixin({
        toast: true,
        position: 'center',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.onmouseenter = Swal.stopTimer;
            toast.onmouseleave = Swal.resumeTimer;
        }
    });

    Toast.fire({
        icon: <?= json_encode(
            ($respuesta['status'] ?? '') === 'success'
                ? 'success'
                : 'warning'
        ) ?>,
        title: <?= json_encode(
            $respuesta['message'],
            JSON_UNESCAPED_UNICODE
        ) ?>
    });

<?php
    endif;
endif;
?>
	// ==========================================
// NOTIFICACIONES DE USUARIOS
// ==========================================

<?php if (!empty($_SESSION['mensaje_usuario'])): ?>
    Swal.fire({
        icon: <?= json_encode($_SESSION['mensaje_usuario']['tipo']) ?>,
        title: <?= json_encode(
            $_SESSION['mensaje_usuario']['tipo'] === 'success'
                ? 'Operación completada'
                : 'Atención'
        ) ?>,
        text: <?= json_encode($_SESSION['mensaje_usuario']['texto']) ?>,
        confirmButtonText: 'Aceptar'
    });
    <?php unset($_SESSION['mensaje_usuario']); ?>
<?php endif; ?>

<?php if (($_GET['usuario'] ?? '') === 'creado'): ?>
    Swal.fire({
        icon: 'success',
        title: 'Usuario creado',
        text: 'La cuenta se registró correctamente.',
        confirmButtonText: 'Aceptar'
    });
<?php elseif (($_GET['usuario'] ?? '') === 'actualizado'): ?>
    Swal.fire({
        icon: 'success',
        title: 'Usuario actualizado',
        text: 'Los datos y las áreas asignadas se actualizaron correctamente.',
        confirmButtonText: 'Aceptar'
    });
<?php endif; ?>
    const botones = document.querySelectorAll(
        '#cmsSectionNav [data-section]'
    );

    const secciones = document.querySelectorAll('.cms-section');

    // ==========================================
    // FUNCIÓN PARA ACTIVAR UNA SECCIÓN
    // ==========================================

    function activarSeccion(destino) {

        const panel = document.getElementById('cms-' + destino);

        // Si no existe el panel solicitado, mostrar Inicio
        if (!panel) {
            destino = 'inicio';
        }

        botones.forEach(function (boton) {

            const activo = boton.dataset.section === destino;

            boton.classList.toggle('active', activo);

            if (activo) {
                boton.setAttribute('aria-current', 'page');
            } else {
                boton.removeAttribute('aria-current');
            }

        });

        secciones.forEach(function (seccion) {

            seccion.classList.toggle(
                'active',
                seccion.id === 'cms-' + destino
            );

        });

    }

    // ==========================================
    // EVENTOS DEL MENÚ LATERAL
    // ==========================================

    botones.forEach(function (boton) {

        boton.addEventListener('click', function () {

            const destino = this.dataset.section;

            activarSeccion(destino);

            // Actualizar la URL sin recargar la página
            const url = new URL(window.location.href);

            url.searchParams.set('seccion', destino);

            history.replaceState(null, '', url);

        });

    });
	// ==========================================
// ACCESOS RÁPIDOS DE COMUNICACIÓN
// ==========================================

document.querySelectorAll('.cms-quick-link').forEach(function (enlace) {

    enlace.addEventListener('click', function (e) {

        e.preventDefault();

        const destino = this.dataset.target;

        // Activar Comunicación
        activarSeccion('comunicacion');

        // Actualizar URL
        const url = new URL(window.location.href);
        url.searchParams.set('seccion', 'comunicacion');
        url.hash = destino;
        history.replaceState(null, '', url);

        // Desplazarse al módulo
        requestAnimationFrame(function () {

            const elemento = document.getElementById(destino);

            if (elemento) {
                elemento.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }

            // Enfocar el campo de título al elegir Nueva publicación
            const campo = enlace.dataset.focus;

            if (campo) {
                setTimeout(function () {
                    const input = document.getElementById(campo);
                    if (input) input.focus();
                }, 500);
            }

        });

    });

});

    // ==========================================
    // RECUPERAR SECCIÓN AL CARGAR LA PÁGINA
    // ==========================================

    const parametros = new URLSearchParams(window.location.search);

    const seccionInicial = parametros.get('seccion') || 'inicio';

    activarSeccion(seccionInicial);

});

// ==========================================
// FORMULARIO DE CREACIÓN DE USUARIOS
// ==========================================

const btnNuevoUsuario = document.getElementById('btnNuevoUsuario');
const formularioUsuario = document.getElementById('formularioNuevoUsuario');
const formulario = document.getElementById('formNuevoUsuario');
const cerrarFormulario = document.getElementById('cerrarFormularioUsuario');
const cancelarFormulario = document.getElementById('cancelarNuevoUsuario');

const accionUsuario = document.getElementById('accionUsuario');
const idUsuario = document.getElementById('idUsuario');
const tituloFormulario = document.getElementById('tituloFormularioUsuario');
const passwordUsuario = document.getElementById('usuarioPassword');
const ayudaPassword = document.getElementById('ayudaPassword');

const selectorPersonal = document.getElementById('id_personal');
const selectorRol = formulario.querySelector('[name="role"]');
const selectorActivo = formulario.querySelector('[name="activo"]');

function mostrarFormularioUsuario() {
    formularioUsuario.classList.remove('d-none');
    formularioUsuario.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });
}

function ocultarFormularioUsuario() {
    formularioUsuario.classList.add('d-none');
}

function prepararNuevoUsuario() {
    formulario.reset();

    accionUsuario.value = 'crear';
    idUsuario.value = '';

    tituloFormulario.textContent = 'Crear nueva cuenta';
    passwordUsuario.required = true;
    passwordUsuario.value = '';
    ayudaPassword.textContent = 'Mínimo 12 caracteres.';

    selectorPersonal.disabled = false;

    document.querySelectorAll('.area-checkbox').forEach(area => {
        area.checked = false;
    });

    document.querySelectorAll('.permiso-checkbox').forEach(permiso => {
        permiso.checked = false;
    });

    actualizarPermisosPorRol();
    mostrarFormularioUsuario();
}

function prepararEdicionUsuario(boton) {
    const datos = boton.dataset;

    formulario.reset();

    accionUsuario.value = 'editar';
    idUsuario.value = datos.id;

    formulario.querySelector('[name="name"]').value = datos.name || '';
    formulario.querySelector('[name="paterno"]').value = datos.paterno || '';
    formulario.querySelector('[name="materno"]').value = datos.materno || '';
    formulario.querySelector('[name="login"]').value = datos.login || '';
    formulario.querySelector('[name="correo"]').value = datos.correo || '';

    selectorRol.value = datos.role;
    selectorActivo.value = datos.activo;

    tituloFormulario.textContent = 'Editar usuario';
    passwordUsuario.required = false;
    passwordUsuario.value = '';
    ayudaPassword.textContent =
        'Deja este campo vacío para conservar la contraseña actual.';

    // La vinculación con personal se conserva durante la edición.
    selectorPersonal.disabled = true;

    const areasAsignadas = (datos.areas || '')
        .split(',')
        .filter(Boolean);

    document.querySelectorAll('.area-checkbox').forEach(area => {
        area.checked = areasAsignadas.includes(
            area.id.replace('area_', '')
        );

        const bloque = area.closest('.border.rounded');

        bloque.querySelectorAll('.permiso-checkbox').forEach(permiso => {
            permiso.checked = area.checked;
        });
    });

    actualizarPermisosPorRol();
    mostrarFormularioUsuario();
}

btnNuevoUsuario.addEventListener('click', prepararNuevoUsuario);

document.querySelectorAll('.btnEditarUsuario').forEach(boton => {
    boton.addEventListener('click', function () {
        prepararEdicionUsuario(this);
    });
});

cerrarFormulario.addEventListener('click', ocultarFormularioUsuario);
cancelarFormulario.addEventListener('click', ocultarFormularioUsuario);

// Autocompletar datos desde el directorio de personal
//const selectorPersonal = document.getElementById('id_personal');

selectorPersonal.addEventListener('change', function () {

    const opcion = this.options[this.selectedIndex];

    if (!this.value) {
        document.getElementById('usuarioNombre').value = '';
        document.getElementById('usuarioPaterno').value = '';
        document.getElementById('usuarioMaterno').value = '';
        document.getElementById('usuarioCorreo').value = '';
        return;
    }

    document.getElementById('usuarioNombre').value =
        opcion.dataset.nombres || '';

    document.getElementById('usuarioPaterno').value =
        opcion.dataset.paterno || '';

    document.getElementById('usuarioMaterno').value =
        opcion.dataset.materno || '';

    document.getElementById('usuarioCorreo').value =
        opcion.dataset.correo || '';
});
// ==========================================
// CONTROL DE ÁREAS
// ==========================================

const contenedorPermisos = document.getElementById('contenedorPermisos');

function actualizarPermisosPorRol() {

    const esSuperadmin = selectorRol.value === '1';

    // El superadministrador tiene acceso global.
    // No necesita asignaciones individuales.
    contenedorPermisos.classList.toggle('d-none', esSuperadmin);

    document.querySelectorAll('.area-checkbox').forEach(function(area) {
        area.disabled = esSuperadmin;

        if (esSuperadmin) {
            area.checked = false;
        }
    });
}

selectorRol.addEventListener('change', actualizarPermisosPorRol);

// Estado inicial
actualizarPermisosPorRol();
</script>

</body>
</html>
	
