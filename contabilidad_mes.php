<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mes_seleccionado = $_GET['mes'] ?? date('Y-m');
$mensaje = "";
$pagos = [];
$total_mes = 0;

$partes_fecha = explode('-', $mes_seleccionado);
$anio = $partes_fecha[0] ?? date('Y');
$mes = $partes_fecha[1] ?? date('m');

try {
    $sql = "SELECT p.id_pago, p.id_cita, p.monto, p.fecha,
                   cl.nombre AS nombre_clienta,
                   COALESCE(GROUP_CONCAT(s.nombre SEPARATOR ', '), 'Sin servicios') AS servicios
            FROM pagos p
            JOIN clientas cl ON p.id_usuario = cl.id_usuario
            JOIN citas c ON p.id_cita = c.id_cita
            LEFT JOIN cita_servicio cs ON c.id_cita = cs.id_cita
            LEFT JOIN servicio s ON cs.id_servicio = s.id_servicio
            WHERE YEAR(p.fecha) = :anio AND MONTH(p.fecha) = :mes
            GROUP BY p.id_pago, p.id_cita, p.monto, p.fecha, cl.nombre
            ORDER BY p.fecha DESC, p.id_pago DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->execute([':anio' => $anio, ':mes' => $mes]);
    $pagos = $stmt->fetchAll();

    $stmt_total = $conexion->prepare(
        "SELECT COALESCE(SUM(monto), 0) AS total
         FROM pagos
         WHERE YEAR(fecha) = :anio AND MONTH(fecha) = :mes"
    );
    $stmt_total->execute([':anio' => $anio, ':mes' => $mes]);
    $total_mes = (float) $stmt_total->fetchColumn();
} catch (PDOException $e) {
    $mensaje = "Error al consultar los ingresos del mes.";
}

$seccion_activa = 'contabilidad';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresos por Mes - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--mediano">
        <div class="barra-acciones">
            <a href="inicio.php" class="boton-volver">&larr; Volver al panel principal</a>
            <a href="contabilidad_dia.php" class="boton boton--secundario">Ver ingresos por día</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Ingresos por Mes</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Resumen mensual de todos los pagos registrados en el estudio.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--error"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form method="GET" action="contabilidad_mes.php" class="formulario-filtro formulario-filtro--centrado">
                <label for="mes" class="campo-etiqueta" style="margin: 0;">Selecciona el mes:</label>
                <input type="month" id="mes" name="mes" class="campo-entrada campo-entrada--compacto" value="<?= htmlspecialchars($mes_seleccionado) ?>" required>
                <button type="submit" class="boton">Consultar</button>
            </form>

            <div class="resumen-total">
                <span>Total recaudado en <?= htmlspecialchars($mes_seleccionado) ?>:</span>
                <strong>$<?= number_format($total_mes, 0, ',', '.') ?></strong>
            </div>

            <div class="tabla-contenedor">
                <?php if (empty($pagos)): ?>
                    <div class="mensaje-vacio">No hay pagos registrados para este mes.</div>
                <?php else: ?>
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Cita</th>
                                <th>Clienta</th>
                                <th>Servicios realizados</th>
                                <th>Monto pagado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pagos as $p): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($p['fecha'])) ?></td>
                                    <td>#<?= (int) $p['id_cita'] ?></td>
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
