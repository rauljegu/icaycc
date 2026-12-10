<?php
class Login {


	public function LoginSystem() {

		global $conn;

		// Procesar únicamente solicitudes POST.
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}
		
		// Validar token CSRF.
		if (
			!isset($_SESSION['csrf_token'], $_POST['csrf_token']) ||
			!is_string($_SESSION['csrf_token']) ||
			!is_string($_POST['csrf_token']) ||
			!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
		) {
			$response = [
				"status" => "warning",
				"message" => "La solicitud ha expirado o no es válida. Recarga el formulario e intenta nuevamente."
			];

			header(
				"Location: ../index.php?response=" .
				urlencode(json_encode($response, JSON_UNESCAPED_UNICODE)),
				true,
				303
			);
			exit;
		}

		$username = trim($_POST['login'] ?? '');
		$password = $_POST['password'] ?? '';
		$ip = $_SERVER['REMOTE_ADDR'] ?? '';

		// Validar campos.
		if ($username === '' || $password === '' || $ip === '') {
			$response = [
				"status" => "error",
				"message" => "Revise sus credenciales."
			];

			header("Location: ../index.php?response=" .
				urlencode(json_encode($response, JSON_UNESCAPED_UNICODE)));
			exit;
		}

		// Consultar intentos fallidos durante los últimos 15 minutos.
		$intentos = $this->obtenerIntentosFallidos($username, $ip);

		// Si falla la consulta, impedir la autenticación.
		if ($intentos === false) {
			http_response_code(500);
			exit("No fue posible validar el acceso. Intente más tarde.");
		}

		// Bloquear temporalmente al alcanzar cinco intentos.
		if ($intentos >= 5) {
			$response = [
				"status" => "error",
				"message" => "Demasiados intentos fallidos. Intente nuevamente después de 15 minutos."
			];

			header("Location: ../index.php?response=" .
				urlencode(json_encode($response, JSON_UNESCAPED_UNICODE)));
			exit;
		}

		// Buscar cuenta activa.
		$query = "SELECT login, password
				  FROM users
				  WHERE login = ? AND activo = 1
				  LIMIT 1";

		$stmt = $conn->prepare($query);

		if (!$stmt) {
			error_log("Error preparando consulta LoginSystem: " . $conn->error);
			http_response_code(500);
			exit("Error interno de autenticación.");
		}

		$stmt->bind_param("s", $username);
		$stmt->execute();
		$stmt->store_result();
		$stmt->bind_result($loginDB, $hashDB);

		$autenticado = false;

		if ($stmt->fetch()) {
			$autenticado = password_verify($password, $hashDB);
		}

		$stmt->close();

		// Credenciales incorrectas o cuenta inexistente/inactiva.
		if (!$autenticado) {

			$this->registrarIntentoFallido($username, $ip);

			$response = [
				"status" => "error",
				"message" => "Revise sus credenciales o verifique que su cuenta esté activa."
			];

			header("Location: ../index.php?response=" .
				urlencode(json_encode($response, JSON_UNESCAPED_UNICODE)));
			exit;
		}

		// Actualizar el hash si requiere una nueva configuración.
		if (password_needs_rehash($hashDB, PASSWORD_DEFAULT)) {

			$nuevoHash = password_hash($password, PASSWORD_DEFAULT);

			$update = $conn->prepare(
				"UPDATE users SET password = ? WHERE login = ?"
			);

			if ($update) {
				$update->bind_param("ss", $nuevoHash, $loginDB);

				if (!$update->execute()) {
					error_log("Error actualizando hash: " . $update->error);
				}

				$update->close();
			}
		}

		// Limpiar intentos fallidos anteriores de esta cuenta e IP.
		$delete = $conn->prepare(
			"DELETE FROM login_attempts WHERE login = ? AND ip_address = ?"
		);

		if ($delete) {
			$delete->bind_param("ss", $loginDB, $ip);
			$delete->execute();
			$delete->close();
		}

		// Regenerar identificador de sesión.
		session_regenerate_id(true);

		// Limpiar datos anteriores de autenticación.
		$_SESSION = [];

		// Guardar datos mínimos de la sesión autenticada.
		$_SESSION['login'] = $loginDB;

