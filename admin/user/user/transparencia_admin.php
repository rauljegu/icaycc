
<?php
/*
|--------------------------------------------------------------------------
| MÓDULO ADMINISTRATIVO DE TRANSPARENCIA
|--------------------------------------------------------------------------
| Requiere la conexión MySQLi $connect.
*/

if (!isset($connect) || !($connect instanceof mysqli)) {
    echo '<div class="alert alert-danger">
        No hay conexión disponible.
    </div>';
    return;
}
// Generar token CSRF para Transparencia
if (empty($_SESSION['csrf_transparencia'])) {
    $_SESSION['csrf_transparencia'] = bin2hex(random_bytes(32));
}

// Determinar acceso mediante permisos dinámicos
$puedeEditarTransparencia = isset($chss) &&
    $chss->CanAccessSection('quienes-somos');

if (!function_exists('hTransparencia')) {
    function hTransparencia($valor): string
    {
        return htmlspecialchars(
            (string)($valor ?? ''),
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// Recuperar el texto introductorio
$sqlTransparencia = "
    SELECT id_texto, contenido
    FROM transparencia_textos
    WHERE identificador = 'introduccion'
      AND activo = 1
    LIMIT 1
";

$resultTransparencia = $connect->query($sqlTransparencia);

if (!$resultTransparencia) {
    error_log('Error al consultar transparencia_textos: ' . $connect->error);
    $textoIntroduccion = '';
} else {
    $registroTransparencia = $resultTransparencia->fetch_assoc();
    $textoIntroduccion = $registroTransparencia['contenido'] ?? '';
}

// Mensaje de resultado
$estadoTransparencia = $_GET['transparencia'] ?? '';
?>

<!-- INFORMACIÓN GENERAL -->
<div class="card shadow-sm mb-4">

    <div class="card-header">
        <i class="fa-solid fa-scale-balanced me-2"></i>
        Información de Transparencia
    </div>

    <div class="card-body">

        <?php if ($estadoTransparencia === 'actualizado'): ?>

            <div class="alert alert-success alert-dismissible fade show">
                El texto de presentación se actualizó correctamente.
                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>

        <?php elseif ($estadoTransparencia === 'error'): ?>

            <div class="alert alert-danger alert-dismissible fade show">
                No fue posible actualizar el texto.
                <button type="button" class="btn-close"
                        data-bs-dismiss="alert"></button>
            </div>

        <?php endif; ?>

        <form
            action="<?= hTransparencia($_SERVER['PHP_SELF']) ?>?seccion=transparencia"
            method="POST"
        >

            <input
                type="hidden"
                name="accion_transparencia"
                value="actualizar_introduccion"
            >
			<input
				type="hidden"
				name="csrf_transparencia"
				value="<?= hTransparencia($_SESSION['csrf_transparencia']) ?>"
			>
            <div class="mb-3">

                <label for="introduccion" class="form-label fw-semibold">
                    Texto introductorio
                </label>

              <textarea
					class="form-control"
					id="introduccion"
					name="introduccion"
					rows="7"
					required
					<?= !$puedeEditarTransparencia ? 'readonly' : '' ?>
				><?= hTransparencia($textoIntroduccion) ?></textarea>

                <div class="form-text">
                    Este texto se muestra al inicio de la página pública
                    de Transparencia.
                </div>

            </div>

            <?php if ($puedeEditarTransparencia): ?>

				<button type="submit" class="btn btn-primary">
					<i class="fa-solid fa-floppy-disk me-1"></i>
					Guardar cambios
				</button>

			<?php endif; ?>

        </form>

    </div>
</div>
