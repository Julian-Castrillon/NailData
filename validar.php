<?php
session_start();
require_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.html");
    exit;
}

$usuario_ingresado = trim($_POST['usuario'] ?? '');
$clave_ingresada = trim($_POST['clave'] ?? '');

if ($usuario_ingresado === "" || $clave_ingresada === "") {
    header("Location: index.html?error=2");
    exit;
}

try {
    $sql = "SELECT id_usuario, usuario, rol
            FROM usuario
            WHERE usuario = :u AND contrasena = :p";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([
        ':u' => $usuario_ingresado,
        ':p' => $clave_ingresada
    ]);

    $cuenta = $stmt->fetch();

    if ($cuenta) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $cuenta['id_usuario'];
        $_SESSION['usuario'] = $cuenta['usuario'];
        $_SESSION['rol'] = $cuenta['rol'];

        header("Location: inicio.php");
        exit;
    } else {
        header("Location: index.html?error=1");
        exit;
    }
} catch (PDOException $e) {
    http_response_code(500);
    exit("Ocurrió un error al validar el inicio de sesión.");
}
?>
