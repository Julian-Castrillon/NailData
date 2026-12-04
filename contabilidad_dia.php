<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$fecha_seleccionada = $_GET['fecha'] ?? date('Y-m-d');
$mensaje = "";
$pagos = [];
$total_dia = 0;

try {
    $sql = "SELECT p.id_pago, p.id_cita, p.monto, p.fecha,
                   cl.nombre AS nombre_clienta,
                   c.hora_inicio,
                   COALESCE(GROUP_CONCAT(s.nombre SEPARATOR ', '), 'Sin servicios') AS servicios
            FROM pagos p
            JOIN clientas cl ON p.id_usuario = cl.id_usuario
            JOIN citas c ON p.id_cita = c.id_cita
            LEFT JOIN cita_servicio cs ON c.id_cita = cs.id_cita
            LEFT JOIN servicio s ON cs.id_servicio = s.id_servicio
            WHERE p.fecha = :fecha
            GROUP BY p.id_pago, p.id_cita, p.monto, p.fecha, cl.nombre, c.hora_inicio
            ORDER BY c.hora_inicio ASC";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([':fecha' => $fecha_seleccionada]);
    $pagos = $stmt->fetchAll();

    $stmt_total = $conexion->prepare("SELECT COALESCE(SUM(monto), 0) AS total FROM pagos WHERE fecha = :fecha");
    $stmt_total->execute([':fecha' => $fecha_seleccionada]);
    $total_dia = (float) $stmt_total->fetchColumn();
} catch (PDOException $e) {
    $mensaje = "Error al consultar los ingresos del día.";
}

$seccion_activa = 'contabilidad';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresos por Día - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--mediano">
        <div class="barra-acciones">
            <a href="inicio.php" class="boton-volver">&larr; Volver al panel principal</a>
            <a href="contabilidad_mes.php" class="boton boton--secundario">Ver ingresos por mes</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Ingresos por Día</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Consulta el detalle de pagos registrados para una fecha específica.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--error"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form method="GET" action="contabilidad_dia.php" class="formulario-filtro formulario-filtro--centrado">
                <label for="fecha" class="campo-etiqueta" style="margin: 0;">Selecciona una fecha:</label>
                <input type="date" id="fecha" name="fecha" class="campo-entrada campo-entrada--compacto" value="<?= htmlspecialchars($fecha_seleccionada) ?>" required>
                <button type="submit" class="boton">Consultar</button>
            </form>

            <div class="resumen-total">
                <span>Total recaudado el <?= date('d/m/Y', strtotime($fecha_seleccionada)) ?>:</span>
                <strong>$<?= number_format($total_dia, 0, ',', '.') ?></strong>
            </div>

            <div class="tabla-contenedor">
                <?php if (empty($pagos)): ?>
                    <div class="mensaje-vacio">No hay pagos registrados para esta fecha.</div>
                <?php else: ?>
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Cita</th>
                                <th>Hora</th>
                                <th>Clienta</th>
                                <th>Servicios realizados</th>
                                <th>Monto pagado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pagos as $p): ?>
                                <tr>
                                    <td>#<?= (int) $p['id_cita'] ?></td>
                                    <td><?= date('h:i A', strtotime($p['hora_inicio'])) ?></td>
                                    <td><strong><?= htmlspecialchars($p['nombre_clienta']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['servicios']) ?></td>
                                    <td class="monto-celda">$<?= number_format((float) $p['monto'], 0, ',', '.') ?></td>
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
