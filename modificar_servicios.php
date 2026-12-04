<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$id_servicio = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id_servicio) {
    header("Location: servicios.php");
    exit;
}

$mensaje = "";
$tipo_mensaje = "";
$servicio_actual = null;
$tiene_pendientes = false;

// Verificar si hay citas pendientes con este servicio
try {
    $sql_check = "SELECT COUNT(*) FROM cita_servicio cs
                  JOIN citas c ON cs.id_cita = c.id_cita
                  WHERE cs.id_servicio = :id_servicio
                    AND c.estado = 'pendiente'";
    $stmt_check = $conexion->prepare($sql_check);
    $stmt_check->execute([':id_servicio' => $id_servicio]);

    if ((int) $stmt_check->fetchColumn() > 0) {
        $tiene_pendientes = true;
        $mensaje = "Este servicio no se puede modificar porque tiene citas pendientes agendadas.";
        $tipo_mensaje = "error";
    }
} catch (PDOException $e) {
    $mensaje = "Error al verificar las citas del servicio.";
    $tipo_mensaje = "error";
}

// Inactivar el anterior y crear el nuevo servicio dentro de una transacción
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$tiene_pendientes) {
    $nombre_servicio = trim($_POST['nombre'] ?? '');
    $tipo = trim($_POST['tipo'] ?? '');
    $duracion_int = filter_var($_POST['duracion_min'] ?? '', FILTER_VALIDATE_INT);

    if ($nombre_servicio === "" || $tipo === "" || !$duracion_int || $duracion_int < 10 || $duracion_int > 360) {
        $mensaje = "Por favor completa el nombre, la categoría y una duración válida (10 a 360 minutos).";
        $tipo_mensaje = "error";
    } else {
        try {
            $conexion->beginTransaction();

            $stmt_inactivar = $conexion->prepare("UPDATE servicio SET estado = 'inactivo' WHERE id_servicio = :id_servicio");
            $stmt_inactivar->execute([':id_servicio' => $id_servicio]);

            $stmt_nuevo = $conexion->prepare(
                "INSERT INTO servicio (nombre, tipo, duracion_min, estado)
                 VALUES (:nombre, :tipo, :duracion_min, 'activo')"
            );
            $stmt_nuevo->execute([
                ':nombre' => $nombre_servicio,
                ':tipo' => $tipo,
                ':duracion_min' => $duracion_int
            ]);

            $id_servicio = (int) $conexion->lastInsertId();
            $conexion->commit();

            $mensaje = "Servicio actualizado correctamente (conservando el historial de citas anteriores).";
            $tipo_mensaje = "exito";
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $mensaje = "Error al modificar el servicio.";
            $tipo_mensaje = "error";
        }
    }
}

// Cargar datos del servicio activo
try {
    $stmt_uno = $conexion->prepare(
        "SELECT id_servicio, nombre, tipo, duracion_min
         FROM servicio
         WHERE id_servicio = :id_servicio AND estado = 'activo'"
    );
    $stmt_uno->execute([':id_servicio' => $id_servicio]);
    $servicio_actual = $stmt_uno->fetch();

    if (!$servicio_actual) {
        header("Location: servicios.php");
        exit;
    }
} catch (PDOException $e) {
    $mensaje = "Error al cargar el servicio.";
    $tipo_mensaje = "error";
}

$seccion_activa = 'servicios';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Servicio - NailData</title>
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
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Modificar Servicio</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Al guardar, el servicio anterior se archiva para proteger el historial de citas pasadas.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form id="form-modificar-servicio" method="POST" action="modificar_servicios.php?id=<?= (int) $servicio_actual['id_servicio'] ?>">
                <div class="grupo-campo">
                    <label for="nombre" class="campo-etiqueta">Nombre del servicio <span class="campo-obligatorio">*</span></label>
                    <input type="text" id="nombre" name="nombre" class="campo-entrada"
                           value="<?= htmlspecialchars($servicio_actual['nombre']) ?>"
                           <?= $tiene_pendientes ? 'disabled' : '' ?> required>
                </div>

                <div class="grupo-campo">
                    <label for="tipo" class="campo-etiqueta">Categoría / Tipo <span class="campo-obligatorio">*</span></label>
                    <select id="tipo" name="tipo" class="campo-entrada" <?= $tiene_pendientes ? 'disabled' : '' ?> required>
                        <option value="Manicure" <?= ($servicio_actual['tipo'] === 'Manicure') ? 'selected' : '' ?>>Manicure</option>
                        <option value="Pedicure" <?= ($servicio_actual['tipo'] === 'Pedicure') ? 'selected' : '' ?>>Pedicure</option>
                        <option value="Spa" <?= ($servicio_actual['tipo'] === 'Spa') ? 'selected' : '' ?>>Spa</option>
                        <option value="Retoque / Retiro" <?= ($servicio_actual['tipo'] === 'Retoque / Retiro') ? 'selected' : '' ?>>Retoque / Retiro</option>
                    </select>
                </div>

                <div class="grupo-campo">
                    <label for="duracion_min" class="campo-etiqueta">Duración estimada (en minutos) <span class="campo-obligatorio">*</span></label>
                    <input type="number" id="duracion_min" name="duracion_min" class="campo-entrada"
                           min="10" max="360" step="5"
                           value="<?= (int) $servicio_actual['duracion_min'] ?>"
                           <?= $tiene_pendientes ? 'disabled' : '' ?> required>
                </div>

                <?php if (!$tiene_pendientes): ?>
                    <button type="submit" class="boton boton--ancho">Guardar Cambios</button>
                <?php endif; ?>
            </form>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <?php if (!$tiene_pendientes): ?>
    <script>
        document.getElementById('form-modificar-servicio').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const duracion = Number(document.getElementById('duracion_min').value);
            if (nombre === '' || isNaN(duracion) || duracion < 10 || duracion > 360) {
                e.preventDefault();
                alert('Completa el nombre y una duración válida entre 10 y 360 minutos.');
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
