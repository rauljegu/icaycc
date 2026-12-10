<?php
		//include'settings.php';
	
		//echo $directorio;
		if(	$directorio != "user"){$lev ="../"; } else { $lev = "";} 
$mostrarMenuCompleto = false;

if (isset($_SESSION['role'])) {

    // Superadministrador
    if ((int)$_SESSION['role'] === 1) {
        $mostrarMenuCompleto = true;
    }

    // Usuarios normales con alguna de las áreas autorizadas
    elseif ((int)$_SESSION['role'] === 0) {

       $mostrarMenuCompleto =
    $chss->CanAccessArea('SECRETARIA_ADMINISTRATIVA') ||
    $chss->CanAccessArea('COMUNICACION') ||
    $chss->CanAccessArea('DIRECCION');
    }
}
?>
<?php
echo '<!-- ROLE: ' . var_export($_SESSION['role'] ?? 'NO DEFINIDO', true) . ' -->';
?>
 <div class="container">
    <nav  class="navbar navbar-expand-lg navbar-dark" >
   
        <div class="container-fluid">
			<h2 style="color:#fff">ICAyCC</h2>
			<p>    </p>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
			
				<ul class="navbar-nav me-auto nav-pills">

				<!--	<li class="nav-item">
						<a class="nav-link<?php // isset($active0) ? $active0 : ''; ?>"
						   href="<?php //$lev; ?>index.php">Inicio</a>
					</li>-->

					<li class="nav-item">
						<a class="nav-link <?= isset($active1) ? $active1 : ''; ?>"
						   href="<?=$lev;?>secciones.php">Secciones</a>
					</li>

					<?php if ($mostrarMenuCompleto): ?>

						<li class="nav-item">
							<a class="nav-link <?= isset($active2) ? $active2 : ''; ?>"
							   href="<?=$lev;?>personal.php">Personal</a>
						</li>

						<li class="nav-item">
							<a class="nav-link <?= isset($active3) ? $active3 : ''; ?>"
							   href="<?=$lev;?>adscripciones.php">Adscripciones</a>
						</li>

						<li class="nav-item">
							<a class="nav-link <?= isset($active4) ? $active4 : ''; ?>"
							   href="<?=$lev;?>responsables.php">Responsables</a>
						</li>

					<?php endif; ?>

				</ul>

                <ul class="navbar-nav">
                    <li class="nav-item active">
                        <a class="nav-link" href="#">Bienvenid@ <?php $ufunc->UserName(); ?></a>
                    </li>
                    <li class="nav-item">
                       <a class="nav-link" href="/admin/includes/logout.php">Cerrar Sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
</div>
