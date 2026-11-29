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

// --- GUARDAR NUEVO SERVICIO COMO ACTIVO ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre_servicio = trim($_POST['nombre']);
    $tipo = trim($_POST['tipo']);
    $duracion_min = $_POST['duracion_min'];

    if ($nombre_servicio === "" || $duracion_min <= 0) {
        $mensaje = "Por favor completa el nombre y una duración válida en minutos.";
        $tipo_mensaje = "error";
    } else {
        try {
            // Insertamos el servicio asignando el estado 'activo' automáticamente
            $sql = "INSERT INTO servicio (nombre, tipo, duracion_min, estado) 
                    VALUES (:nombre, :tipo, :duracion_min, 'activo')";
            $stmt = $conexion->prepare($sql);
            $stmt->bindParam(':nombre', $nombre_servicio);
            $stmt->bindParam(':tipo', $tipo);
            $stmt->bindParam(':duracion_min', $duracion_min);

            if ($stmt->execute()) {
                $mensaje = "¡Servicio registrado con éxito!";
                $tipo_mensaje = "exito";
            }
        } catch (PDOException $e) {
            $mensaje = "Error al guardar el servicio: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Servicio - NailData</title>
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

    <!-- --- FORMULARIO PARA CREAR SERVICIO --- -->
    <main>
        <a href="servicios.php" class="boton-volver">← Volver a servicios</a>

        <div class="tarjeta-formulario">
            <h2>Agregar Servicio</h2>

            <?php if ($mensaje): ?>
                <div class="alerta <?= $tipo_mensaje == 'error' ? 'alerta-error' : 'alerta-exito' ?>">
                    <?= $mensaje ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="agregar_servicio.php">
                <div class="form-group">
                    <label for="nombre">Nombre del servicio:</label>
                    <input type="text" id="nombre" name="nombre" placeholder="Ej: Soft Gel con diseño" required>
                </div>

                <div class="form-group">
                    <label for="tipo">Categoría / Tipo:</label>
                    <select id="tipo" name="tipo" required>
                        <option value="">-- Selecciona un tipo --</option>
                        <option value="Manicure">Manicure</option>
                        <option value="Pedicure">Pedicure</option>
                        <option value="Spa">Spa</option>
                        <option value="Retoque / Retiro">Retoque / Retiro</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="duracion_min">Duración estimada (en minutos):</label>
                    <input type="number" id="duracion_min" name="duracion_min" min="10" max="360" step="5" placeholder="Ej: 90" required>
                </div>

                <button type="submit">Guardar Servicio</button>
            </form>
        </div>
    </main>

    <footer>Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

</body>
</html>