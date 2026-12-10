<?php
declare(strict_types=1);

// ==========================================
// AUTENTICACIÓN Y CONTROL DE ACCESO
// ==========================================

require_once __DIR__ . '/settings.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

if (
    !isset($_SESSION['role']) ||
    (int)$_SESSION['role'] !== 1
) {
    http_response_code(403);
    exit('Acceso denegado.');
}

// ==========================================
// VALIDACIÓN CSRF
// ==========================================

$token = (string)($_POST['csrf_usuarios'] ?? '');

if (
    empty($_SESSION['csrf_usuarios']) ||
    !hash_equals($_SESSION['csrf_usuarios'], $token)
) {
    http_response_code(403);
    exit('La solicitud no es válida. Recarga la página.');
}

// ==========================================
// VALIDAR ACCIÓN
// ==========================================

$accion = (string)($_POST['accion'] ?? '');

if (!in_array($accion, ['crear', 'editar'], true)) {
    http_response_code(400);
    exit('Acción no válida.');
}

$idUsuario = 0;

if ($accion === 'editar') {
    $idUsuario = filter_var(
        $_POST['id_usuario'] ?? null,
        FILTER_VALIDATE_INT
    );

    if ($idUsuario === false || $idUsuario <= 0) {
        http_response_code(422);
        exit('El usuario seleccionado no es válido.');
    }
}

// ==========================================
// RECUPERAR Y VALIDAR DATOS
// ==========================================

$idPersonal = null;

if ($accion === 'crear' && ($_POST['id_personal'] ?? '') !== '') {
    $idPersonal = filter_var(
        $_POST['id_personal'],
        FILTER_VALIDATE_INT
    );
}

$name = trim((string)($_POST['name'] ?? ''));
$paterno = trim((string)($_POST['paterno'] ?? ''));
$materno = trim((string)($_POST['materno'] ?? ''));
$login = trim((string)($_POST['login'] ?? ''));
$correo = trim((string)($_POST['correo'] ?? ''));
$password = (string)($_POST['password'] ?? '');

$role = filter_var($_POST['role'] ?? null, FILTER_VALIDATE_INT);
$activo = filter_var($_POST['activo'] ?? null, FILTER_VALIDATE_INT);

if (
    $name === '' ||
    $paterno === '' ||
    $materno === '' ||
    $login === '' ||
    $correo === '' ||
    !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
    !in_array($role, [0, 1], true) ||
    !in_array($activo, [0, 1], true) ||
    ($idPersonal !== null && $idPersonal === false) ||
    ($accion === 'crear' && strlen($password) < 12) ||
    ($accion === 'editar' && $password !== '' && strlen($password) < 12)
) {
    http_response_code(422);
    exit('Verifica los datos del formulario.');
}

if (
    mb_strlen($name) > 250 ||
    mb_strlen($login) > 250 ||
    mb_strlen($correo) > 255
) {
    http_response_code(422);
    exit('Uno o más campos exceden la longitud permitida.');
}

// ==========================================
// TRANSACCIÓN
// ==========================================

$conn->begin_transaction();

