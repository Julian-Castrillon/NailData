<?php
// --- SESIÓN Y CONEXIÓN ---
require_once 'conexion.php';
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: servicios.php");
    exit;
}

$id_servicio = $_GET['id'];
$mensaje = "";
$tipo_mensaje = "";
$servicio_actual = null;
$tiene_pendientes = false;

// --- VERIFICAR SI HAY CITAS PENDIENTES CON ESTE SERVICIO ---
try {
    $sql_check = "SELECT COUNT(*) FROM cita_servicio cs
                  JOIN citas c ON cs.id_cita = c.id_cita
                  WHERE cs.id_servicio = :id_servicio 
                  AND c.estado = 'pendiente'";
    $stmt_check = $conexion->prepare($sql_check);
    $stmt_check->bindParam(':id_servicio', $id_servicio);
    $stmt_check->execute();

    if ($stmt_check->fetchColumn() > 0) {
        $tiene_pendientes = true;
        $mensaje = "Este servicio no se puede modificar porque tiene citas pendientes agendadas.";
        $tipo_mensaje = "error";
    }
} catch (PDOException $e) {
    $mensaje = "Error al verificar las citas del servicio: " . $e->getMessage();
    $tipo_mensaje = "error";
}

// --- INACTIVAR EL ANTERIOR Y CREAR EL NUEVO SERVICIO ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !$tiene_pendientes) {
    $nombre_servicio = trim($_POST['nombre']);
    $tipo = trim($_POST['tipo']);
    $duracion_min = $_POST['duracion_min'];

    if ($nombre_servicio === "" || $duracion_min <= 0) {
        $mensaje = "Por favor completa el nombre y una duración válida en minutos.";
        $tipo_mensaje = "error";
    } else {
        try {
            // Pasamos el servicio anterior a inactivo para mantener intacto el historial
            $sql_inactivar = "UPDATE servicio SET estado = 'inactivo' WHERE id_servicio = :id_servicio";
            $stmt_inactivar = $conexion->prepare($sql_inactivar);
            $stmt_inactivar->bindParam(':id_servicio', $id_servicio);
            $stmt_inactivar->execute();

            // Creamos el nuevo registro activo con los datos actualizados
            $sql_nuevo = "INSERT INTO servicio (nombre, tipo, duracion_min, estado) 
                          VALUES (:nombre, :tipo, :duracion_min, 'activo')";
            $stmt_nuevo = $conexion->prepare($sql_nuevo);
            $stmt_nuevo->bindParam(':nombre', $nombre_servicio);
            $stmt_nuevo->bindParam(':tipo', $tipo);
            $stmt_nuevo->bindParam(':duracion_min', $duracion_min);
            $stmt_nuevo->execute();

            // Tomamos el nuevo ID para seguir mostrando el servicio actualizado en pantalla
            $id_servicio = $conexion->lastInsertId();

            $mensaje = "Servicio actualizado correctamente.";
            $tipo_mensaje = "exito";
        } catch (PDOException $e) {
            $mensaje = "Error al modificar el servicio: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}

// --- CARGAR LOS DATOS DEL SERVICIO ACTIVO ---
try {
    $sql_uno = "SELECT id_servicio, nombre, tipo, duracion_min 
                FROM servicio 
                WHERE id_servicio = :id_servicio 
                AND estado = 'activo'";
    $stmt_uno = $conexion->prepare($sql_uno);
    $stmt_uno->bindParam(':id_servicio', $id_servicio);
    $stmt_uno->execute();
    $servicio_actual = $stmt_uno->fetch(PDO::FETCH_ASSOC);

    if (!$servicio_actual) {
        header("Location: servicios.php");
        exit;
    }
} catch (PDOException $e) {
    $mensaje = "Error al cargar el servicio: " . $e->getMessage();
    $tipo_mensaje = "error";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Servicio - NailData</title>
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

        /* --- CONTENIDO Y FORMULARIO --- */
        main { max-width: 550px; margin: 40px auto; padding: 0 20px; flex-grow: 1; width: 100%; }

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

        .tarjeta-formulario {
            background: rgba(255, 255, 255, 0.35);
            backdrop-filter: blur(12px);
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(227, 168, 180, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.5);
            animation: aparecerFlotando 0.6s ease forwards;
        }

        .tarjeta-formulario h2 {
            color: var(--color-primario-hover);
            font-size: 21px;
            margin-bottom: 25px;
            text-align: center;
        }

        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; font-size: 13px; }

        input[type="text"], input[type="number"], select {
            width: 100%;
            padding: 12px 15px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: var(--color-texto);
            background: rgba(255, 255, 255, 0.7);
            border: 1px solid rgba(227, 168, 180, 0.4);
            border-radius: 10px;
            outline: none;
            transition: all 0.3s ease;
        }

        input:focus, select:focus { background: rgba(255, 255, 255, 0.95); border-color: var(--color-primario-hover); }

        input:disabled, select:disabled {
            background: rgba(230, 230, 230, 0.5);
            color: var(--color-texto-claro);
            cursor: not-allowed;
        }

        button[type="submit"] {
            width: 100%;
            padding: 14px;
            background-color: var(--color-primario);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
            margin-top: 10px;
        }
        button[type="submit"]:hover { background-color: var(--color-primario-hover); transform: translateY(-2px); }

        /* --- ALERTAS --- */
        .alerta { padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center; animation: aparecerSuave 0.5s ease forwards; }
        .alerta-error { background-color: var(--bg-error); color: var(--color-error); border: 1px solid rgba(217, 83, 79, 0.2); }
        .alerta-exito { background-color: var(--bg-exito); color: var(--color-exito); border: 1px solid rgba(46, 125, 50, 0.2); }

        footer { text-align: center; padding: 20px; font-size: 11px; margin-top: auto; color: var(--color-texto-claro); }
    </style>
</head>
<body>

    <header>
        <h1>NailData</h1>
        <a href="cerrar_sesion.php" class="cerrar-sesion">Cerrar sesión</a>
    </header>

    <!-- --- FORMULARIO PARA MODIFICAR SERVICIO --- -->
    <main>
        <a href="servicios.php" class="boton-volver">← Volver a servicios</a>

        <div class="tarjeta-formulario">
            <h2>Modificar Servicio</h2>

            <?php if ($mensaje): ?>
                <div class="alerta <?= $tipo_mensaje == 'error' ? 'alerta-error' : 'alerta-exito' ?>">
                    <?= $mensaje ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="modificar_servicio.php?id=<?= $servicio_actual['id_servicio'] ?>">
                <div class="form-group">
                    <label for="nombre">Nombre del servicio:</label>
                    <input type="text" id="nombre" name="nombre" value="<?= htmlspecialchars($servicio_actual['nombre']) ?>" <?= $tiene_pendientes ? 'disabled' : '' ?> required>
                </div>

                <div class="form-group">
                    <label for="tipo">Categoría / Tipo:</label>
                    <select id="tipo" name="tipo" <?= $tiene_pendientes ? 'disabled' : '' ?> required>
                        <option value="Manicure" <?= ($servicio_actual['tipo'] === 'Manicure') ? 'selected' : '' ?>>Manicure</option>
                        <option value="Pedicure" <?= ($servicio_actual['tipo'] === 'Pedicure') ? 'selected' : '' ?>>Pedicure</option>
                        <option value="Spa" <?= ($servicio_actual['tipo'] === 'Spa') ? 'selected' : '' ?>>Spa</option>
                        <option value="Retoque / Retiro" <?= ($servicio_actual['tipo'] === 'Retoque / Retiro') ? 'selected' : '' ?>>Retoque / Retiro</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="duracion_min">Duración estimada (en minutos):</label>
                    <input type="number" id="duracion_min" name="duracion_min" min="10" max="360" step="5" value="<?= $servicio_actual['duracion_min'] ?>" <?= $tiene_pendientes ? 'disabled' : '' ?> required>
                </div>

                <?php if (!$tiene_pendientes): ?>
                    <button type="submit">Guardar Cambios</button>
                <?php endif; ?>
            </form>
        </div>
    </main>

    <footer>Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

</body>
</html>