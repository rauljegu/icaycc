<?php
/*
 * ==========================================
 * SECRETARÍA ACADÉMICA
 * PROCESAMIENTO DE ACTAS DEL CONSEJO INTERNO
 * ==========================================
 *
 * Se incluye desde secciones.php antes de
 * cualquier salida HTML.
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once dirname(__DIR__, 3) . '/includes/session_config.php';
}

if (!isset($connect) || !($connect instanceof mysqli)) {
    throw new RuntimeException(
        'No está disponible la conexión MySQLi del CMS.'
    );
}

/* ==========================================
   CONFIGURACIÓN
   ========================================== */

$academicaActasRaiz = dirname(__DIR__, 4);

$academicaActasDirectorio =
    $academicaActasRaiz . '/secretarias/sources/actas';

$academicaActasRutaPublica =
    '/secretarias/sources/actas/';

$academicaActasMaximoBytes = 20 * 1024 * 1024; // 20 MB

/* ==========================================
   TOKEN CSRF
   ========================================== */

if (empty($_SESSION['academica_actas_csrf'])) {
    $_SESSION['academica_actas_csrf'] = bin2hex(random_bytes(32));
}

/* ==========================================
   FUNCIONES AUXILIARES
   ========================================== */

if (!function_exists('academicaActasRedirigir')) {
    function academicaActasRedirigir(string $mensaje, string $tipo = 'success'): never
    {
        $_SESSION['academica_actas_mensaje'] = [
            'texto' => $mensaje,
            'tipo'  => $tipo
        ];

        header(
            'Location: secciones.php?seccion=secretaria-academica',
            true,
            303
        );
        exit;
    }
}

if (!function_exists('academicaActasValidarToken')) {
    function academicaActasValidarToken(): void
    {
        $token = $_POST['csrf_token'] ?? '';

        if (
            !is_string($token) ||
            empty($_SESSION['academica_actas_csrf']) ||
            !hash_equals($_SESSION['academica_actas_csrf'], $token)
        ) {
            academicaActasRedirigir(
                'La sesión del formulario expiró. Intenta nuevamente.',
                'danger'
            );
        }
    }
}

if (!function_exists('academicaActasObtenerArchivo')) {
    function academicaActasObtenerArchivo(
        mysqli $connect,
        int $idActa
    ): ?array {
        $sql = "
            SELECT archivo, ruta
            FROM academica_actas
            WHERE id_acta = ?
            LIMIT 1
        ";

        $stmt = $connect->prepare($sql);
        $stmt->bind_param('i', $idActa);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $fila = $resultado->fetch_assoc();

        $stmt->close();

        return $fila ?: null;
    }
}

if (!function_exists('academicaActasEliminarArchivoFisico')) {
    function academicaActasEliminarArchivoFisico(
        ?string $archivo,
        string $directorio
    ): void {
        if (!$archivo) {
            return;
        }

        // Solo se permiten nombres simples de archivo PDF.
        if (!preg_match('/\A[a-zA-Z0-9_-]+\.pdf\z/', $archivo)) {
            return;
        }

        $ruta = $directorio . DIRECTORY_SEPARATOR . $archivo;

        if (is_file($ruta)) {
            @unlink($ruta);
        }
    }
}

if (!function_exists('academicaActasGuardarPDF')) {
    function academicaActasGuardarPDF(
        array $archivo,
        string $directorio,
        int $maximoBytes
    ): string {
        if (
            !isset($archivo['error']) ||
            is_array($archivo['error']) ||
            $archivo['error'] !== UPLOAD_ERR_OK
        ) {
            throw new RuntimeException(
                'No se recibió correctamente el archivo PDF.'
            );
        }

        if (
            empty($archivo['tmp_name']) ||
            !is_uploaded_file($archivo['tmp_name'])
        ) {
            throw new RuntimeException(
                'El archivo recibido no es una carga válida.'
            );
        }

        if ($archivo['size'] <= 0 || $archivo['size'] > $maximoBytes) {
            throw new RuntimeException(
                'El PDF debe tener un tamaño máximo de 20 MB.'
            );
        }

        $extension = strtolower(
            pathinfo($archivo['name'], PATHINFO_EXTENSION)
        );

        if ($extension !== 'pdf') {
            throw new RuntimeException(
                'Únicamente se permiten archivos con extensión PDF.'
            );
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $archivo['tmp_name']);
        finfo_close($finfo);

        if ($mime !== 'application/pdf') {
            throw new RuntimeException(
                'El contenido del archivo no corresponde a un PDF válido.'
            );
        }

        if (!is_dir($directorio) || !is_writable($directorio)) {
            throw new RuntimeException(
                'El directorio de almacenamiento no está disponible para escritura.'
            );
        }

        $nombre = 'acta_' .
            date('Ymd_His') . '_' .
            bin2hex(random_bytes(8)) .
            '.pdf';

        $destino = $directorio . DIRECTORY_SEPARATOR . $nombre;

        if (!move_uploaded_file($archivo['tmp_name'], $destino)) {
            throw new RuntimeException(
                'No fue posible guardar el archivo PDF.'
            );
        }

        return $nombre;
    }
}

