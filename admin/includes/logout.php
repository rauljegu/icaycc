<?php
//Kill session
/*session_start();
session_unset();
session_destroy();
//echo '<script type="text/javascript">alert("Porfesor/Academico registrado correctamente");</script>';
//header("refresh: 0.1; url = ../index.php");
header("Location: ../index.php");*/



// Cargar configuración centralizada de sesión.
require_once __DIR__ . '/session_config.php';

// Obtener los parámetros actuales de la cookie.
$parametrosCookie = session_get_cookie_params();

// Limpiar variables de sesión.
$_SESSION = [];

// Eliminar la cookie de sesión del navegador.
if (ini_get('session.use_cookies')) {
    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $parametrosCookie['path'],
            'domain' => $parametrosCookie['domain'],
            'secure' => $parametrosCookie['secure'],
            'httponly' => $parametrosCookie['httponly'],
            'samesite' => $parametrosCookie['samesite'] ?? 'Lax'
        ]
    );
}

// Destruir la sesión.
session_destroy();

// Regresar al inicio de sesión.
header('Location: ../index.php');
exit;

?>