		// Registrar inicio y última actividad.
		$_SESSION['session_created'] = time();
		$_SESSION['last_activity'] = time();
	}

	private function obtenerIntentosFallidos($username, $ip) {
		global $conn;

		$sql = "SELECT COUNT(*)
				FROM login_attempts
				WHERE login = ?
				  AND ip_address = ?
				  AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)";

		$stmt = $conn->prepare($sql);

		if (!$stmt) {
			error_log("Error consultando intentos de login: " . $conn->error);
			return false;
		}

		$stmt->bind_param("ss", $username, $ip);
		$stmt->execute();
		$stmt->bind_result($total);
		$stmt->fetch();
		$stmt->close();

		return (int)$total;
	}

	private function registrarIntentoFallido($username, $ip) {
		global $conn;

		$sql = "INSERT INTO login_attempts (login, ip_address)
				VALUES (?, ?)";

		$stmt = $conn->prepare($sql);

		if (!$stmt) {
			error_log("Error registrando intento de login: " . $conn->error);
			return false;
		}

		$stmt->bind_param("ss", $username, $ip);
		$resultado = $stmt->execute();
		$stmt->close();

		return $resultado;
	}

	
	/**
	 * Generar y conservar un token CSRF para la sesión.
	 */
	public function GenerarTokenCSRF() {

		if (
			empty($_SESSION['csrf_token']) ||
			!is_string($_SESSION['csrf_token'])
		) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['csrf_token'];
	}

	/**
	 * Validar el token CSRF recibido mediante POST.
	 */
	public function ValidarTokenCSRF() {

		if (
			!isset($_SESSION['csrf_token']) ||
			!isset($_POST['csrf_token']) ||
			!is_string($_SESSION['csrf_token']) ||
			!is_string($_POST['csrf_token'])
		) {
			return false;
		}

		return hash_equals(
			$_SESSION['csrf_token'],
			$_POST['csrf_token']
		);
	}

	
	public function SessionVerify() {
		if(isset($_SESSION['login'])){
			header("location: includes/checkuser.php"); // Check user session and role
		}
	}
	
/*public function SessionCheck() {

    global $conn;

    if (!isset($_SESSION['login'])) {
        return false;
    }

    $user_check = $_SESSION['login'];

    $query = "
        SELECT
            p.id_personal,
            u.correo,
            u.role,
            u.activo,
            u.name
        FROM users u
        LEFT JOIN personal p
            ON u.correo = p.correo
        WHERE u.login = ?
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        error_log("Error SQL: " . $conn->error);
        return false;
    }

    $stmt->bind_param("s", $user_check);
    $stmt->execute();

    $stmt->bind_result(
        $id_personal,
        $correo,
        $role,
        $activo,
        $name
    );

    if ($stmt->fetch()) {

        $_SESSION["id"] = $id_personal;
        $_SESSION["name"] = !empty($name) ? $name : $user_check;
        $_SESSION["mail"] = $correo;
        $_SESSION["role"] = (int)$role;

        $stmt->close();

        return true;
    }

    $stmt->close();

    session_unset();
    session_destroy();

    return false;
}
*/


	public function SessionCheck() {

		global $conn;

		// Debe existir una sesión autenticada.
		if (!isset($_SESSION['login'])) {
			return false;
		}

		$ahora = time();

		// Límites de duración.
		$tiempoInactividad = 30 * 60; // 30 minutos.
		//$tiempoInactividad = 60; // 1 minuto, solamente para pruebas.
		$duracionMaxima = 8 * 60 * 60; // 8 horas.

		// Inicializar tiempos para sesiones anteriores a este cambio.
		if (!isset($_SESSION['session_created'])) {
			$_SESSION['session_created'] = $ahora;
		}

		if (!isset($_SESSION['last_activity'])) {
			$_SESSION['last_activity'] = $ahora;
		}

		$inicioSesion = (int) $_SESSION['session_created'];
		$ultimaActividad = (int) $_SESSION['last_activity'];

		// Comprobar expiración por inactividad o duración máxima.
		$sesionExpirada = (
			($ahora - $ultimaActividad) >= $tiempoInactividad ||
			($ahora - $inicioSesion) >= $duracionMaxima
		);

		if ($sesionExpirada) {

			// Eliminar variables de sesión.
			$_SESSION = [];

			// Eliminar la cookie del navegador.
			if (ini_get('session.use_cookies')) {

				$parametrosCookie = session_get_cookie_params();

				setcookie(
					session_name(),
					'',
					[
						'expires' => $ahora - 42000,
						'path' => $parametrosCookie['path'],
						'domain' => $parametrosCookie['domain'],
						'secure' => $parametrosCookie['secure'],
						'httponly' => $parametrosCookie['httponly'],
						'samesite' => $parametrosCookie['samesite'] ?? 'Lax'
					]
				);
			}

			session_destroy();

			return false;
		}

		// Consultar si la cuenta continúa activa.
		$user_check = $_SESSION['login'];

		$query = "
			SELECT u.id, u.id_personal, u.correo, u.role, u.activo, u.name
			FROM users u
			WHERE u.login = ?
			  AND u.activo = 1
			LIMIT 1
		";

		$stmt = $conn->prepare($query);

		if (!$stmt) {
			error_log("Error SQL SessionCheck: " . $conn->error);
			return false;
		}

		$stmt->bind_param("s", $user_check);
		$stmt->execute();

		$stmt->bind_result(
			$id_usuario,
			$id_personal,
			$correo,
			$role,
			$activo,
			$name
		);

		if ($stmt->fetch()) {

			$_SESSION["id_usuario"] = (int) $id_usuario;
			$_SESSION["id"] = $id_personal;
			$_SESSION["name"] = !empty($name) ? $name : $user_check;
			$_SESSION["mail"] = $correo;
			$_SESSION["role"] = (int) $role;

			// Actualizar última actividad.
			$_SESSION['last_activity'] = $ahora;

			$stmt->close();

			return true;
		}

		$stmt->close();

		// La cuenta ya no existe o está desactivada.
		$_SESSION = [];
		session_destroy();

		return false;
	}

