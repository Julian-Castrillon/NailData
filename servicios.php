<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$servicios = [];

// Archivar un servicio (pasar a inactivo)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_servicio_eliminar'])) {
    $id_servicio = filter_var($_POST['id_servicio_eliminar'], FILTER_VALIDATE_INT);

    if (!$id_servicio) {
        $mensaje = "Servicio no válido.";
        $tipo_mensaje = "error";
    } else {
        try {
            $sql_pendientes = "SELECT COUNT(*) FROM cita_servicio cs
                               JOIN citas c ON cs.id_cita = c.id_cita
                               WHERE cs.id_servicio = :id_servicio
                                 AND c.estado = 'pendiente'";
            $stmt_pendientes = $conexion->prepare($sql_pendientes);
            $stmt_pendientes->execute([':id_servicio' => $id_servicio]);

            if ((int) $stmt_pendientes->fetchColumn() > 0) {
                $mensaje = "No se puede archivar este servicio porque tiene citas pendientes agendadas.";
                $tipo_mensaje = "error";
            } else {
                $stmt_inactivar = $conexion->prepare("UPDATE servicio SET estado = 'inactivo' WHERE id_servicio = :id_servicio");
                $stmt_inactivar->execute([':id_servicio' => $id_servicio]);
                $mensaje = "Servicio archivado correctamente.";
                $tipo_mensaje = "exito";
            }
        } catch (PDOException $e) {
            $mensaje = "Error al archivar el servicio.";
            $tipo_mensaje = "error";
        }
    }
}

try {
    $stmt = $conexion->prepare(
        "SELECT id_servicio, nombre, tipo, duracion_min
         FROM servicio
         WHERE estado = 'activo'
         ORDER BY tipo ASC, nombre ASC"
    );
    $stmt->execute();
    $servicios = $stmt->fetchAll();
} catch (PDOException $e) {
    $mensaje = "Error al consultar el catálogo de servicios.";
    $tipo_mensaje = "error";
}

$seccion_activa = 'servicios';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo de Servicios - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--mediano">
        <div class="barra-acciones">
            <a href="inicio.php" class="boton-volver">&larr; Volver al panel principal</a>
            <a href="agregar_servicio.php" class="boton">+ Agregar servicio</a>
        </div>

        <section class="tarjeta">
            <div class="tarjeta__encabezado">
                <div>
                    <h2 class="tarjeta__titulo">Catálogo de Servicios</h2>
                    <p class="tarjeta__descripcion">Servicios activos disponibles para agendar citas.</p>
                </div>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <div class="tabla-contenedor">
                <?php if (empty($servicios)): ?>
                    <div class="mensaje-vacio">No hay servicios activos registrados todavía.</div>
                <?php else: ?>
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre del servicio</th>
                                <th>Tipo</th>
                                <th>Duración</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicios as $s): ?>
                                <tr>
                                    <td><strong>#<?= (int) $s['id_servicio'] ?></strong></td>
                                    <td><strong><?= htmlspecialchars($s['nombre']) ?></strong></td>
                                    <td><?= htmlspecialchars($s['tipo'] ?? 'General') ?></td>
                                    <td><?= (int) $s['duracion_min'] ?> min</td>
                                    <td>
                                        <div class="grupo-acciones">
                                            <a href="modificar_servicios.php?id=<?= (int) $s['id_servicio'] ?>" class="btn-accion btn-accion--editar">Modificar</a>

                                            <form method="POST" action="servicios.php" onsubmit="return confirm('¿Deseas archivar este servicio? No se afectará el historial de citas pasadas.');">
                                                <input type="hidden" name="id_servicio_eliminar" value="<?= (int) $s['id_servicio'] ?>">
                                                <button type="submit" class="btn-accion btn-accion--peligro">Archivar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>
</body>
</html>
