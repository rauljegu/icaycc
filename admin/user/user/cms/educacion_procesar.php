<?php
/*
 * EDUCACIÓN CONTINUA - PROCESADOR CMS
 * Se incluye desde secciones.php antes de generar HTML.
 * Requiere $connect (MySQLi).
 */

// Inicializar sesión
if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

// Identificar las operaciones propias de Educación Continua
$accionesEducacion = [
    'guardar_informacion',
    'guardar_servicio',
    'estado_servicio',
    'guardar_anio',
    'estado_anio',
    'guardar_acta',
    'estado_acta',
    'guardar_recurso',
    'guardar_actividad'
];

// Determinar si existe un POST del módulo
$esPostEducacion = (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['educacion_accion'])
);

// Ignorar POST de otros módulos y acciones desconocidas
if (
    $esPostEducacion &&
    !in_array($_POST['educacion_accion'], $accionesEducacion, true)
) {
    return;
}

// Validar sesión y permisos únicamente para operaciones del módulo
if ($esPostEducacion) {

    require_once dirname(__DIR__, 3) . '/includes/functions.php';

    if (!isset($chss) || !($chss instanceof Login)) {
        $chss = new Login();
    }

    // Validar sesión
    if (!$chss->SessionCheck()) {
        header('Location: /admin/includes/logout.php');
        exit;
    }

    // Validar permisos de Educación
    if (!$chss->CanAccessArea('EDUCACION', 'puede_ver')) {
        http_response_code(403);
        exit('No tienes autorización para administrar Educación Continua.');
    }
}

if (!isset($connect) || !($connect instanceof mysqli)) {
    throw new RuntimeException('No está disponible la conexión MySQLi del CMS.');
}

/* ---------------------------------------------------------
   CONFIGURACIÓN
--------------------------------------------------------- */

$educacionRaiz = dirname(__DIR__, 4);
$educacionDirectorioDocs = $educacionRaiz . '/ensenanza/docs';
$educacionDirectorioImagenes = $educacionRaiz . '/ensenanza/img/servicios';
$educacionDirectorioImagenesActividad = $educacionRaiz . '/ensenanza/img/actividades';

$educacionRutaDocs = 'ensenanza/docs/';
$educacionRutaImagenes = 'ensenanza/img/servicios/';
$educacionRutaImagenesActividad = 'ensenanza/img/actividades/';

$educacionMaximoPDF = 20 * 1024 * 1024;
$educacionMaximoImagen = 5 * 1024 * 1024; // Servicios
$educacionMaximoImagenActividad = 50 * 1024 * 1024; // Cursos, talleres y diplomados

/* ---------------------------------------------------------
   TOKEN Y MENSAJES
--------------------------------------------------------- */

if (empty($_SESSION['educacion_csrf'])) {
    $_SESSION['educacion_csrf'] = bin2hex(random_bytes(32));
}

function educacionRedirigir(string $mensaje, string $tipo = 'success'): never
{
    $_SESSION['educacion_mensaje'] = [
        'texto' => $mensaje,
        'tipo' => $tipo
    ];

    header('Location: secciones.php?seccion=educacion', true, 303);
    exit;
}

function educacionValidarToken(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        empty($_SESSION['educacion_csrf']) ||
        !hash_equals($_SESSION['educacion_csrf'], $token)
    ) {
        educacionRedirigir(
            'La sesión del formulario expiró. Actualiza la página e intenta nuevamente.',
            'danger'
        );
    }
}

function educacionValidarId($valor): int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT);

    if ($id === false || $id < 1) {
        throw new RuntimeException('El registro seleccionado no es válido.');
    }

    return $id;
}