/*	public function UserType() {
		//if user role is 1, redirect to admin page
		if ($_SESSION["role"] === intval(0)) {
			//  header("Location:../user/superuser/");
				header("Location: ../user/user/index.php?response=" . urlencode(json_encode(["status" => "success", "message" => "Bienvenido"])));
				exit;
		}
		//if user role is 0, redirect to user page
		if ($_SESSION["role"] == 1) {
			header("Location: ../user/admin/index.php?response=" . urlencode(json_encode(["status" => "success", "message" => "Bienvenido"])));
			exit;

		}
	



	}*/


public function CanAccessArea($codigoArea, $permiso = 'puede_ver') {

    global $conn;

    // Validar que exista una sesión
    if (!isset($_SESSION['id_usuario'], $_SESSION['role'])) {
        return false;
    }

    // Los superadministradores tienen acceso global
    if ((int)$_SESSION['role'] === 1) {
        return true;
    }

    // Validar los tipos de permisos admitidos
    $permisosValidos = [
        'puede_ver',
        'puede_crear',
        'puede_editar',
        'puede_eliminar',
        'puede_publicar'
    ];

    if (!in_array($permiso, $permisosValidos, true)) {
        return false;
    }

    // Solo los usuarios normales pueden continuar
    if ((int)$_SESSION['role'] !== 0) {
        return false;
    }

    $idUsuario = (int)$_SESSION['id_usuario'];

    // Tener acceso al área implica todos sus permisos
    $query = "
        SELECT 1
        FROM cms_user_areas ua
        INNER JOIN cms_areas a
            ON a.id_area = ua.id_area
        WHERE ua.id_usuario = ?
          AND a.codigo = ?
          AND a.activo = 1
          AND ua.puede_ver = 1
        LIMIT 1
    ";

    $stmt = $conn->prepare($query);

    if (!$stmt) {
        error_log("Error SQL CanAccessArea: " . $conn->error);
        return false;
    }

    $stmt->bind_param("is", $idUsuario, $codigoArea);
    $stmt->execute();
    $stmt->store_result();

    $autorizado = ($stmt->num_rows > 0);

    $stmt->close();

    return $autorizado;
}

public function CanAccessSection($seccion) {

    // Validar sesión
    if (!isset($_SESSION['id_usuario'], $_SESSION['role'])) {
        return false;
    }

    // Superadministrador: acceso global
    if ((int)$_SESSION['role'] === 1) {
        return true;
    }

    $idUsuario = (int)$_SESSION['id_usuario'];

    // Inicio está disponible para cualquier usuario autenticado
    if ($seccion === 'inicio') {
        return true;
    }

    // Obtener dinámicamente las áreas asignadas al usuario
    $sql = "
        SELECT a.codigo
        FROM cms_user_areas ua
        INNER JOIN cms_areas a
            ON ua.id_area = a.id_area
        WHERE ua.id_usuario = ?
          AND ua.puede_ver = 1
          AND a.activo = 1
    ";

   global $conn;

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $idUsuario);
$stmt->execute();

$stmt->bind_result($codigo);

$areasUsuario = [];

while ($stmt->fetch()) {
    $areasUsuario[] = $codigo;
}

$stmt->close();

    // Convertir el nombre de la sección a su código de área
    $codigoArea = strtoupper(
        str_replace('-', '_', $seccion)
    );

    // Equivalencia de nombre: Quiénes somos corresponde a Dirección
    if ($seccion === 'quienes-somos') {
        $codigoArea = 'DIRECCION';
    }

    // Comprobar si el usuario tiene asignada el área correspondiente
    return in_array($codigoArea, $areasUsuario, true);
}
public function UserType() {

    if (!isset($_SESSION["role"])) {
        header("Location: ../index.php");
        exit;
    }

    $role = (int)$_SESSION["role"];

  // Usuario normal
if ($role === 0) {

    header("Location: ../user/user/secciones.php?response=" .
        urlencode(json_encode([
            "status" => "success",
            "message" => "Bienvenido"
        ])));

    exit;
}

 // Administrador del sistema
if ($role === 1) {

    $response = urlencode(json_encode([
        "status" => "success",
        "message" => "Bienvenido"
    ], JSON_UNESCAPED_UNICODE));

    header("Location: ../user/admin/index.php?seccion=usuarios&response=" . $response);
    exit;
}

    // Rol no reconocido
    session_unset();
    session_destroy();

    header("Location: ../index.php");
    exit;
}

}
class UserFunctions{
	public function UserName() {
		$username = $_SESSION["name"];
		echo $username;
	}	
}

class UserFunctionsid{
	public function id() {
		$id = $_SESSION["id"];
		echo $id;
	}
}