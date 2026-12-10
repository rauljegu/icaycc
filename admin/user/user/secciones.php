<?php //

	include 'settings.php'; 
	$name =basename($_SERVER["PHP_SELF"]);	
	$directorio = basename(__DIR__);
	// ==========================================
	// PERMISOS DEL APARTADO QUIÉNES SOMOS
	// ==========================================

	// Áreas autorizadas para administrar este apartado
	$areasQuienesSomos = [
		'DIRECCION',
		'SECRETARIA_ACADEMICA',
		'COMUNICACION'
	];

	// Comprobar si puede consultar el apartado
	$puedeVerQuienesSomos = false;

	// Comprobar si puede editar el apartado
	$puedeEditarQuienesSomos = false;

	foreach ($areasQuienesSomos as $area) {

		if ($chss->CanAccessArea($area, 'puede_ver')) {
			$puedeVerQuienesSomos = true;
		}

		if ($chss->CanAccessArea($area, 'puede_editar')) {
			$puedeEditarQuienesSomos = true;
		}
	}
	 include '../../includes/connect.php';
	include '../../../config/config_admin.php';										 
	$connect = $conn;
	$mensajeActualidad = '';
	require_once __DIR__ . '/actualidad_procesar.php';
	require_once __DIR__ . '/direccion_procesar.php';
	require_once __DIR__ . '/transparencia_procesar.php';
	require_once __DIR__ . '/cms/academica_procesar.php';
	require_once __DIR__ . '/cms/academica_actas_procesar.php';
	require_once __DIR__ . '/cms/administrativa_procesar.php';
	require_once __DIR__ . '/cms/tecnica_procesar.php';
	require_once __DIR__ . '/cms/investigacion_procesar.php';
	require_once __DIR__ . '/cms/educacion_procesar.php';
	require_once __DIR__ . '/cms/vinculacion_procesar.php';
/* ==========================================
   ADMINISTRACIÓN DE ACTUALIDAD
   ========================================== */

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../../includes/session_config.php';
}
	
	// Obtener lista de personal
	$asi="SELECT * FROM personal ORDER BY activo DESC, nombres ASC, nombre ASC, apellido_paterno ASC, apellido_materno ASC; ";
	$resultasi = $connect->query($asi);
	

	if ($resultasi === false) {
		die("Error en la consulta: " . $connect->error);
	}
