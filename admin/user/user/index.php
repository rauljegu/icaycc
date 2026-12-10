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
                        data-section="inicio" aria-current="page">
                    <i class="fa-solid fa-house"></i> Inicio
                </button>

</div>
            </nav>
        </aside>

        <!-- Área principal de trabajo -->
        <main class="cms-main">

            <section class="cms-section active" id="cms-inicio">
                <div class="cms-page-heading">
                    <h1>INICIO</h1>
                    <p>Administración de las secciones públicas del sitio del ICAyCC.</p>
                </div>
                <div class="cms-welcome">
                    <h2 class="h5 text-dark">
                        <i class="fa-regular fa-pen-to-square me-2"></i>
                        Bienvenido al administrador de contenidos
                    </h2>
                    <p class="mb-0 text-secondary">
                        Selecciona una sección del menú para consultar y editar
                        la información que se publica en el sitio web.
                    </p>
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

    // ==========================================
    // NOTIFICACIONES DEL INICIO DE SESIÓN
    // ==========================================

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
	
