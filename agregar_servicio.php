<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$nombre_val = "";
$tipo_val = "";
$duracion_val = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_val = trim($_POST['nombre'] ?? '');
    $tipo_val = trim($_POST['tipo'] ?? '');
    $duracion_val = trim($_POST['duracion_min'] ?? '');
    $duracion_int = filter_var($duracion_val, FILTER_VALIDATE_INT);

    if ($nombre_val === "" || $tipo_val === "" || !$duracion_int || $duracion_int < 10 || $duracion_int > 360) {
        $mensaje = "Por favor completa el nombre, la categoría y una duración válida entre 10 y 360 minutos.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sql = "INSERT INTO servicio (nombre, tipo, duracion_min, estado)
                    VALUES (:nombre, :tipo, :duracion_min, 'activo')";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([
                ':nombre' => $nombre_val,
                ':tipo' => $tipo_val,
                ':duracion_min' => $duracion_int
            ]);

            $mensaje = "¡Servicio registrado con éxito!";
            $tipo_mensaje = "exito";
            $nombre_val = "";
            $tipo_val = "";
            $duracion_val = "";
        } catch (PDOException $e) {
            $mensaje = "Error al guardar el servicio.";
            $tipo_mensaje = "error";
        }
    }
}

$seccion_activa = 'servicios';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Servicio - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--angosto">
        <div class="barra-acciones">
            <a href="servicios.php" class="boton-volver">&larr; Volver a servicios</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Agregar Servicio</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Registra un nuevo servicio en el catálogo activo del estudio.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form id="form-agregar-servicio" method="POST" action="agregar_servicio.php">
                <div class="grupo-campo">
                    <label for="nombre" class="campo-etiqueta">Nombre del servicio <span class="campo-obligatorio">*</span></label>
                    <input type="text" id="nombre" name="nombre" class="campo-entrada"
                           value="<?= htmlspecialchars($nombre_val) ?>"
                           placeholder="Ej: Soft Gel con diseño" required>
                </div>

                <div class="grupo-campo">
                    <label for="tipo" class="campo-etiqueta">Categoría / Tipo <span class="campo-obligatorio">*</span></label>
                    <select id="tipo" name="tipo" class="campo-entrada" required>
                        <option value="">-- Selecciona un tipo --</option>
                        <option value="Manicure" <?= $tipo_val === 'Manicure' ? 'selected' : '' ?>>Manicure</option>
                        <option value="Pedicure" <?= $tipo_val === 'Pedicure' ? 'selected' : '' ?>>Pedicure</option>
                        <option value="Spa" <?= $tipo_val === 'Spa' ? 'selected' : '' ?>>Spa</option>
                        <option value="Retoque / Retiro" <?= $tipo_val === 'Retoque / Retiro' ? 'selected' : '' ?>>Retoque / Retiro</option>
                    </select>
                </div>

                <div class="grupo-campo">
                    <label for="duracion_min" class="campo-etiqueta">Duración estimada (en minutos) <span class="campo-obligatorio">*</span></label>
                    <input type="number" id="duracion_min" name="duracion_min" class="campo-entrada"
                           min="10" max="360" step="5"
                           value="<?= htmlspecialchars($duracion_val) ?>"
                           placeholder="Ej: 90" required>
                </div>

                <button type="submit" class="boton boton--ancho">Guardar Servicio</button>
            </form>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <script>
        document.getElementById('form-agregar-servicio').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const tipo = document.getElementById('tipo').value.trim();
            const duracion = Number(document.getElementById('duracion_min').value);
            if (nombre === '' || tipo === '' || isNaN(duracion) || duracion < 10 || duracion > 360) {
                e.preventDefault();
                alert('Completa todos los campos obligatorios con una duración entre 10 y 360 minutos.');
            }
        });
    </script>
</body>
</html>