require_once __DIR__ . '/agenda_admin.php';
require_once __DIR__ . '/cms/comunicacion_procesar.php';
require_once __DIR__ . '/cms/comunicacion_enlaces_procesar.php';
require_once __DIR__ . '/cms/comunicacion_descargables_procesar.php';
require_once __DIR__ . '/cms/publicaciones_procesar.php';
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
					include 'funciones1.php'; 
						if(isset($_GET["ok"]) ){
							if($_GET["ok"] == 1 ){
							activar();
							}
							if($_GET["ok"] == 2 ){	
								desactivar();
							}
						}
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
						data-section="inicio" aria-current="page">
					<i class="fa-solid fa-house"></i> Inicio
				</button>

				<?php if ($chss->CanAccessSection('quienes-somos')): ?>
					<button type="button" class="cms-nav-button"
							data-section="quienes-somos">
						<i class="fa-solid fa-users"></i> Quiénes somos
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('secretaria-academica')): ?>
					<button type="button" class="cms-nav-button"
							data-section="secretaria-academica">
						<i class="fa-solid fa-building-columns"></i> Secretaría Académica
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('secretaria-administrativa')): ?>
					<button type="button" class="cms-nav-button"
							data-section="secretaria-administrativa">
						<i class="fa-solid fa-building-columns"></i> Secretaría Administrativa
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('secretaria-tecnica')): ?>
					<button type="button" class="cms-nav-button"
							data-section="secretaria-tecnica">
						<i class="fa-solid fa-building-columns"></i> Secretaría Técnica
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('investigacion')): ?>
					<button type="button" class="cms-nav-button"
							data-section="investigacion">
						<i class="fa-solid fa-flask"></i> Investigación
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('educacion')): ?>
					<button type="button" class="cms-nav-button"
							data-section="educacion">
						<i class="fa-solid fa-graduation-cap"></i> Educación
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('vinculacion')): ?>
					<button type="button" class="cms-nav-button"
							data-section="vinculacion">
						<i class="fa-solid fa-handshake"></i> Vinculación
					</button>
				<?php endif; ?>

				<?php if ($chss->CanAccessSection('comunicacion')): ?>
					<div class="cms-nav-group">

						<button type="button" class="cms-nav-button"
								data-section="comunicacion">
							<i class="fa-solid fa-bullhorn"></i> Comunicación
						</button>

						<div class="cms-nav-submenu">

							<a href="#actualidad-admin" class="cms-quick-link"
							   data-target="actualidad-admin">
								<i class="fa-regular fa-images"></i>
								Actualidad
							</a>

							<a href="#agendaAdmin" class="cms-quick-link"
							   data-target="agendaAdmin">
								<i class="fa-regular fa-calendar-days"></i>
								Agenda
							</a>

							<a href="#publicacionesAdmin" class="cms-quick-link"
							   data-target="publicacionesAdmin"
							   data-focus="pubNuevoTitulo">
								<i class="fa-solid fa-file-circle-plus"></i>
								Nueva publicación
							</a>

						</div>
					</div>
				<?php endif; ?>

			</nav>
       </aside>

        <!-- Área principal de trabajo -->
        <main class="cms-main">

            <section class="cms-section active" id="cms-inicio">
                <div class="cms-page-heading">
                    <h1>Escritorio de contenidos</h1>
                    <p>Administración de las secciones públicas del sitio del ICAyCC.</p>
                </div>
                <div class="cms-welcome">
                    <h2 class="h5 text-dark">
                        <i class="fa-regular fa-pen-to-square me-2"></i>
                        Bienvenido al administrador de contenidos
                    </h2>
                    <p class="mb-0 text-secondary">
                        Selecciona una sección del menú lateral para consultar y editar
                        la información que se publica en el sitio web.
                    </p>
                </div>
            </section>

            
			<section class="cms-section" id="cms-quienes-somos">

				<div class="cms-page-heading">
					<h1>Quiénes somos</h1>
					<p>Administración de la información institucional.</p>
				</div>

				<?php include __DIR__ . '/quienes_somos_admin.php'; ?>
			<br>
			<br>
					<div class="cms-page-heading">
						<h1>Dirección</h1>
						<p>Administración de la información de la Dirección del ICAyCC.</p>
					</div>

					<?php include __DIR__ . '/direccion_admin.php'; ?><br>
			<br>
					<div class="cms-page-heading">
						<h1>Transparencia</h1>
						
					</div>

					<?php include __DIR__ . '/transparencia_admin.php'; ?>
				

			</section>


            <section class="cms-section" id="cms-secretaria-academica">

				<div class="cms-page-heading">
					<h1>Secretaría Académica</h1>
					<p>Administración de los contenidos de la Secretaría Académica.</p>
				</div>

				<?php include __DIR__ . '/cms/academica_admin.php'; ?>
				<?php include __DIR__ . '/cms/academica_actas_admin.php'; ?>

			</section>

			<section class="cms-section" id="cms-secretaria-administrativa">
                <div class="cms-page-heading">
                    <h1>Secretaría Administrativa</h1>
                    <p>Administración de la información general de las secretarías del Instituto.</p>
                </div>
                <?php include __DIR__ . '/cms/administrativa_admin.php'; ?>
            </section> 
			
			<section class="cms-section" id="cms-secretaria-tecnica">
                <div class="cms-page-heading">
                    <h1>Secretaría Técnica</h1>
                    <p>Administración de la información general de las secretarías del Instituto.</p>
                </div>
               <?php include __DIR__ . '/cms/tecnica_admin.php'; ?>
            </section>

			<section class="cms-section" id="cms-investigacion">
    <div class="cms-page-heading">
        <h1>Investigación</h1>
        <p>Administración de departamentos, grupos, laboratorios y unidades de apoyo.</p>
    </div>

    <?php include __DIR__ . '/cms/investigacion_admin.php'; ?>
