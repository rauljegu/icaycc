
<?php
/*
|--------------------------------------------------------------------------
| PROCESAMIENTO CMS - SECRETARÍA ACADÉMICA
|--------------------------------------------------------------------------
| Requiere:
|   - Conexión MySQLi disponible en $connect.
|   - Tablas academica_tabs y academica_contenidos.
*/

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($connect) || !($connect instanceof mysqli)) {
    error_log('academica_procesar.php: conexión MySQLi no disponible.');
    return;
}

/*
|--------------------------------------------------------------------------
| CONFIGURACIÓN
|--------------------------------------------------------------------------
| Ajustar el valor de seccion al identificador que utiliza el menú CMS.
*/

$urlRetornoAcademica = basename($_SERVER['PHP_SELF'])
    . '?seccion=secretaria-academica#academica-admin';

function academicaRedirigir(string $estado): void
{
    $idTab = (int)($_POST['id_tab'] ?? $_GET['id_tab'] ?? 0);

    $url = basename($_SERVER['PHP_SELF'])
         . '?seccion=secretaria-academica'
         . '&academica=' . urlencode($estado);

    if ($idTab > 0) {
        $url .= '&id_tab=' . $idTab;
    }

    header('Location: ' . $url);
    exit;
}

function academicaTextoSeguro($valor): string
{
    return trim((string)($valor ?? ''));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}

/*
|--------------------------------------------------------------------------
| VALIDACIÓN CSRF
|--------------------------------------------------------------------------
*/

$tokenSesion = $_SESSION['csrf_academica'] ?? '';
$tokenFormulario = $_POST['csrf_academica'] ?? '';

if (
    $tokenSesion === '' ||
    $tokenFormulario === '' ||
    !hash_equals($tokenSesion, $tokenFormulario)
) {
    academicaRedirigir('error_token');
}

$accion = $_POST['accion_academica'] ?? '';

try {

    /*
    |--------------------------------------------------------------------------
    | 1. GUARDAR CONTENIDO (ALTA O EDICIÓN)
    |--------------------------------------------------------------------------
    */

    if ($accion === 'guardar') {

        $idContenido = (int)($_POST['id_contenido'] ?? 0);
        $idTab = (int)($_POST['id_tab'] ?? 0);

        $tipo = $_POST['tipo'] ?? 'general';

        $titulo = academicaTextoSeguro($_POST['titulo'] ?? '');
        $contenido = $_POST['contenido_html'] ?? '';
        $url = academicaTextoSeguro($_POST['url'] ?? '');
        $textoEnlace = academicaTextoSeguro(
            $_POST['texto_enlace'] ?? ''
        );

        $orden = (int)($_POST['orden'] ?? 0);

        $tiposPermitidos = [
            'general',
            'contacto',
            'acordeon',
            'enlace'
        ];

        if (
            $idTab <= 0 ||
            !in_array($tipo, $tiposPermitidos, true) ||
            $titulo === ''
        ) {
            academicaRedirigir('error_datos');
        }

        // Comprobar que la pestaña existe.
        $stmtTab = $connect->prepare("
            SELECT id_tab
            FROM academica_tabs
            WHERE id_tab = ?
            AND activo = 1
            LIMIT 1
        ");

        $stmtTab->bind_param('i', $idTab);
        $stmtTab->execute();

        $tabExiste = $stmtTab->get_result()->num_rows > 0;
        $stmtTab->close();

        if (!$tabExiste) {
            academicaRedirigir('error_tab');
        }

        if ($idContenido > 0) {

            // Actualizar contenido existente.
            $stmt = $connect->prepare("
                UPDATE academica_contenidos
                SET
                    id_tab = ?,
                    tipo = ?,
                    titulo = ?,
                    contenido_html = ?,
                    url = ?,
                    texto_enlace = ?,
                    orden = ?
                WHERE id_contenido = ?
            ");

            $stmt->bind_param(
                'isssssii',
                $idTab,
                $tipo,
                $titulo,
                $contenido,
                $url,
                $textoEnlace,
                $orden,
                $idContenido
            );

            $stmt->execute();
            $stmt->close();

            academicaRedirigir('actualizado');

        } else {

            // Insertar contenido nuevo.
            $stmt = $connect->prepare("
                INSERT INTO academica_contenidos (
                    id_tab,
                    tipo,
                    titulo,
                    contenido_html,
                    url,
                    texto_enlace,
                    orden,
                    activo
                ) VALUES (?, ?, ?, ?, ?, ?, ?, 1)
            ");

            $stmt->bind_param(
                'isssssi',
                $idTab,
                $tipo,
                $titulo,
                $contenido,
                $url,
                $textoEnlace,
                $orden
            );

            $stmt->execute();
            $stmt->close();

            academicaRedirigir('registrado');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | 2. CAMBIAR ESTADO
    |--------------------------------------------------------------------------
    */

    if ($accion === 'estado') {

        $idContenido = (int)($_POST['id_contenido'] ?? 0);
        $nuevoEstado = (int)($_POST['activo'] ?? 0);

        if (
            $idContenido <= 0 ||
            !in_array($nuevoEstado, [0, 1], true)
        ) {
            academicaRedirigir('error_datos');
        }

        $stmt = $connect->prepare("
            UPDATE academica_contenidos
            SET activo = ?
            WHERE id_contenido = ?
        ");

        $stmt->bind_param(
            'ii',
            $nuevoEstado,
            $idContenido
        );

        $stmt->execute();
        $stmt->close();

        academicaRedirigir('estado_ok');
    }

    /*
    |--------------------------------------------------------------------------
    | 3. ELIMINACIÓN LÓGICA
    |--------------------------------------------------------------------------
    */

    if ($accion === 'eliminar') {

        $idContenido = (int)($_POST['id_contenido'] ?? 0);

        if ($idContenido <= 0) {
            academicaRedirigir('error_datos');
        }

        $stmt = $connect->prepare("
            UPDATE academica_contenidos
            SET activo = 0
            WHERE id_contenido = ?
        ");

        $stmt->bind_param('i', $idContenido);
        $stmt->execute();
        $stmt->close();

        academicaRedirigir('eliminado');
    }

    /*
    |--------------------------------------------------------------------------
    | 4. CAMBIAR ORDEN
    |--------------------------------------------------------------------------
    */

    if ($accion === 'orden') {

        $idContenido = (int)($_POST['id_contenido'] ?? 0);
        $nuevoOrden = (int)($_POST['orden'] ?? 0);

        if ($idContenido <= 0) {
            academicaRedirigir('error_datos');
        }

        $stmt = $connect->prepare("
            UPDATE academica_contenidos
            SET orden = ?
            WHERE id_contenido = ?
        ");

        $stmt->bind_param(
            'ii',
            $nuevoOrden,
            $idContenido
        );

        $stmt->execute();
        $stmt->close();

        academicaRedirigir('orden_ok');
    }

    academicaRedirigir('error_accion');

} catch (Throwable $e) {

    error_log(
        'Error en módulo Secretaría Académica: '
        . $e->getMessage()
    );

    academicaRedirigir('error_general');
}
