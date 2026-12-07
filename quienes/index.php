<?php
require_once __DIR__ . '/../config/config.php';

$contenidos = [];

try {
    $sql = "SELECT clave, titulo, contenido, imagen, texto_alternativo
            FROM cms_contenidos
            WHERE seccion = :seccion
              AND activo = 1
            ORDER BY orden ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['seccion' => 'quienes-somos']);

    while ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $contenidos[$fila['clave']] = $fila;
    }

} catch (PDOException $e) {
    error_log('Error al consultar Quiénes somos: ' . $e->getMessage());
}
$historia  = $contenidos['historia'] ?? [];
$mision    = $contenidos['mision'] ?? [];
$vision    = $contenidos['vision'] ?? [];
$objetivos = $contenidos['objetivos'] ?? [];
?>
<div class="container py-5">

    <h1 class="mb-4">
        Quienes Somos
    </h1>

    <div class="row g-4">

 
<!-- HISTORIA -->
<div class="col-12">
    <div class="card shadow-sm h-100">
        <div class="card-body card-fondo-medium" id="historia">

            <h2 class="card-title">
                <?= htmlspecialchars($historia['titulo'] ?? 'Historia', ENT_QUOTES, 'UTF-8') ?>
            </h2>

            <p>
                <?= nl2br(htmlspecialchars($historia['contenido'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
            </p>

            <!-- Imagen de la línea del tiempo -->
            <div class="text-center my-4">
                <img
                    src="<?= BASE_URL ?>quienes/img/linea-tiempo-icaycc.webp"
                    alt="Línea del tiempo de la historia del Instituto de Ciencias de la Atmósfera y Cambio Climático"
                    class="img-fluid rounded"
                    loading="lazy"
                    style="width: 100%; height: auto;"
                >
            </div>

            <!-- Acceso a la línea del tiempo interactiva -->
            <div class="text-center mt-3">
                <a
                    href="https://cdn.knightlab.com/libs/timeline3/latest/embed/index.html?source=v2:2PACX-1vQ79pM47oahX9_CeVRjjvWfLA9uo6MjoPCYuhDKVkro5av0KR4BV4O8V5ORXUyPaA&amp;font=Default&amp;lang=en&amp;initial_zoom=2&amp;height=650"
                    class="btn btn-primary"
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <i class="bi bi-clock-history me-2"></i>
                    Consultar línea del tiempo interactiva
                    <i class="bi bi-box-arrow-up-right ms-2"></i>
                </a>
            </div>

        </div>
    </div>
</div>



        <!-- MISIÓN -->
        <div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body" id="mision">
                   <!-- <h2 class="card-title">Misión</h2>

                    <p>
                        Desarrollar y promover la investigación, comunicar el conocimiento y formar recursos humanos 
                        en las distintas disciplinas que abarcan las ciencias atmosféricas y el cambio climático, 
                        con un enfoque integral, multi e interdisciplinario, atendiendo, principalmente, diversos 
                        problemas nacionales, regionales y de coyuntura en estos temas.
                    </p>-->
					<h2 class="card-title"><?= htmlspecialchars($mision['titulo'] ?? 'Misión', ENT_QUOTES, 'UTF-8') ?></h2>

					<p>
						<?= nl2br(htmlspecialchars($mision['contenido'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
					</p>


                </div>
            </div>
        </div> 
		<!-- IMG MISIÓN -->
<div class="col-12 col-md-6">
    <div class="card shadow-sm h-100">
        <div class="card-body card-fondo-verde d-flex align-items-center justify-content-center">
            
            <!--<img 
                src="img/mision.jpg"
                class="img-fluid"
                alt="Misión del ICAyCC"
            >-->
			<?php if (!empty($mision['imagen'])): ?>
				<img
					class="img-fluid"
					src="<?= htmlspecialchars($mision['imagen'], ENT_QUOTES, 'UTF-8') ?>"
					alt="<?= htmlspecialchars($mision['texto_alternativo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
				>
			<?php endif; ?>

        </div>
    </div>
</div>


        <!-- VISIÓN -->
        <div class="col-12 col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body " id="vision">
                   <!-- <h2 class="card-title">Visión</h2>

                    <p>
                        Ser una entidad académica universitaria líder en la generación de conocimiento sobre las 
                        ciencias de la atmósfera y del cambio climático, reconocida nacional e internacionalmente, 
                        cuya comunidad se involucre en solucionar problemas nacionales, regionales y de coyuntura 
                        en su área de especialidad y esté comprometida en preparar a las nuevas generaciones de 
                        expertos en estos temas.
                    </p>-->
					<h2 class="card-title"><?= htmlspecialchars($vision['titulo'] ?? 'Visión', ENT_QUOTES, 'UTF-8') ?></h2>

					<p>
						<?= nl2br(htmlspecialchars($vision['contenido'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
					</p>

                </div>
            </div>
        </div>
		<!-- IMG VISIÓN -->
        <div class="col-12 col-md-6">
    <div class="card shadow-sm h-100">
        <div class="card-body card-fondo-verde d-flex align-items-center justify-content-center">
            
           <!-- <img 
                src="img/vision.jpg"
                class="img-fluid"
                alt="Misión del ICAyCC"
            >-->
<?php if (!empty($mision['imagen'])): ?>
    <img class="img-fluid"
        src="<?= htmlspecialchars($vision['imagen'], ENT_QUOTES, 'UTF-8') ?>"
        alt="<?= htmlspecialchars($vision['texto_alternativo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
    >
<?php endif; ?>
        </div>
    </div>
</div>


        <!-- OBJETIVOS -->
        <div class="col-12">
            <div class="card shadow-sm h-100">
                <div class="card-body card-fondo-medium">
                    <!--<h2 class="card-title">Objetivos</h2>

                    <p>
                        Consolidar el liderazgo en la investigación de las Ciencias de la Atmósfera y del Cambio 
                        Climático, así como proporcionar condiciones favorables para una investigación multidisciplinaria 
                        de excelencia, en un marco de ética, inclusión, igualdad y libertad de investigación y cátedra, 
                        promoviendo el desarrollo de las ciencias en los temas de su especialidad, como una estrategia 
                        clave para la solución de problemas nacionales, regionales y coyunturales, en beneficio de la sociedad.
                    </p>-->
					<h2 class="card-title"><?= htmlspecialchars($objetivos['titulo'] ?? 'Objetivos', ENT_QUOTES, 'UTF-8') ?></h2>

					<p>
						<?= nl2br(htmlspecialchars($objetivos['contenido'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
					</p>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once ROOT_PATH . '/includes/footer.php'; ?>