</section>

            <section class="cms-section" id="cms-educacion">
				<div class="cms-page-heading">
					<h1>Educación Continua</h1>
					<p>Administración de los contenidos de Educación Continua.</p>
				</div>

				<?php include __DIR__ . '/cms/educacion_admin.php'; ?>
			</section>

           <section class="cms-section" id="cms-vinculacion">
    <div class="cms-page-heading">
        <h1>Unidad de Vinculación</h1>
        <p>Administración de los contenidos de Vinculación.</p>
    </div>

    <?php include __DIR__ . '/cms/vinculacion_admin.php'; ?>
</section>

            <section class="cms-section" id="cms-comunicacion">
                <div class="cms-page-heading">
                    <h1>Unidad de Comunicación</h1>
                    <p>Administración de los contenidos de Comunicación.</p>
                </div>
				<?php include __DIR__ . '/cms/comunicacion_admin.php'; ?>
				<?php include __DIR__ . '/cms/comunicacion_enlaces_admin.php'; ?>
				<?php include __DIR__ . '/cms/comunicacion_descargables_admin.php'; ?>
                <!-- Se conservan los módulos existentes de Actualidad y Agenda -->
                <?php include __DIR__ . '/actualidad_admin.php'; ?>
                <?php include __DIR__ . '/agenda_admin_vista.php'; ?>
				<?php include __DIR__ . '/cms/publicaciones_admin.php'; ?>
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

</script>

</body>
</html>
		 <script>
		/*	// Filtrado en tiempo real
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
			 // Mostrar notificación si hay éxito en el registro
			const urlParams = new URLSearchParams(window.location.search);
			if (urlParams.has('success')) {
				Swal.fire({
					toast: true,
					position: "top-end",
					icon: "success",
					title: "Asistencia registrada con éxito",
					showConfirmButton: false,
					timer: 3000
				});
			}
			if (urlParams.has('error')) {
				Swal.fire({
					toast: true,
					position: "top-end",
					icon: "error",
					title: "Error al registrar asistencia",
					showConfirmButton: false,
					timer: 3000
				});
			}*/
		</script>
		<script>

// Vista previa de imagen

document.getElementById('imagenActualidad')
.addEventListener('change', function() {

    const archivo = this.files[0];

    const preview = document.getElementById('previewActualidad');

    if (archivo) {

        preview.src = URL.createObjectURL(archivo);

        preview.style.display = 'inline-block';

    } else {

        preview.style.display = 'none';

    }

});


// Validación de fechas

const fechaInicio = document.getElementById('fechaPublicacion');

const fechaFin = document.getElementById('fechaDespublicacion');

fechaInicio.addEventListener('change', function() {

    fechaFin.min = this.value;

    if (fechaFin.value && fechaFin.value < this.value) {

        fechaFin.value = '';

    }

});

fechaFin.addEventListener('change', function() {

    if (
        this.value &&
        fechaInicio.value &&
        this.value < fechaInicio.value
    ) {

        Swal.fire({
            icon: 'warning',
            title: 'Fecha incorrecta',
            text: 'La fecha final no puede ser anterior a la fecha inicial.'
        });

        this.value = '';

    }

});


// Notificaciones

<?php if (is_array($mensajeActualidad)): ?>

Swal.fire({
    toast: true,
    position: 'top-end',
    icon: <?= json_encode($mensajeActualidad['tipo'] ?? 'success') ?>,
    title: <?= json_encode($mensajeActualidad['texto'] ?? '') ?>,
    showConfirmButton: false,
    timer: 3500
});

<?php elseif (!empty($mensajeActualidad)): ?>

Swal.fire({
    icon: 'error',
    title: 'Error',
    text: <?= json_encode($mensajeActualidad) ?>
});

<?php endif; ?>

</script>

