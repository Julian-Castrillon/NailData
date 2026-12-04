<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header("Location: index.html");
    exit;
}

if (($_SESSION['rol'] ?? '') !== 'administradora') {
    header("Location: inicio.php");
    exit;
}
?>