function educacionGuardarArchivo(
    array $archivo,
    string $directorio,
    string $prefijo,
    string $tipo,
    int $maximoBytes
): string {
    if (
        !isset($archivo['error']) ||
        is_array($archivo['error']) ||
        $archivo['error'] !== UPLOAD_ERR_OK ||
        empty($archivo['tmp_name']) ||
        !is_uploaded_file($archivo['tmp_name'])
    ) {
        throw new RuntimeException('No se recibió correctamente el archivo.');
    }

    if ($archivo['size'] <= 0 || $archivo['size'] > $maximoBytes) {
        $maximoMB = (int) floor($maximoBytes / 1024 / 1024);
        throw new RuntimeException("El archivo debe tener un tamaño máximo de {$maximoMB} MB.");
    }

    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

    if ($tipo === 'pdf') {
        if ($extension !== 'pdf') {
            throw new RuntimeException('Únicamente se permiten archivos PDF.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $archivo['tmp_name']);
        finfo_close($finfo);

        if ($mime !== 'application/pdf') {
            throw new RuntimeException('El archivo seleccionado no es un PDF válido.');
        }

        $extensionesPermitidas = ['pdf'];
    } else {
        $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'webp'];

        if (!in_array($extension, $extensionesPermitidas, true)) {
            throw new RuntimeException('La imagen debe ser JPG, PNG o WEBP.');
        }

        $imagen = getimagesize($archivo['tmp_name']);

        if ($imagen === false) {
            throw new RuntimeException('El archivo seleccionado no es una imagen válida.');
        }

        // Las imágenes del carrusel de Servicios deben medir exactamente 1240 × 460 px.
        if (
            $prefijo === 'servicio_' &&
            ((int)$imagen[0] !== 1240 || (int)$imagen[1] !== 460)
        ) {
            throw new RuntimeException('La imagen del carrusel debe medir exactamente 1240 × 460 píxeles.');
        }
    }

    if (!is_dir($directorio) && !mkdir($directorio, 0755, true)) {
        throw new RuntimeException('No fue posible crear el directorio de almacenamiento.');
    }

    if (!is_writable($directorio)) {
        throw new RuntimeException('El directorio de almacenamiento no tiene permisos de escritura.');
    }

    $nombre = $prefijo . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $destino = $directorio . DIRECTORY_SEPARATOR . $nombre;

    if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
        throw new RuntimeException('No fue posible guardar el archivo en el servidor.');
    }

    return $nombre;
}

function educacionObtenerArchivo(
    array $archivo,
    ?string $archivoActual,
    string $directorio,
    string $rutaPublica,
    string $prefijo,
    string $tipo,
    int $maximoBytes,
    bool $obligatorio = false
): ?string {
    if (
        !isset($archivo['error']) ||
        $archivo['error'] === UPLOAD_ERR_NO_FILE
    ) {
        if ($obligatorio && empty($archivoActual)) {
            throw new RuntimeException('Debes seleccionar un archivo.');
        }

        return $archivoActual;
    }

    $nombre = educacionGuardarArchivo(
        $archivo,
        $directorio,
        $prefijo,
        $tipo,
        $maximoBytes
    );

    return $rutaPublica . $nombre;
}

