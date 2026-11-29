<?php
// --- SESIÓN Y CONEXIÓN ---
require_once 'conexion.php';
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

$mensaje = "";
$tipo_mensaje = "";
$servicios = [];

// --- ELIMINAR UN SERVICIO (PASAR A INACTIVO) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_servicio_eliminar'])) {
    $id_servicio = $_POST['id_servicio_eliminar'];

    try {
        // Revisar si hay citas pendientes con este servicio
        $sql_pendientes = "SELECT COUNT(*) FROM cita_servicio cs
                           JOIN citas c ON cs.id_cita = c.id_cita
                           WHERE cs.id_servicio = :id_servicio 
                           AND c.estado = 'pendiente'";
        $stmt_pendientes = $conexion->prepare($sql_pendientes);
        $stmt_pendientes->bindParam(':id_servicio', $id_servicio);
        $stmt_pendientes->execute();

        if ($stmt_pendientes->fetchColumn() > 0) {
            $mensaje = "No se puede eliminar este servicio porque tiene citas pendientes agendadas.";
            $tipo_mensaje = "error";
        } else {
            // Lo pasamos a inactivo para ocultarlo sin afectar citas pasadas
            $sql_inactivar = "UPDATE servicio SET estado = 'inactivo' WHERE id_servicio = :id_servicio";
            $stmt_inactivar = $conexion->prepare($sql_inactivar);
            $stmt_inactivar->bindParam(':id_servicio', $id_servicio);

            if ($stmt_inactivar->execute()) {
                $mensaje = "Servicio eliminado correctamente.";
                $tipo_mensaje = "exito";
            }
        }
    } catch (PDOException $e) {
        $mensaje = "Error al eliminar el servicio: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// --- CONSULTAR SOLO LOS SERVICIOS ACTIVOS ---
try {
    $sql = "SELECT id_servicio, nombre, tipo, duracion_min 
            FROM servicio 
            WHERE estado = 'activo'
            ORDER BY tipo ASC, nombre ASC";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $servicios = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $mensaje = "Error al consultar los servicios: " . $e->getMessage();
    $tipo_mensaje = "error";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servicios - NailData</title>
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

        @keyframes aparecerSuave {
            0% { opacity: 0; }
            100% { opacity: 1; }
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

        /* --- CONTENIDO Y TABLA --- */
        main { max-width: 850px; margin: 40px auto; padding: 0 20px; flex-grow: 1; width: 100%; }

        .acciones-barra {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            gap: 10px;
            flex-wrap: wrap;
        }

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
            transition: all 0.3s ease;
        }
        .boton-volver:hover { background: var(--color-primario); color: var(--color-blanco); }

        .boton-agregar {
            display: inline-block;
            background: var(--color-primario);
            color: var(--color-blanco);
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .boton-agregar:hover { background: var(--color-primario-hover); transform: translateY(-2px); }

        .tarjeta-tabla {
            background: rgba(255, 255, 255, 0.45);
            backdrop-filter: blur(12px);
            padding: 30px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(227, 168, 180, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.6);
            animation: aparecerFlotando 0.6s ease forwards;
        }

        .tarjeta-tabla h2 {
            color: var(--color-primario-hover);
            font-size: 20px;
            margin-bottom: 20px;
            text-align: center;
        }

        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th {
            text-align: left;
            padding: 12px 14px;
            background: rgba(255, 255, 255, 0.7);
            color: var(--color-primario-hover);
            font-weight: 600;
            border-bottom: 2px solid rgba(227, 168, 180, 0.3);
        }
        td {
            padding: 12px 14px;
            border-bottom: 1px solid rgba(227, 168, 180, 0.2);
        }
        tr:hover td { background: rgba(255, 255, 255, 0.55); }

        .acciones-fila { display: flex; gap: 8px; }

        .btn-editar, .btn-eliminar {
            padding: 5px 11px;
            border-radius: 6px;
            font-size: 11.5px;
            font-family: 'Poppins', sans-serif;
            text-decoration: none;
            cursor: pointer;
            transition: 0.3s;
            background: none;
        }
        .btn-editar { border: 1px solid var(--color-primario-hover); color: var(--color-primario-hover); }
        .btn-editar:hover { background: var(--color-primario); color: white; }

        .btn-eliminar { border: 1px solid var(--color-error); color: var(--color-error); }
        .btn-eliminar:hover { background: var(--color-error); color: white; }

        /* --- ALERTAS --- */
        .alerta { padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center; animation: aparecerSuave 0.5s ease forwards; }
        .alerta-error { background-color: var(--bg-error); color: var(--color-error); border: 1px solid rgba(217, 83, 79, 0.2); }
        .alerta-exito { background-color: var(--bg-exito); color: var(--color-exito); border: 1px solid rgba(46, 125, 50, 0.2); }

        .mensaje-vacio { text-align: center; padding: 30px; color: var(--color-texto-claro); font-size: 13.5px; }

        footer { text-align: center; padding: 20px; font-size: 11px; margin-top: auto; color: var(--color-texto-claro); }
    </style>
</head>
<body>

    <header>
        <h1>NailData</h1>
        <a href="cerrar_sesion.php" class="cerrar-sesion">Cerrar sesión</a>
    </header>

    <!-- --- CATÁLOGO DE SERVICIOS --- -->
    <main>
        <div class="acciones-barra">
            <a href="inicio.php" class="boton-volver">← Volver al panel principal</a>
            <a href="agregar_servicio.php" class="boton-agregar">+ Agregar servicio</a>
        </div>

        <div class="tarjeta-tabla">
            <h2>Catálogo de Servicios</h2>

            <?php if ($mensaje): ?>
                <div class="alerta <?= $tipo_mensaje == 'error' ? 'alerta-error' : 'alerta-exito' ?>">
                    <?= $mensaje ?>
                </div>
            <?php endif; ?>

            <?php if (empty($servicios)): ?>
                <div class="mensaje-vacio">No hay servicios activos registrados todavía.</div>
            <?php else: ?>
                <table>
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
                                <td><?= $s['id_servicio'] ?></td>
                                <td><strong><?= htmlspecialchars($s['nombre']) ?></strong></td>
                                <td><?= htmlspecialchars($s['tipo'] ?? 'General') ?></td>
                                <td><?= $s['duracion_min'] ?> min</td>
                                <td>
                                    <div class="acciones-fila">
                                        <a href="modificar_servicio.php?id=<?= $s['id_servicio'] ?>" class="btn-editar">Modificar</a>

                                        <form method="POST" action="servicios.php" onsubmit="return confirm('¿Deseas eliminar este servicio?');">
                                            <input type="hidden" name="id_servicio_eliminar" value="<?= $s['id_servicio'] ?>">
                                            <button type="submit" class="btn-eliminar">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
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