try {

    $usuarioActual = null;

    // ======================================
    // RECUPERAR USUARIO PARA EDICIÓN
    // ======================================

    if ($accion === 'editar') {

        $sqlUsuario = "
            SELECT id, id_personal, role, activo
            FROM users
            WHERE id = ?
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = $conn->prepare($sqlUsuario);

        if (!$stmt) {
            throw new RuntimeException('No se pudo consultar el usuario.');
        }

        $stmt->bind_param('i', $idUsuario);
        $stmt->execute();

        $usuarioActual = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$usuarioActual) {
            throw new DomainException('El usuario que intentas editar no existe.');
        }

        // Evitar que el administrador cierre su propio acceso.
        if (
            $idUsuario === (int)($_SESSION['id_usuario'] ?? 0) &&
            ($role !== 1 || $activo !== 1)
        ) {
            throw new DomainException(
                'No puedes desactivar o cambiar tu propio rol de superadministrador.'
            );
        }

        // Evitar dejar el sistema sin superadministradores activos.
        if (
            (int)$usuarioActual['role'] === 1 &&
            (int)$usuarioActual['activo'] === 1 &&
            ($role !== 1 || $activo !== 1)
        ) {
            $sqlAdministradores = "
                SELECT COUNT(*) AS total
                FROM users
                WHERE role = 1
                  AND activo = 1
                  AND id <> ?
            ";

            $stmt = $conn->prepare($sqlAdministradores);

            if (!$stmt) {
                throw new RuntimeException(
                    'No se pudo verificar a los superadministradores.'
                );
            }

            $stmt->bind_param('i', $idUsuario);
            $stmt->execute();

            $totalAdministradores = (int)$stmt
                ->get_result()
                ->fetch_assoc()['total'];

            $stmt->close();

            if ($totalAdministradores === 0) {
                throw new DomainException(
                    'No puedes retirar el acceso al último superadministrador activo.'
                );
            }
        }
    }

    // ======================================
    // COMPROBAR DUPLICADOS
    // ======================================

    if ($accion === 'crear') {

        $sqlDuplicado = "
            SELECT id
            FROM users
            WHERE login = ? OR correo = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sqlDuplicado);

        if (!$stmt) {
            throw new RuntimeException('No se pudo validar la duplicidad.');
        }

        $stmt->bind_param('ss', $login, $correo);

    } else {

        $sqlDuplicado = "
            SELECT id
            FROM users
            WHERE (login = ? OR correo = ?)
              AND id <> ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sqlDuplicado);

        if (!$stmt) {
            throw new RuntimeException('No se pudo validar la duplicidad.');
        }

        $stmt->bind_param('ssi', $login, $correo, $idUsuario);
    }

    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        $stmt->close();

        throw new DomainException(
            'El usuario o correo ya está registrado en otra cuenta.'
        );
    }

    $stmt->close();

    // ======================================
    // VALIDAR VINCULACIÓN CON PERSONAL
    // SOLO AL CREAR
    // ======================================

    if ($accion === 'crear' && $idPersonal !== null) {

        $sqlPersonal = "
            SELECT id_personal
            FROM personal
            WHERE id_personal = ?
              AND activo = 1
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = $conn->prepare($sqlPersonal);

        if (!$stmt) {
            throw new RuntimeException('No se pudo validar el personal.');
        }

        $stmt->bind_param('i', $idPersonal);
        $stmt->execute();

        $personaExiste = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$personaExiste) {
            throw new DomainException(
                'La persona no existe o está inactiva.'
            );
        }

        $sqlVinculado = "
            SELECT id
            FROM users
            WHERE id_personal = ?
            LIMIT 1
            FOR UPDATE
        ";

        $stmt = $conn->prepare($sqlVinculado);

        if (!$stmt) {
            throw new RuntimeException('No se pudo validar la vinculación.');
        }

        $stmt->bind_param('i', $idPersonal);
        $stmt->execute();

        $yaVinculado = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if ($yaVinculado) {
            throw new DomainException(
                'Esta persona ya tiene una cuenta asociada.'
            );
        }
    }

    // ======================================
    // CONTRASEÑA
    // ======================================

    $passwordHash = null;

    if ($accion === 'crear' || $password !== '') {

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            throw new RuntimeException(
                'No se pudo proteger la contraseña.'
            );
        }
    }

    // ======================================
    // CREAR O ACTUALIZAR USUARIO
    // ======================================

    if ($accion === 'crear') {

        $sqlUsuario = "
            INSERT INTO users (
                id_personal,
                name,
                paterno,
                materno,
                login,
                password,
                role,
                activo,
                correo
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ";

        $stmt = $conn->prepare($sqlUsuario);

        if (!$stmt) {
            throw new RuntimeException('No se pudo preparar el registro.');
        }

        $stmt->bind_param(
            'isssssiss',
            $idPersonal,
            $name,
            $paterno,
            $materno,
            $login,
            $passwordHash,
            $role,
            $activo,
            $correo
        );

        if (!$stmt->execute()) {
            throw new RuntimeException('No se pudo crear el usuario.');
        }

        $idUsuario = $stmt->insert_id;
        $stmt->close();

    } else {

        if ($passwordHash !== null) {

            $sqlUsuario = "
                UPDATE users
                SET
                    name = ?,
                    paterno = ?,
                    materno = ?,
                    login = ?,
                    correo = ?,
                    password = ?,
                    role = ?,
                    activo = ?
                WHERE id = ?
            ";

            $stmt = $conn->prepare($sqlUsuario);

            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la actualización.');
            }

            $stmt->bind_param(
                'ssssssiii',
                $name,
                $paterno,
                $materno,
                $login,
                $correo,
                $passwordHash,
                $role,
                $activo,
                $idUsuario
            );

        } else {

            $sqlUsuario = "
                UPDATE users
                SET
                    name = ?,
                    paterno = ?,
                    materno = ?,
                    login = ?,
                    correo = ?,
                    role = ?,
                    activo = ?
                WHERE id = ?
            ";

            $stmt = $conn->prepare($sqlUsuario);

            if (!$stmt) {
                throw new RuntimeException('No se pudo preparar la actualización.');
            }

            $stmt->bind_param(
                'sssssiii',
                $name,
                $paterno,
                $materno,
                $login,
                $correo,
                $role,
                $activo,
                $idUsuario
            );
        }

        if (!$stmt->execute()) {
            throw new RuntimeException('No se pudo actualizar el usuario.');
        }

        $stmt->close();
    }

    // ======================================
    // VALIDAR ÁREAS SELECCIONADAS
    // ======================================

    $areasSeleccionadas = [];

    if ($role === 0) {

        $areasRecibidas = $_POST['areas'] ?? [];

        if (!is_array($areasRecibidas) || empty($areasRecibidas)) {
            throw new DomainException(
                'Debes asignar al menos un área al usuario.'
            );
        }

        foreach ($areasRecibidas as $idArea => $datosArea) {

            if (
                filter_var($idArea, FILTER_VALIDATE_INT) === false ||
                (int)$idArea <= 0 ||
                !is_array($datosArea)
            ) {
                throw new DomainException(
                    'La selección de áreas no es válida.'
                );
            }

            if (($datosArea['asignada'] ?? '') === '1') {
                $areasSeleccionadas[] = (int)$idArea;
            }
        }

        if (empty($areasSeleccionadas)) {
            throw new DomainException(
                'Debes asignar al menos un área al usuario.'
            );
        }

        // Verificar que todas las áreas existan y estén activas.
        $sqlArea = "
            SELECT id_area
            FROM cms_areas
            WHERE id_area = ?
              AND activo = 1
            LIMIT 1
            FOR UPDATE
        ";

        $stmtArea = $conn->prepare($sqlArea);

        if (!$stmtArea) {
            throw new RuntimeException('No se pudieron validar las áreas.');
        }

        foreach ($areasSeleccionadas as $idArea) {

            $stmtArea->bind_param('i', $idArea);
            $stmtArea->execute();

            if ($stmtArea->get_result()->num_rows === 0) {
                $stmtArea->close();

                throw new DomainException(
                    'Una de las áreas seleccionadas no existe o está inactiva.'
                );
            }
        }

        $stmtArea->close();
    }

    // ======================================
    // REEMPLAZAR ASIGNACIONES ANTERIORES
    // ======================================

    $sqlEliminarAreas = "
        DELETE FROM cms_user_areas
        WHERE id_usuario = ?
    ";

    $stmt = $conn->prepare($sqlEliminarAreas);

    if (!$stmt) {
        throw new RuntimeException(
            'No se pudieron actualizar las asignaciones.'
        );
    }

    $stmt->bind_param('i', $idUsuario);
    $stmt->execute();
    $stmt->close();

    // ======================================
    // GUARDAR ÁREAS CON ACCESO COMPLETO
    // ======================================

    if ($role === 0) {

        $sqlAsignacion = "
            INSERT INTO cms_user_areas (
                id_usuario,
                id_area,
                puede_ver,
                puede_crear,
                puede_editar,
                puede_eliminar,
                puede_publicar
            )
            VALUES (?, ?, 1, 1, 1, 1, 1)
        ";

        $stmtAsignacion = $conn->prepare($sqlAsignacion);

        if (!$stmtAsignacion) {
            throw new RuntimeException(
                'No se pudieron preparar las asignaciones.'
            );
        }

        foreach ($areasSeleccionadas as $idArea) {

            $stmtAsignacion->bind_param(
                'ii',
                $idUsuario,
                $idArea
            );

            if (!$stmtAsignacion->execute()) {
                throw new RuntimeException(
                    'No se pudo guardar una asignación de área.'
                );
            }
        }

        $stmtAsignacion->close();
    }

    // ======================================
    // CONFIRMAR TRANSACCIÓN
    // ======================================

    $conn->commit();

    // Renovar token CSRF.
    $_SESSION['csrf_usuarios'] = bin2hex(random_bytes(32));

  $destino = $accion === 'crear'
    ? 'index.php?seccion=usuarios&usuario=creado'
    : 'index.php?seccion=usuarios&usuario=actualizado';

header('Location: ' . $destino, true, 303);
exit;

} catch (DomainException $e) {

    $conn->rollback();

    $_SESSION['mensaje_usuario'] = [
        'tipo' => 'warning',
        'texto' => $e->getMessage()
    ];

    header('Location: index.php?seccion=usuarios', true, 303);
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    error_log(
        'Error al procesar usuario CMS: ' . $e->getMessage()
    );

    $_SESSION['mensaje_usuario'] = [
        'tipo' => 'error',
        'texto' => 'Ocurrió un error al procesar la cuenta. Revisa los datos o contacta al administrador.'
    ];

    header('Location: index.php?seccion=usuarios', true, 303);
    exit;
}