/* ---------------------------------------------------------
   PROCESAR FORMULARIOS
--------------------------------------------------------- */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['educacion_accion'])) {
    educacionValidarToken();

    $accion = $_POST['educacion_accion'];

    try {
        /* INFORMACIÓN GENERAL */
        if ($accion === 'guardar_informacion') {
            $id = (int)($_POST['id'] ?? 0);
            $descripcionInstitucional = trim($_POST['descripcion_institucional'] ?? '');
            $descripcionEducacion = trim($_POST['descripcion_educacion'] ?? '');
            $textoBoton = trim($_POST['texto_boton'] ?? '');

            if ($textoBoton === '' || mb_strlen($textoBoton) > 100) {
                throw new RuntimeException('Escribe un texto de botón de máximo 100 caracteres.');
            }

            $archivoActual = trim($_POST['archivo_calendario_actual'] ?? '');
            $archivoCalendario = educacionObtenerArchivo(
                $_FILES['archivo_calendario'] ?? [],
                $archivoActual !== '' ? $archivoActual : null,
                $educacionDirectorioDocs,
                $educacionRutaDocs,
                'calendario_',
                'pdf',
                $educacionMaximoPDF
            );

            if ($id > 0) {
                $stmt = $connect->prepare("
                    UPDATE educacion_informacion
                    SET descripcion_institucional = ?,
                        descripcion_educacion = ?,
                        texto_boton = ?,
                        archivo_calendario = ?
                    WHERE id = ?
                ");
                $stmt->bind_param(
                    'ssssi',
                    $descripcionInstitucional,
                    $descripcionEducacion,
                    $textoBoton,
                    $archivoCalendario,
                    $id
                );
            } else {
                $stmt = $connect->prepare("
                    INSERT INTO educacion_informacion
                    (descripcion_institucional, descripcion_educacion, texto_boton, archivo_calendario, activo)
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->bind_param(
                    'ssss',
                    $descripcionInstitucional,
                    $descripcionEducacion,
                    $textoBoton,
                    $archivoCalendario
                );
            }

            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se actualizó la información general.');
        }

        /* SERVICIOS: REGISTRAR / EDITAR */
        elseif ($accion === 'guardar_servicio') {
            $id = (int)($_POST['id'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            $textoBoton = trim($_POST['texto_boton'] ?? '');
            $enlace = trim($_POST['enlace'] ?? '');
            $orden = filter_var($_POST['orden'] ?? 0, FILTER_VALIDATE_INT);

            if (
                $textoBoton === '' ||
                mb_strlen($textoBoton) > 100 ||
                $enlace === '' ||
                mb_strlen($enlace) > 500 ||
                $orden === false
            ) {
                throw new RuntimeException('Revisa el texto del botón, el enlace y el orden.');
            }

            // Aceptar rutas internas relativas o desde la raíz del sitio,
            // además de URLs externas HTTP/HTTPS.
            $esUrlExterna = filter_var($enlace, FILTER_VALIDATE_URL) !== false
                && in_array(strtolower((string)parse_url($enlace, PHP_URL_SCHEME)), ['http', 'https'], true);

            $esRutaInterna =
                !preg_match('/[\\x00-\\x20]/', $enlace) &&
                !str_contains($enlace, '\\\\') &&
                !str_starts_with($enlace, '//') &&
                !preg_match('/^[a-z][a-z0-9+.-]*:/i', $enlace);

            if (!$esUrlExterna && !$esRutaInterna) {
                throw new RuntimeException('Escribe una ruta interna o una URL externa HTTP/HTTPS válida.');
            }

            // En edición, recuperar la imagen actual desde la BD; no confiar en un campo oculto del formulario.
            $imagenActual = null;

            if ($id > 0) {
                $consultaImagen = $connect->prepare(
                    "SELECT imagen FROM educacion_servicios WHERE id = ? LIMIT 1"
                );

                if (!$consultaImagen) {
                    throw new RuntimeException('No fue posible consultar el servicio seleccionado.');
                }

                $consultaImagen->bind_param('i', $id);
                $consultaImagen->execute();
                $resultadoImagen = $consultaImagen->get_result();
                $registroImagen = $resultadoImagen->fetch_assoc();
                $consultaImagen->close();

                if (!$registroImagen) {
                    throw new RuntimeException('El servicio que intentas editar ya no existe.');
                }

                $imagenActual = $registroImagen['imagen'];
            }

            $imagen = educacionObtenerArchivo(
                $_FILES['imagen'] ?? [],
                $imagenActual,
                $educacionDirectorioImagenes,
                $educacionRutaImagenes,
                'servicio_',
                'imagen',
                $educacionMaximoImagen,
                $id === 0
            );

            if ($id > 0) {
                $stmt = $connect->prepare("
                    UPDATE educacion_servicios
                    SET titulo = ?, imagen = ?, texto_boton = ?, enlace = ?, orden = ?
                    WHERE id = ?
                ");
                $stmt->bind_param('ssssii', $titulo, $imagen, $textoBoton, $enlace, $orden, $id);
            } else {
                $stmt = $connect->prepare("
                    INSERT INTO educacion_servicios
                    (titulo, imagen, texto_boton, enlace, orden, activo)
                    VALUES (?, ?, ?, ?, ?, 1)
                ");
                $stmt->bind_param('ssssi', $titulo, $imagen, $textoBoton, $enlace, $orden);
            }

            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se guardó el servicio del carrusel.');
        }

        /* SERVICIOS: ESTADO */
        elseif ($accion === 'estado_servicio') {
            $id = educacionValidarId($_POST['id'] ?? 0);
            $estado = (int)($_POST['activo'] ?? -1);

            if (!in_array($estado, [0, 1], true)) {
                throw new RuntimeException('El estado seleccionado no es válido.');
            }

            $stmt = $connect->prepare("UPDATE educacion_servicios SET activo = ? WHERE id = ?");
            $stmt->bind_param('ii', $estado, $id);
            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se actualizó el estado del servicio.');
        }

        /* ACTAS: AÑOS */
        elseif ($accion === 'guardar_anio') {
            $id = (int)($_POST['id'] ?? 0);
            $anio = filter_var($_POST['anio'] ?? null, FILTER_VALIDATE_INT);
            $orden = filter_var($_POST['orden'] ?? 0, FILTER_VALIDATE_INT);

            if (!$anio || $anio < 1900 || $anio > 2200 || $orden === false) {
                throw new RuntimeException('Revisa el año y el orden.');
            }

            if ($id > 0) {
                $stmt = $connect->prepare("UPDATE educacion_actas_anios SET anio = ?, orden = ? WHERE id = ?");
                $stmt->bind_param('iii', $anio, $orden, $id);
            } else {
                $stmt = $connect->prepare("INSERT INTO educacion_actas_anios (anio, orden, activo) VALUES (?, ?, 1)");
                $stmt->bind_param('ii', $anio, $orden);
            }

            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se guardó el año de actas.');
        }

        elseif ($accion === 'estado_anio') {
            $id = educacionValidarId($_POST['id'] ?? 0);
            $estado = (int)($_POST['activo'] ?? -1);

            if (!in_array($estado, [0, 1], true)) {
                throw new RuntimeException('El estado seleccionado no es válido.');
            }

            $stmt = $connect->prepare("UPDATE educacion_actas_anios SET activo = ? WHERE id = ?");
            $stmt->bind_param('ii', $estado, $id);
            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se actualizó el estado del año.');
        }

        /* ACTAS: DOCUMENTOS. Se admite ruta histórica o PDF nuevo. */
        elseif ($accion === 'guardar_acta') {
            $id = (int)($_POST['id'] ?? 0);
            $idAnio = educacionValidarId($_POST['id_anio'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            $orden = filter_var($_POST['orden'] ?? 0, FILTER_VALIDATE_INT);
            $archivoManual = trim($_POST['archivo_manual'] ?? '');
            $archivoActual = trim($_POST['archivo_actual'] ?? '');

            if ($titulo === '' || mb_strlen($titulo) > 200 || $orden === false) {
                throw new RuntimeException('Revisa el título y el orden del documento.');
            }

            $archivo = educacionObtenerArchivo(
                $_FILES['archivo_pdf'] ?? [],
                $archivoActual !== '' ? $archivoActual : null,
                $educacionDirectorioDocs,
                $educacionRutaDocs,
                'acta_',
                'pdf',
                $educacionMaximoPDF
            );

            if (!empty($archivo)) {
                // Conserva la ruta del archivo actual o del PDF recién cargado.
            } else {
                $archivo = $archivoManual;
            }

            if ($archivo === '') {
                throw new RuntimeException('Indica una ruta existente o selecciona un PDF.');
            }

            if ($id > 0) {
                $stmt = $connect->prepare("
                    UPDATE educacion_actas_documentos
                    SET id_anio = ?, titulo = ?, archivo = ?, orden = ?
                    WHERE id = ?
                ");
                $stmt->bind_param('issii', $idAnio, $titulo, $archivo, $orden, $id);
            } else {
                $stmt = $connect->prepare("
                    INSERT INTO educacion_actas_documentos
                    (id_anio, titulo, archivo, orden, activo)
                    VALUES (?, ?, ?, ?, 1)
                ");
                $stmt->bind_param('issi', $idAnio, $titulo, $archivo, $orden);
            }

            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se guardó el documento de actas.');
        }

        elseif ($accion === 'estado_acta') {
            $id = educacionValidarId($_POST['id'] ?? 0);
            $estado = (int)($_POST['activo'] ?? -1);

            if (!in_array($estado, [0, 1], true)) {
                throw new RuntimeException('El estado seleccionado no es válido.');
            }

            $stmt = $connect->prepare("UPDATE educacion_actas_documentos SET activo = ? WHERE id = ?");
            $stmt->bind_param('ii', $estado, $id);
            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se actualizó el estado del documento.');
        }

        /* RECURSOS DOCENTES: SOLO EDICIÓN DE LOS REGISTROS EXISTENTES */
        elseif ($accion === 'guardar_recurso') {
            $id = educacionValidarId($_POST['id'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            $orden = filter_var($_POST['orden'] ?? null, FILTER_VALIDATE_INT);

            if ($titulo === '' || mb_strlen($titulo) > 300 || $orden === false) {
                throw new RuntimeException('Revisa el título y el orden del recurso.');
            }

            // Recuperar el PDF desde la BD: no confiar en campos ocultos del formulario.
            $consultaRecurso = $connect->prepare(
                "SELECT archivo FROM educacion_recursos WHERE id = ? LIMIT 1"
            );
            if (!$consultaRecurso) {
                throw new RuntimeException('No fue posible consultar el recurso seleccionado.');
            }

            $consultaRecurso->bind_param('i', $id);
            $consultaRecurso->execute();
            $resultadoRecurso = $consultaRecurso->get_result();
            $registroRecurso = $resultadoRecurso->fetch_assoc();
            $consultaRecurso->close();

            if (!$registroRecurso) {
                throw new RuntimeException('El recurso que intentas editar no existe.');
            }

            $archivoActual = $registroRecurso['archivo'];
            $archivo = educacionObtenerArchivo(
                $_FILES['archivo_pdf'] ?? [],
                $archivoActual !== '' ? $archivoActual : null,
                $educacionDirectorioDocs,
                $educacionRutaDocs,
                'recurso_',
                'pdf',
                $educacionMaximoPDF
            );

            if (empty($archivo)) {
                throw new RuntimeException('El recurso debe conservar un PDF asociado.');
            }

            $stmt = $connect->prepare("
                UPDATE educacion_recursos
                SET titulo = ?, archivo = ?, orden = ?
                WHERE id = ?
            ");
            $stmt->bind_param('ssii', $titulo, $archivo, $orden, $id);
            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se actualizó el recurso docente.');
        }

        elseif ($accion === 'guardar_actividad') {
            $id = (int)($_POST['id'] ?? 0);
            $tipo = $_POST['tipo'] ?? '';
            $titulo = trim($_POST['titulo'] ?? '');
            $modalidad = $_POST['modalidad'] ?? 'presencial';
            $temarioTipo = $_POST['temario_tipo'] ?? 'texto';
            $fechaLimiteInicio = trim($_POST['fecha_limite_inicio'] ?? '') ?: null;
            $fechaLimiteFin = trim($_POST['fecha_limite_fin'] ?? '') ?: null;
            $enlaceRegistro = trim($_POST['enlace_registro'] ?? '') ?: null;
            $duracion = trim($_POST['duracion_horas'] ?? '') ?: null;
            $responsable = trim($_POST['responsable_nombre'] ?? '') ?: null;
            $semblanza = trim($_POST['responsable_semblanza'] ?? '') ?: null;
            $objetivos = trim($_POST['objetivos'] ?? '') ?: null;
            $cupo = trim($_POST['cupo_maximo'] ?? '') === '' ? null : (int)$_POST['cupo_maximo'];
            $requerimientos = trim($_POST['requerimientos_tecnicos'] ?? '') ?: null;
            $ingreso = trim($_POST['requisitos_ingreso'] ?? '') ?: null;
            $permanencia = trim($_POST['requisitos_permanencia'] ?? '') ?: null;
            $egreso = trim($_POST['requisitos_egreso'] ?? '') ?: null;
            $evaluacion = trim($_POST['criterios_evaluacion'] ?? '') ?: null;
            $costo = trim($_POST['costo'] ?? '') ?: null;
            $micrositio = trim($_POST['micrositio_url'] ?? '') ?: null;
            $temarioTexto = trim($_POST['temario_texto'] ?? '') ?: null;
            $mostrarCarrusel = isset($_POST['mostrar_carrusel']) ? 1 : 0;
            $ordenCarrusel = filter_var($_POST['orden_carrusel'] ?? 0, FILTER_VALIDATE_INT);
            $publicado = isset($_POST['publicado']) ? 1 : 0;

            if (!in_array($tipo, ['curso','taller','diplomado'], true) || !in_array($modalidad, ['presencial','en_linea','mixta'], true) || !in_array($temarioTipo, ['texto','pdf','imagen'], true)) {
                throw new RuntimeException('Selecciona un tipo, modalidad y formato de temario válidos.');
            }
            if ($titulo === '' || mb_strlen($titulo) > 250 || $ordenCarrusel === false) {
                throw new RuntimeException('El título es obligatorio y el orden del carrusel debe ser numérico.');
            }
            if ($fechaLimiteInicio && $fechaLimiteFin && $fechaLimiteFin < $fechaLimiteInicio) {
                throw new RuntimeException('El cierre del registro no puede ser anterior al inicio.');
            }
            if ($duracion !== null && (!is_numeric($duracion) || (float)$duracion < 0)) {
                throw new RuntimeException('La duración debe ser un número igual o mayor que cero.');
            }
            if ($cupo !== null && $cupo < 0) throw new RuntimeException('El cupo máximo no puede ser negativo.');
            if ($objetivos !== null && count(preg_split('/\s+/u', $objetivos, -1, PREG_SPLIT_NO_EMPTY)) > 100) {
                throw new RuntimeException('Los objetivos no deben superar 100 palabras.');
            }
            if ($enlaceRegistro && !filter_var($enlaceRegistro, FILTER_VALIDATE_URL)) throw new RuntimeException('El enlace de registro no es una URL válida.');
            if ($micrositio && !filter_var($micrositio, FILTER_VALIDATE_URL)) throw new RuntimeException('La URL del micrositio no es válida.');

            $fechasInicio = $_POST['fecha_inicio'] ?? [];
            $fechasFin = $_POST['fecha_fin'] ?? [];
            $horarios = $_POST['horario'] ?? [];
            $fechasValidas = [];
            foreach ($fechasInicio as $i => $inicio) {
                $inicio = trim($inicio);
                $fin = trim($fechasFin[$i] ?? '');
                $horario = trim($horarios[$i] ?? '');
                if ($inicio === '') continue;
                $dInicio = DateTime::createFromFormat('Y-m-d', $inicio);
                $dFin = $fin !== '' ? DateTime::createFromFormat('Y-m-d', $fin) : null;
                if (!$dInicio || $dInicio->format('Y-m-d') !== $inicio || ($fin !== '' && (!$dFin || $dFin->format('Y-m-d') !== $fin))) {
                    throw new RuntimeException('Hay una fecha de realización inválida.');
                }
                if ($fin !== '' && $fin < $inicio) throw new RuntimeException('La fecha final no puede ser anterior a la inicial.');
                $fechasValidas[] = [$inicio, $fin !== '' ? $fin : null, $horario !== '' ? $horario : null];
            }
            if (!$fechasValidas) throw new RuntimeException('Agrega al menos una fecha de realización.');

            $nombresProfesores = $_POST['profesor_nombre'] ?? [];
            $semblanzasProfesores = $_POST['profesor_semblanza'] ?? [];
            $profesoresValidos = [];
            foreach ($nombresProfesores as $i => $nombre) {
                $nombre = trim($nombre);
                $semblanzaProfesor = trim($semblanzasProfesores[$i] ?? '');
                if ($nombre === '' && $semblanzaProfesor === '') continue;
                if ($nombre === '' || mb_strlen($nombre) > 200) throw new RuntimeException('Cada profesor debe tener un nombre de máximo 200 caracteres.');
                $profesoresValidos[] = [$nombre, $semblanzaProfesor !== '' ? $semblanzaProfesor : null];
            }

            // Recuperar la imagen actual desde BD; no confiar en campos ocultos.
            $imagenActualActividad = null;
            if ($id > 0) {
                $consultaImagen = $connect->prepare("SELECT imagen FROM actividades_academicas WHERE id = ? LIMIT 1");
                if (!$consultaImagen) {
                    throw new RuntimeException('No fue posible consultar la imagen actual de la actividad.');
                }
                $consultaImagen->bind_param('i', $id);
                $consultaImagen->execute();
                $registroImagen = $consultaImagen->get_result()->fetch_assoc();
                $consultaImagen->close();
                if (!$registroImagen) {
                    throw new RuntimeException('La actividad que intentas editar no existe.');
                }
                $imagenActualActividad = $registroImagen['imagen'] ?: null;
            }

            $imagenActividad = educacionObtenerArchivo(
                $_FILES['imagen_actividad'] ?? [],
                $imagenActualActividad,
                $educacionDirectorioImagenesActividad,
                $educacionRutaImagenesActividad,
                'actividad_',
                'imagen',
                $educacionMaximoImagenActividad,
                false
            );

            $connect->begin_transaction();
            try {
                if ($id > 0) {
                    $check = $connect->prepare("SELECT id FROM actividades_academicas WHERE id = ? LIMIT 1");
                    $check->bind_param('i', $id); $check->execute();
                    $existe = $check->get_result()->fetch_assoc(); $check->close();
                    if (!$existe) throw new RuntimeException('La actividad que intentas editar no existe.');
                    $sql = "UPDATE actividades_academicas SET tipo=?, titulo=?, fecha_limite_inicio=?, fecha_limite_fin=?, enlace_registro=?, duracion_horas=?, responsable_nombre=?, responsable_semblanza=?, objetivos=?, modalidad=?, cupo_maximo=?, requerimientos_tecnicos=?, requisitos_ingreso=?, requisitos_permanencia=?, requisitos_egreso=?, criterios_evaluacion=?, costo=?, imagen=?, micrositio_url=?, temario_tipo=?, temario_texto=?, mostrar_carrusel=?, orden_carrusel=?, publicado=? WHERE id=?";
                    $stmt = $connect->prepare($sql);
                    $stmt->bind_param('sssssdssssissssssssssiiii', $tipo,$titulo,$fechaLimiteInicio,$fechaLimiteFin,$enlaceRegistro,$duracion,$responsable,$semblanza,$objetivos,$modalidad,$cupo,$requerimientos,$ingreso,$permanencia,$egreso,$evaluacion,$costo,$imagenActividad,$micrositio,$temarioTipo,$temarioTexto,$mostrarCarrusel,$ordenCarrusel,$publicado,$id);
                    $stmt->execute(); $stmt->close();
                } else {
                    $sql = "INSERT INTO actividades_academicas (tipo,titulo,fecha_limite_inicio,fecha_limite_fin,enlace_registro,duracion_horas,responsable_nombre,responsable_semblanza,objetivos,modalidad,cupo_maximo,requerimientos_tecnicos,requisitos_ingreso,requisitos_permanencia,requisitos_egreso,criterios_evaluacion,costo,imagen,micrositio_url,temario_tipo,temario_texto,mostrar_carrusel,orden_carrusel,publicado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
                    $stmt = $connect->prepare($sql);
                    $stmt->bind_param('sssssdssssissssssssssiii', $tipo,$titulo,$fechaLimiteInicio,$fechaLimiteFin,$enlaceRegistro,$duracion,$responsable,$semblanza,$objetivos,$modalidad,$cupo,$requerimientos,$ingreso,$permanencia,$egreso,$evaluacion,$costo,$imagenActividad,$micrositio,$temarioTipo,$temarioTexto,$mostrarCarrusel,$ordenCarrusel,$publicado);
                    $stmt->execute(); $id = $connect->insert_id; $stmt->close();
                }

                $del = $connect->prepare("DELETE FROM actividad_fechas WHERE id_actividad = ?");
                $del->bind_param('i', $id); $del->execute(); $del->close();
                $insFecha = $connect->prepare("INSERT INTO actividad_fechas (id_actividad,fecha_inicio,fecha_fin,horario,orden) VALUES (?,?,?,?,?)");
                foreach ($fechasValidas as $orden => $f) {
                    $insFecha->bind_param('isssi', $id, $f[0], $f[1], $f[2], $orden); $insFecha->execute();
                }
                $insFecha->close();

                $del = $connect->prepare("DELETE FROM actividad_profesores WHERE id_actividad = ?");
                $del->bind_param('i', $id); $del->execute(); $del->close();
                $insProfesor = $connect->prepare("INSERT INTO actividad_profesores (id_actividad,nombre,semblanza,orden) VALUES (?,?,?,?)");
                foreach ($profesoresValidos as $orden => $prof) {
                    $insProfesor->bind_param('issi', $id, $prof[0], $prof[1], $orden); $insProfesor->execute();
                }
                $insProfesor->close();

                // Los campos ampliados se guardan únicamente para actividades tipo diplomado.
                if ($tipo === 'diplomado') {
                    $camposDiplomado = [
                        'edicion' => trim($_POST['diplomado_edicion'] ?? '') ?: null,
                        'horas_tiempo_completo' => trim($_POST['horas_tiempo_completo'] ?? '') ?: null,
                        'horas_medio_tiempo' => trim($_POST['horas_medio_tiempo'] ?? '') ?: null,
                        'modalidades_participacion' => trim($_POST['modalidades_participacion'] ?? '') ?: null,
                        'modalidad_asistencia' => trim($_POST['modalidad_asistencia'] ?? '') ?: null,
                        'publico_objetivo' => trim($_POST['publico_objetivo'] ?? '') ?: null,
                        'perfil_ingreso' => trim($_POST['perfil_ingreso'] ?? '') ?: null,
                        'opcion_titulacion' => trim($_POST['opcion_titulacion'] ?? '') ?: null,
                        'grupo_minimo' => trim($_POST['grupo_minimo'] ?? '') === '' ? null : (int)$_POST['grupo_minimo'],
                        'acreditacion' => trim($_POST['acreditacion'] ?? '') ?: null,
                        'fecha_resultados' => trim($_POST['fecha_resultados'] ?? '') ?: null,
                        'fecha_inicio_clases' => trim($_POST['fecha_inicio_clases'] ?? '') ?: null,
                        'fecha_fin_clases' => trim($_POST['fecha_fin_clases'] ?? '') ?: null,
                        'fecha_inicio_pagos' => trim($_POST['fecha_inicio_pagos'] ?? '') ?: null,
                        'fecha_fin_pagos' => trim($_POST['fecha_fin_pagos'] ?? '') ?: null,
                        'fecha_clausura' => trim($_POST['fecha_clausura'] ?? '') ?: null,
                        'precios_detalle' => trim($_POST['precios_detalle'] ?? '') ?: null,
                        'metodos_pago' => trim($_POST['metodos_pago'] ?? '') ?: null,
                        'becas' => trim($_POST['becas'] ?? '') ?: null,
                        'descuentos' => trim($_POST['descuentos'] ?? '') ?: null,
                        'instrucciones_pago' => trim($_POST['instrucciones_pago'] ?? '') ?: null,
                        'documentacion_requerida' => trim($_POST['documentacion_requerida'] ?? '') ?: null,
                        'proceso_inscripcion' => trim($_POST['proceso_inscripcion'] ?? '') ?: null,
                        'periodos_atencion' => trim($_POST['periodos_atencion'] ?? '') ?: null,
                        'correo_contacto' => trim($_POST['correo_contacto'] ?? '') ?: null
                    ];
                    if ($camposDiplomado['grupo_minimo'] !== null && $camposDiplomado['grupo_minimo'] < 0) {
                        throw new RuntimeException('El grupo mínimo no puede ser negativo.');
                    }
                    foreach (['fecha_resultados','fecha_inicio_clases','fecha_fin_clases','fecha_inicio_pagos','fecha_fin_pagos','fecha_clausura'] as $campoFecha) {
                        if ($camposDiplomado[$campoFecha] !== null) {
                            $fechaValida = DateTime::createFromFormat('Y-m-d', $camposDiplomado[$campoFecha]);
                            if (!$fechaValida || $fechaValida->format('Y-m-d') !== $camposDiplomado[$campoFecha]) {
                                throw new RuntimeException('Una de las fechas adicionales del diplomado no es válida.');
                            }
                        }
                    }
                    if ($camposDiplomado['fecha_inicio_pagos'] && $camposDiplomado['fecha_fin_pagos'] && $camposDiplomado['fecha_fin_pagos'] < $camposDiplomado['fecha_inicio_pagos']) {
                        throw new RuntimeException('El fin del periodo de pagos no puede ser anterior al inicio.');
                    }
                    $stmtDip = $connect->prepare("INSERT INTO actividad_diplomado_detalles (
                        id_actividad, edicion, horas_tiempo_completo, horas_medio_tiempo,
                        modalidades_participacion, modalidad_asistencia, publico_objetivo, perfil_ingreso,
                        opcion_titulacion, grupo_minimo, acreditacion, fecha_resultados,
                        fecha_inicio_clases, fecha_fin_clases, fecha_inicio_pagos, fecha_fin_pagos,
                        fecha_clausura, precios_detalle, metodos_pago, becas, descuentos,
                        instrucciones_pago, documentacion_requerida, proceso_inscripcion,
                        periodos_atencion, correo_contacto
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)
                    ON DUPLICATE KEY UPDATE
                        edicion=VALUES(edicion), horas_tiempo_completo=VALUES(horas_tiempo_completo),
                        horas_medio_tiempo=VALUES(horas_medio_tiempo), modalidades_participacion=VALUES(modalidades_participacion),
                        modalidad_asistencia=VALUES(modalidad_asistencia), publico_objetivo=VALUES(publico_objetivo),
                        perfil_ingreso=VALUES(perfil_ingreso), opcion_titulacion=VALUES(opcion_titulacion),
                        grupo_minimo=VALUES(grupo_minimo), acreditacion=VALUES(acreditacion),
                        fecha_resultados=VALUES(fecha_resultados), fecha_inicio_clases=VALUES(fecha_inicio_clases),
                        fecha_fin_clases=VALUES(fecha_fin_clases), fecha_inicio_pagos=VALUES(fecha_inicio_pagos),
                        fecha_fin_pagos=VALUES(fecha_fin_pagos), fecha_clausura=VALUES(fecha_clausura),
                        precios_detalle=VALUES(precios_detalle), metodos_pago=VALUES(metodos_pago),
                        becas=VALUES(becas), descuentos=VALUES(descuentos), instrucciones_pago=VALUES(instrucciones_pago),
                        documentacion_requerida=VALUES(documentacion_requerida), proceso_inscripcion=VALUES(proceso_inscripcion),
                        periodos_atencion=VALUES(periodos_atencion), correo_contacto=VALUES(correo_contacto)");
                    $stmtDip->bind_param(
                        'isddsssssissssssssssssssss',
                        $id, $camposDiplomado['edicion'], $camposDiplomado['horas_tiempo_completo'],
                        $camposDiplomado['horas_medio_tiempo'], $camposDiplomado['modalidades_participacion'],
                        $camposDiplomado['modalidad_asistencia'], $camposDiplomado['publico_objetivo'],
                        $camposDiplomado['perfil_ingreso'], $camposDiplomado['opcion_titulacion'],
                        $camposDiplomado['grupo_minimo'], $camposDiplomado['acreditacion'],
                        $camposDiplomado['fecha_resultados'], $camposDiplomado['fecha_inicio_clases'],
                        $camposDiplomado['fecha_fin_clases'], $camposDiplomado['fecha_inicio_pagos'],
                        $camposDiplomado['fecha_fin_pagos'], $camposDiplomado['fecha_clausura'],
                        $camposDiplomado['precios_detalle'], $camposDiplomado['metodos_pago'],
                        $camposDiplomado['becas'], $camposDiplomado['descuentos'],
                        $camposDiplomado['instrucciones_pago'], $camposDiplomado['documentacion_requerida'],
                        $camposDiplomado['proceso_inscripcion'], $camposDiplomado['periodos_atencion'],
                        $camposDiplomado['correo_contacto']
                    );
                    $stmtDip->execute();
                    $stmtDip->close();
                } else {
                    $stmtBorrarDip = $connect->prepare("DELETE FROM actividad_diplomado_detalles WHERE id_actividad = ?");
                    $stmtBorrarDip->bind_param('i', $id);
                    $stmtBorrarDip->execute();
                    $stmtBorrarDip->close();
                }
                $connect->commit();
            } catch (Throwable $e) {
                $connect->rollback();
                throw $e;
            }
            educacionRedirigir($id > 0 ? 'Se guardó la actividad académica.' : 'Se registró la actividad académica.');
        }

        else {
            throw new RuntimeException('La operación solicitada no es válida.');
        }

    } catch (Throwable $e) {
        error_log('[CMS Educación Continua] ' . $e->getMessage());

        educacionRedirigir(
            $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Ocurrió un error al guardar la información. Revisa el registro de errores.',
            'danger'
        );
    }
}
