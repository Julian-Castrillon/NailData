<?php
// --- SESIÓN Y CONEXIÓN ---
require_once 'conexion.php';
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

// Si no eligen mes, tomamos el año y mes actual (formato YYYY-MM)
$mes_seleccionado = $_GET['mes'] ?? date('Y-m');
$mensaje = "";
$pagos = [];
$total_mes = 0;

// Separamos el año y el número de mes para consultar en MySQL
$partes_fecha = explode('-', $mes_seleccionado);
$anio = $partes_fecha[0] ?? date('Y');
$mes = $partes_fecha[1] ?? date('m');

// --- CONSULTAR PAGOS DEL MES SELECCIONADO ---
try {
    // Traemos los pagos del mes y año elegidos usando YEAR() y MONTH()
    $sql = "SELECT p.id_pago, p.id_cita, p.monto, p.fecha,
                   cl.nombre AS nombre_clienta,
                   GROUP_CONCAT(s.nombre SEPARATOR ', ') AS servicios
            FROM pagos p
            JOIN clientas cl ON p.id_usuario = cl.id_usuario
            JOIN citas c ON p.id_cita = c.id_cita
            JOIN cita_servicio cs ON c.id_cita = cs.id_cita
            JOIN servicio s ON cs.id_servicio = s.id_servicio
            WHERE YEAR(p.fecha) = :anio AND MONTH(p.fecha) = :mes
            GROUP BY p.id_pago, p.id_cita, p.monto, p.fecha, cl.nombre
            ORDER BY p.fecha DESC, p.id_pago DESC";

    $stmt = $conexion->prepare($sql);
    $stmt->bindParam(':anio', $anio);
    $stmt->bindParam(':mes', $mes);
    $stmt->execute();
    $pagos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Sumamos el total recaudado en todo el mes
    $sql_total = "SELECT SUM(monto) AS total 
                  FROM pagos 
                  WHERE YEAR(fecha) = :anio AND MONTH(fecha) = :mes";
    $stmt_total = $conexion->prepare($sql_total);
    $stmt_total->bindParam(':anio', $anio);
    $stmt_total->bindParam(':mes', $mes);
    $stmt_total->execute();
    $fila_total = $stmt_total->fetch(PDO::FETCH_ASSOC);
    $total_mes = $fila_total['total'] ?? 0;

} catch (PDOException $e) {
    $mensaje = "Error al consultar los ingresos del mes: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ingresos por Mes - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        /* --- ESTILOS GENERALES --- */
        :root {
            --color-primario: #e3a8b4; 
            --color-primario-hover: #d195a1; 
            --color-texto: #5a4a4d; 
            --color-texto-claro: #8e8083;
            --color-blanco: #ffffff;
            --color-error: #d9534f;
            --bg-error: #f9e3e3;
            --color-exito: #2e7d32;
            --bg-exito: #e8f5e9;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Poppins', Arial, sans-serif;
            background: linear-gradient(135deg, #fdf6f7 0%, #f5dde1 100%);
            color: var(--color-texto);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        @keyframes aparecerFlotando {
            0% { opacity: 0; transform: translateY(20px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* --- BARRA SUPERIOR --- */
        header {
            background: rgba(255, 255, 255, 0.4);
            backdrop-filter: blur(12px);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.3);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        header h1 { font-size: 22px; font-weight: 600; color: var(--color-primario-hover); }

        .cerrar-sesion {
            background: rgba(224, 174, 184, 0.8);
            color: white;
            padding: 8px 16px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 12px;
            transition: all 0.3s;
        }
        .cerrar-sesion:hover { background: #c78b97; transform: scale(0.95); }

        /* --- CONTENIDO Y FILTRO --- */
        main { max-width: 850px; margin: 40px auto; padding: 0 20px; flex-grow: 1; width: 100%; }

        .boton-volver {
            display: inline-block;
            background: rgba(255, 255, 255, 0.5);
            color: var(--color-texto);
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 500;
            border: 1px solid rgba(255, 255, 255, 0.6);
            margin-bottom: 25px;
            transition: all 0.3s ease;
        }
        .boton-volver:hover { background: var(--color-primario); color: var(--color-blanco); }

        .tarjeta-principal {
            background: rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(12px);
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(227, 168, 180, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.6);
            animation: aparecerFlotando 0.6s ease forwards;
        }

        .tarjeta-principal h2 {
            color: var(--color-primario-hover);
            font-size: 20px;
            margin-bottom: 20px;
            text-align: center;
        }

        .filtro-mes {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .filtro-mes label { font-size: 13px; font-weight: 500; }

        .filtro-mes input[type="month"] {
            padding: 10px 14px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: var(--color-texto);
            background: rgba(255, 255, 255, 0.75);
            border: 1px solid rgba(227, 168, 180, 0.4);
            border-radius: 10px;
            outline: none;
        }

        .btn-consultar {
            padding: 10px 18px;
            background: var(--color-primario);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            font-family: 'Poppins', sans-serif;
            cursor: pointer;
            transition: 0.3s;
        }
        .btn-consultar:hover { background: var(--color-primario-hover); }

        /* --- RESUMEN DEL TOTAL --- */
        .resumen-total {
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(227, 168, 180, 0.4);
            border-radius: 12px;
            padding: 18px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .resumen-total span { font-size: 14px; font-weight: 500; }
        .resumen-total strong { font-size: 22px; color: var(--color-exito); font-weight: 600; }

        /* --- TABLA DE PAGOS --- */
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th {
            text-align: left;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.75);
            color: var(--color-primario-hover);
            font-weight: 600;
            border-bottom: 2px solid rgba(227, 168, 180, 0.3);
        }
        td { padding: 12px 14px; border-bottom: 1px solid rgba(227, 168, 180, 0.2); }
        tr:hover td { background: rgba(255, 255, 255, 0.55); }

        .monto-celda { font-weight: 600; color: var(--color-exito); }
        .mensaje-vacio { text-align: center; padding: 30px; color: var(--color-texto-claro); font-size: 13.5px; }
        .alerta-error { background-color: var(--bg-error); color: var(--color-error); padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center; }

        footer { text-align: center; padding: 20px; font-size: 11px; margin-top: auto; color: var(--color-texto-claro); }
    </style>
</head>
<body>

    <header>
        <h1>NailData</h1>
        <a href="cerrar_sesion.php" class="cerrar-sesion">Cerrar sesión</a>
    </header>

    <!-- --- REPORTE DE INGRESOS POR MES --- -->
    <main>
        <a href="inicio.php" class="boton-volver">← Volver al panel principal</a>

        <div class="tarjeta-principal">
            <h2>Ingresos por Mes</h2>

            <?php if ($mensaje): ?>
                <div class="alerta-error"><?= $mensaje ?></div>
            <?php endif; ?>

            <!-- Selector de mes y año -->
            <form method="GET" action="contabilidad_mes.php" class="filtro-mes">
                <label for="mes">Selecciona el mes:</label>
                <input type="month" id="mes" name="mes" value="<?= htmlspecialchars($mes_seleccionado) ?>" required>
                <button type="submit" class="btn-consultar">Consultar</button>
            </form>

            <!-- Total recaudado en el mes -->
            <div class="resumen-total">
                <span>Total recaudado en <?= htmlspecialchars($mes_seleccionado) ?>:</span>
                <strong>$<?= number_format($total_mes, 0, ',', '.') ?></strong>
            </div>

            <!-- Tabla con todos los pagos del mes -->
            <?php if (empty($pagos)): ?>
                <div class="mensaje-vacio">No hay pagos registrados para este mes.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Clienta</th>
                            <th>Servicios realizados</th>
                            <th>Monto pagado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pagos as $p): ?>
                            <tr>
                                <td><?= date('d/m/Y', strtotime($p['fecha'])) ?></td>
                                <td><strong><?= htmlspecialchars($p['nombre_clienta']) ?></strong></td>
                                <td><?= htmlspecialchars($p['servicios']) ?></td>
                                <td class="monto-celda">$<?= number_format($p['monto'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>

    <footer>Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

</body>
</html>