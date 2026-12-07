<?php
/*
 * EDUCACIÓN CONTINUA - PROCESADOR CMS
 * Se incluye desde secciones.php antes de generar HTML.
 * Requiere $connect (MySQLi).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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

$educacionRutaDocs = 'ensenanza/docs/';
$educacionRutaImagenes = 'ensenanza/img/servicios/';

$educacionMaximoPDF = 20 * 1024 * 1024;
$educacionMaximoImagen = 5 * 1024 * 1024;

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
        throw new RuntimeException(
            $tipo === 'pdf'
                ? 'El PDF debe tener un tamaño máximo de 20 MB.'
                : 'La imagen debe tener un tamaño máximo de 5 MB.'
        );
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

        /* RECURSOS DOCENTES */
        elseif ($accion === 'guardar_recurso') {
            $id = (int)($_POST['id'] ?? 0);
            $titulo = trim($_POST['titulo'] ?? '');
            $orden = filter_var($_POST['orden'] ?? 0, FILTER_VALIDATE_INT);
            $archivoManual = trim($_POST['archivo_manual'] ?? '');
            $archivoActual = trim($_POST['archivo_actual'] ?? '');

            if ($titulo === '' || mb_strlen($titulo) > 300 || $orden === false) {
                throw new RuntimeException('Revisa el título y el orden del recurso.');
            }

            $archivo = educacionObtenerArchivo(
                $_FILES['archivo_pdf'] ?? [],
                $archivoActual !== '' ? $archivoActual : null,
                $educacionDirectorioDocs,
                $educacionRutaDocs,
                'recurso_',
                'pdf',
                $educacionMaximoPDF,
                $id === 0 && $archivoManual === ''
            );

            if ($archivoManual !== '' && empty($_FILES['archivo_pdf']['name']) && $id === 0) {
                $archivo = $archivoManual;
            }

            if ($archivo === '') {
                throw new RuntimeException('Indica una ruta existente o selecciona un PDF.');
            }

            if ($id > 0) {
                $stmt = $connect->prepare("
                    UPDATE educacion_recursos
                    SET titulo = ?, archivo = ?, orden = ?
                    WHERE id = ?
                ");
                $stmt->bind_param('ssii', $titulo, $archivo, $orden, $id);
            } else {
                $stmt = $connect->prepare("
                    INSERT INTO educacion_recursos (titulo, archivo, orden, activo)
                    VALUES (?, ?, ?, 1)
                ");
                $stmt->bind_param('ssi', $titulo, $archivo, $orden);
            }

            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se guardó el recurso docente.');
        }

        elseif ($accion === 'estado_recurso') {
            $id = educacionValidarId($_POST['id'] ?? 0);
            $estado = (int)($_POST['activo'] ?? -1);

            if (!in_array($estado, [0, 1], true)) {
                throw new RuntimeException('El estado seleccionado no es válido.');
            }

            $stmt = $connect->prepare("UPDATE educacion_recursos SET activo = ? WHERE id = ?");
            $stmt->bind_param('ii', $estado, $id);
            $stmt->execute();
            $stmt->close();

            educacionRedirigir('Se actualizó el estado del recurso.');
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