/* ==========================================
   PROCESAR SOLICITUD POST
   ========================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Este procesador solo debe intervenir en los formularios de Actas.
    // Los POST de otros módulos se ignoran sin validar su token CSRF.
    $accion = $_POST['accion'] ?? '';

    $accionesActas = [
        'guardar_anio',
        'estado_anio',
        'eliminar_anio',
        'subir_acta',
        'editar_acta',
        'estado_acta',
        'reemplazar_acta',
        'eliminar_acta'
    ];
// Ignorar cualquier POST que no pertenezca al módulo de Actas.
if (!in_array($accion, $accionesActas, true)) {
    return;
}
 // Validar sesión y permisos únicamente para operaciones de Actas.
require_once dirname(__DIR__, 3) . '/includes/functions.php';

if (!isset($chss) || !($chss instanceof Login)) {
    $chss = new Login();
}

// Validar sesión
if (!$chss->SessionCheck()) {
    header('Location: /admin/includes/logout.php');
    exit;
}

// Validar acceso a Secretaría Académica
if (!$chss->CanAccessArea('SECRETARIA_ACADEMICA', 'puede_ver')) {
    http_response_code(403);
    exit('No tienes autorización para administrar las actas de Secretaría Académica.');
}

// Validar CSRF únicamente cuando el POST pertenece a Actas.
academicaActasValidarToken();

try {

        /* ======================================
           1. REGISTRAR O EDITAR AÑO
           ====================================== */

        if ($accion === 'guardar_anio') {

            $idAnio = filter_var(
                $_POST['id_anio'] ?? 0,
                FILTER_VALIDATE_INT
            );

            $anio = filter_var(
                $_POST['anio'] ?? null,
                FILTER_VALIDATE_INT
            );

            $titulo = trim($_POST['titulo'] ?? '');
            $orden = filter_var(
                $_POST['orden'] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (
                !$anio ||
                $anio < 1900 ||
                $anio > 2200 ||
                $titulo === '' ||
                mb_strlen($titulo) > 180 ||
                $orden === false
            ) {
                throw new RuntimeException(
                    'Revisa el año, el título y el orden.'
                );
            }

            if ($idAnio > 0) {

                $sql = "
                    UPDATE academica_actas_anuales
                    SET anio = ?, titulo = ?, orden = ?
                    WHERE id_anio = ?
                ";

                $stmt = $connect->prepare($sql);
                $stmt->bind_param(
                    'isii',
                    $anio,
                    $titulo,
                    $orden,
                    $idAnio
                );

                $stmt->execute();
                $stmt->close();

                academicaActasRedirigir(
                    'Se actualizaron los datos del año.'
                );

            } else {

                $sql = "
                    INSERT INTO academica_actas_anuales
                        (anio, titulo, orden, activo)
                    VALUES (?, ?, ?, 1)
                ";

                $stmt = $connect->prepare($sql);
                $stmt->bind_param(
                    'isi',
                    $anio,
                    $titulo,
                    $orden
                );

                $stmt->execute();
                $stmt->close();

                academicaActasRedirigir(
                    'Se registró el nuevo año.'
                );
            }
        }

        /* ======================================
           2. ACTIVAR / DESACTIVAR AÑO
           ====================================== */

        elseif ($accion === 'estado_anio') {

            $idAnio = filter_var(
                $_POST['id_anio'] ?? 0,
                FILTER_VALIDATE_INT
            );

            $estado = filter_var(
                $_POST['activo'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$idAnio || !in_array($estado, [0, 1], true)) {
                throw new RuntimeException(
                    'Los datos para cambiar el estado no son válidos.'
                );
            }

            $stmt = $connect->prepare("
                UPDATE academica_actas_anuales
                SET activo = ?
                WHERE id_anio = ?
            ");

            $stmt->bind_param('ii', $estado, $idAnio);
            $stmt->execute();
            $stmt->close();

            academicaActasRedirigir(
                'Se actualizó el estado del año.'
            );
        }

        /* ======================================
           3. ELIMINAR AÑO
           Solo si no tiene documentos asociados.
           ====================================== */

        elseif ($accion === 'eliminar_anio') {

            $idAnio = filter_var(
                $_POST['id_anio'] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (!$idAnio) {
                throw new RuntimeException(
                    'El año seleccionado no es válido.'
                );
            }

            $stmt = $connect->prepare("
                SELECT COUNT(*)
                FROM academica_actas
                WHERE id_anio = ?
            ");

            $stmt->bind_param('i', $idAnio);
            $stmt->execute();
            $stmt->bind_result($totalActas);
            $stmt->fetch();
            $stmt->close();

            if ($totalActas > 0) {
                throw new RuntimeException(
                    'No se puede eliminar el año porque tiene documentos asociados. Primero elimina sus actas.'
                );
            }

            $stmt = $connect->prepare("
                DELETE FROM academica_actas_anuales
                WHERE id_anio = ?
            ");

            $stmt->bind_param('i', $idAnio);
            $stmt->execute();

            $eliminados = $stmt->affected_rows;
            $stmt->close();

            if ($eliminados === 0) {
                throw new RuntimeException(
                    'No se encontró el año seleccionado.'
                );
            }

            academicaActasRedirigir(
                'Se eliminó el año.'
            );
        }

        /* ======================================
           4. CARGAR NUEVA ACTA PDF
           ====================================== */

        elseif ($accion === 'subir_acta') {

            $idAnio = filter_var(
                $_POST['id_anio'] ?? 0,
                FILTER_VALIDATE_INT
            );

            $tituloBoton = trim(
                $_POST['titulo_boton'] ?? ''
            );

            $orden = filter_var(
                $_POST['orden'] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (
                !$idAnio ||
                $tituloBoton === '' ||
                mb_strlen($tituloBoton) > 255 ||
                $orden === false
            ) {
                throw new RuntimeException(
                    'Revisa el año, el texto del botón y el orden.'
                );
            }

            // Verificar que exista el año.
            $stmt = $connect->prepare("
                SELECT id_anio
                FROM academica_actas_anuales
                WHERE id_anio = ?
                LIMIT 1
            ");

            $stmt->bind_param('i', $idAnio);
            $stmt->execute();
            $stmt->store_result();

            $existeAnio = $stmt->num_rows > 0;
            $stmt->close();

            if (!$existeAnio) {
                throw new RuntimeException(
                    'El año seleccionado no existe.'
                );
            }

            $nombreArchivo = academicaActasGuardarPDF(
                $_FILES['archivo_pdf'] ?? [],
                $academicaActasDirectorio,
                $academicaActasMaximoBytes
            );

            $rutaPublica = $academicaActasRutaPublica . $nombreArchivo;

            try {

                $stmt = $connect->prepare("
                    INSERT INTO academica_actas
                        (
                            id_anio,
                            titulo_boton,
                            archivo,
                            ruta,
                            orden,
                            activo
                        )
                    VALUES (?, ?, ?, ?, ?, 1)
                ");

                $stmt->bind_param(
                    'isssi',
                    $idAnio,
                    $tituloBoton,
                    $nombreArchivo,
                    $rutaPublica,
                    $orden
                );

                $stmt->execute();
                $stmt->close();

            } catch (Throwable $e) {

                academicaActasEliminarArchivoFisico(
                    $nombreArchivo,
                    $academicaActasDirectorio
                );

                throw $e;
            }

            academicaActasRedirigir(
                'Se cargó correctamente el PDF.'
            );
        }

        /* ======================================
           5. EDITAR DATOS DEL ACTA
           ====================================== */

        elseif ($accion === 'editar_acta') {

            $idActa = filter_var(
                $_POST['id_acta'] ?? 0,
                FILTER_VALIDATE_INT
            );

            $tituloBoton = trim(
                $_POST['titulo_boton'] ?? ''
            );

            $orden = filter_var(
                $_POST['orden'] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (
                !$idActa ||
                $tituloBoton === '' ||
                mb_strlen($tituloBoton) > 255 ||
                $orden === false
            ) {
                throw new RuntimeException(
                    'Revisa el texto del botón y el orden.'
                );
            }

            $stmt = $connect->prepare("
                UPDATE academica_actas
                SET titulo_boton = ?, orden = ?
                WHERE id_acta = ?
            ");

            $stmt->bind_param(
                'sii',
                $tituloBoton,
                $orden,
                $idActa
            );

            $stmt->execute();
            $stmt->close();

            academicaActasRedirigir(
                'Se actualizaron los datos del documento.'
            );
        }

        /* ======================================
           6. ACTIVAR / DESACTIVAR ACTA
           ====================================== */

        elseif ($accion === 'estado_acta') {

            $idActa = filter_var(
                $_POST['id_acta'] ?? 0,
                FILTER_VALIDATE_INT
            );

            $estado = filter_var(
                $_POST['activo'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                !$idActa ||
                !in_array($estado, [0, 1], true)
            ) {
                throw new RuntimeException(
                    'Los datos para cambiar el estado no son válidos.'
                );
            }

            $stmt = $connect->prepare("
                UPDATE academica_actas
                SET activo = ?
                WHERE id_acta = ?
            ");

            $stmt->bind_param('ii', $estado, $idActa);
            $stmt->execute();
            $stmt->close();

            academicaActasRedirigir(
                'Se actualizó el estado del documento.'
            );
        }

        /* ======================================
           7. SUSTITUIR PDF
           ====================================== */

        elseif ($accion === 'reemplazar_acta') {

            $idActa = filter_var(
                $_POST['id_acta'] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (!$idActa) {
                throw new RuntimeException(
                    'El documento seleccionado no es válido.'
                );
            }

            $actaAnterior = academicaActasObtenerArchivo(
                $connect,
                $idActa
            );

            if (!$actaAnterior) {
                throw new RuntimeException(
                    'No se encontró el documento seleccionado.'
                );
            }

            $nombreNuevo = academicaActasGuardarPDF(
                $_FILES['archivo_pdf'] ?? [],
                $academicaActasDirectorio,
                $academicaActasMaximoBytes
            );

            $rutaNueva =
                $academicaActasRutaPublica . $nombreNuevo;

            try {

                $stmt = $connect->prepare("
                    UPDATE academica_actas
                    SET archivo = ?, ruta = ?
                    WHERE id_acta = ?
                ");

                $stmt->bind_param(
                    'ssi',
                    $nombreNuevo,
                    $rutaNueva,
                    $idActa
                );

                $stmt->execute();
                $stmt->close();

            } catch (Throwable $e) {

                academicaActasEliminarArchivoFisico(
                    $nombreNuevo,
                    $academicaActasDirectorio
                );

                throw $e;
            }

            // Eliminar el PDF anterior solo después de actualizar BD.
            academicaActasEliminarArchivoFisico(
                $actaAnterior['archivo'],
                $academicaActasDirectorio
            );

            academicaActasRedirigir(
                'Se sustituyó correctamente el PDF.'
            );
        }

        /* ======================================
           8. ELIMINAR ACTA
           ====================================== */

        elseif ($accion === 'eliminar_acta') {

            $idActa = filter_var(
                $_POST['id_acta'] ?? 0,
                FILTER_VALIDATE_INT
            );

            if (!$idActa) {
                throw new RuntimeException(
                    'El documento seleccionado no es válido.'
                );
            }

            $acta = academicaActasObtenerArchivo(
                $connect,
                $idActa
            );

            if (!$acta) {
                throw new RuntimeException(
                    'No se encontró el documento seleccionado.'
                );
            }

            $stmt = $connect->prepare("
                DELETE FROM academica_actas
                WHERE id_acta = ?
            ");

            $stmt->bind_param('i', $idActa);
            $stmt->execute();

            $eliminados = $stmt->affected_rows;
            $stmt->close();

            if ($eliminados > 0) {

                academicaActasEliminarArchivoFisico(
                    $acta['archivo'],
                    $academicaActasDirectorio
                );
            }

            academicaActasRedirigir(
                'Se eliminó el documento.'
            );
        }

        else {

            throw new RuntimeException(
                'La operación solicitada no es válida.'
            );
        }

    } catch (Throwable $e) {

        error_log(
            '[Secretaría Académica - Actas] ' . $e->getMessage()
        );

        academicaActasRedirigir(
            $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Ocurrió un error al procesar la operación. Revisa el registro de errores.',
            'danger'
        );
    }
}
