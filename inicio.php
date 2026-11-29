<?php
// --- 1. SESIÓN Y CONEXIÓN ---
session_start();
require_once 'conexion.php';

if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

$nombre_mostrar = $_SESSION["usuario"]; // Por defecto muestra el usuario (ej. admin)
$mensaje = "";
$tipo_mensaje = "";
$fecha_filtro = $_GET['fecha'] ?? date('Y-m-d');
$citas = [];

// --- 2. VALIDAR ROL Y PROCESAR ACCIONES ---
if ($_SESSION['rol'] === 'clienta') {
    
    // Si es clienta, buscamos su nombre real para mostrarlo arriba
    try {
        $sql = "SELECT nombre FROM clientas WHERE id_usuario = :id_usuario";
        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':id_usuario', $_SESSION['usuario_id']);
        $stmt->execute();
        $datos_clienta = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($datos_clienta && !empty($datos_clienta['nombre'])) {
            $nombre_mostrar = $datos_clienta['nombre'];
        }
    } catch (PDOException $e) {}

} else {

    // Cancelar una cita cambiando su estado para conservar el historial
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_cita_cancelar'])) {
        $id_cita = $_POST['id_cita_cancelar'];

        try {
            $sql_cancelar = "UPDATE citas SET estado = 'cancelada' WHERE id_cita = :id_cita";
            $stmt_cancelar = $conexion->prepare($sql_cancelar);
            $stmt_cancelar->bindParam(':id_cita', $id_cita);

            if ($stmt_cancelar->execute()) {
                $mensaje = "Cita cancelada correctamente. El espacio vuelve a estar disponible.";
                $tipo_mensaje = "exito";
            }
        } catch (PDOException $e) {
            $mensaje = "Error al cancelar la cita: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }

    // Marcar la cita como atendida y guardar el pago recibido
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_cita_atendida'])) {
        $id_cita = $_POST['id_cita_atendida'];
        $id_usuario_cita = $_POST['id_usuario_cita'];
        $monto = $_POST['monto_pago'];
        $fecha_hoy = $_POST['fecha_cita'];

        try {
            // Actualizamos el estado de la cita
            $sql_atendida = "UPDATE citas SET estado = 'atendida' WHERE id_cita = :id_cita";
            $stmt_atendida = $conexion->prepare($sql_atendida);
            $stmt_atendida->bindParam(':id_cita', $id_cita);
            $stmt_atendida->execute();

            // Registramos el monto pagado en la tabla pagos
            $sql_pago = "INSERT INTO pagos (id_cita, id_usuario, monto, fecha) 
                         VALUES (:id_cita, :id_usuario, :monto, :fecha)";
            $stmt_pago = $conexion->prepare($sql_pago);
            $stmt_pago->bindParam(':id_cita', $id_cita);
            $stmt_pago->bindParam(':id_usuario', $id_usuario_cita);
            $stmt_pago->bindParam(':monto', $monto);
            $stmt_pago->bindParam(':fecha', $fecha_hoy);
            $stmt_pago->execute();

            $mensaje = "Cita atendida y pago registrado correctamente.";
            $tipo_mensaje = "exito";
        } catch (PDOException $e) {
            $mensaje = "Error al registrar la atención y el pago: " . $e->getMessage();
            $tipo_mensaje = "error";
        }
    }

    // Consultar las citas de la fecha seleccionada junto con sus servicios
    try {
        $sql = "SELECT c.id_cita, c.id_usuario, c.hora_inicio, c.hora_fin, c.estado, c.fecha,
                       cl.nombre AS nombre_clienta,
                       GROUP_CONCAT(s.nombre SEPARATOR ', ') AS nombre_servicio
                FROM citas c
                JOIN clientas cl ON c.id_usuario = cl.id_usuario
                JOIN cita_servicio cs ON c.id_cita = cs.id_cita
                JOIN servicio s ON cs.id_servicio = s.id_servicio
                WHERE c.fecha = :fecha
                GROUP BY c.id_cita, c.id_usuario, c.hora_inicio, c.hora_fin, c.estado, cl.nombre, c.fecha
                ORDER BY c.hora_inicio ASC";

        $stmt = $conexion->prepare($sql);
        $stmt->bindParam(':fecha', $fecha_filtro);
        $stmt->execute();
        $citas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    } catch (PDOException $e) {
        $mensaje = "Error al consultar la agenda: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - NailData</title>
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
            0% { opacity: 0; transform: translateY(25px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        @keyframes aparecerSuave {
            0% { opacity: 0; }
            100% { opacity: 1; }
        }

        /* --- BARRA SUPERIOR Y MENÚS DESPLEGABLES --- */
        header {
            background: rgba(255, 255, 255, 0.85); 
            backdrop-filter: blur(10px);
            padding: 15px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            box-shadow: 0 4px 20px rgba(227, 168, 180, 0.15); 
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .header-izquierda { display: flex; align-items: center; gap: 30px; flex-wrap: wrap; }
        header h1 { margin: 0; font-size: 22px; font-weight: 600; color: var(--color-primario-hover); letter-spacing: 0.5px; }

        .menu-nav { display: flex; align-items: center; gap: 10px; }
        .desplegable { position: relative; display: inline-block; }

        .desplegable-boton {
            background: transparent; color: var(--color-texto); border: none;
            padding: 8px 14px; font-family: 'Poppins', Arial, sans-serif;
            font-size: 13px; font-weight: 600; border-radius: 8px;
            cursor: pointer; transition: all 0.3s ease;
        }
        .desplegable:hover .desplegable-boton { background: rgba(227, 168, 180, 0.2); color: var(--color-primario-hover); }

        .desplegable-contenido {
            display: none; position: absolute; top: 100%; left: 0;
            background: rgba(255, 255, 255, 0.96); min-width: 195px;
            border-radius: 12px; box-shadow: 0 10px 25px rgba(209, 149, 161, 0.25);
            border: 1px solid rgba(227, 168, 180, 0.3); padding: 6px; z-index: 20;
        }
        .desplegable:hover .desplegable-contenido { display: block; animation: aparecerSuave 0.2s ease forwards; }

        .desplegable-contenido a {
            display: block; padding: 9px 14px; color: var(--color-texto);
            text-decoration: none; font-size: 12.5px; border-radius: 8px;
            transition: background 0.2s ease, color 0.2s ease;
        }
        .desplegable-contenido a:hover { background: #fdf2f4; color: var(--color-primario-hover); font-weight: 600; }
        .desplegable-contenido a.pendiente { color: var(--color-texto-claro); cursor: default; }

        .usuario { font-size: 13px; display: flex; align-items: center; gap: 15px; animation: aparecerSuave 1s ease forwards; }

        .cerrar-sesion {
            display: inline-block; background: #e0aeb8; color: white;
            padding: 8px 16px; text-decoration: none; border-radius: 8px;
            font-weight: 600; font-size: 12px; transition: all 0.3s;
        }
        .cerrar-sesion:hover { background: #c78b97; transform: scale(0.95); }

        /* --- CONTENIDO Y AGENDA --- */
        main { max-width: 850px; margin: 40px auto; padding: 0 20px; flex-grow: 1; width: 100%; }

        .bienvenida { text-align: center; margin-bottom: 30px; animation: aparecerSuave 0.8s ease forwards; }
        .bienvenida h2 { margin-top: 0; margin-bottom: 8px; color: var(--color-primario-hover); font-weight: 600; font-size: 22px; }
        .bienvenida p { color: var(--color-texto-claro); line-height: 1.5; font-size: 13px; max-width: 550px; margin: 0 auto; }

        .tarjeta {
            background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px);
            padding: 30px 25px; border-radius: 16px;
            box-shadow: 0 10px 30px rgba(227, 168, 180, 0.15);
            border: 1px solid rgba(255, 255, 255, 1);
            display: flex; flex-direction: column; align-items: center; text-align: center;
            animation: aparecerFlotando 0.6s ease forwards;
        }
        .tarjeta h3 { color: var(--color-texto); margin-top: 0; margin-bottom: 10px; font-size: 17px; font-weight: 600; }
        .tarjeta p { color: var(--color-texto-claro); line-height: 1.5; font-size: 13px; }

        .panel-citas {
            background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(12px);
            padding: 30px; border-radius: 18px;
            box-shadow: 0 10px 30px rgba(227, 168, 180, 0.18);
            border: 1px solid rgba(255, 255, 255, 1);
            animation: aparecerFlotando 0.6s ease forwards;
        }

        .panel-citas-encabezado {
            display: flex; justify-content: space-between; align-items: center;
            flex-wrap: wrap; gap: 15px; margin-bottom: 20px; padding-bottom: 18px;
            border-bottom: 1px solid rgba(227, 168, 180, 0.25);
        }
        .panel-citas-encabezado h3 { color: var(--color-primario-hover); font-size: 18px; font-weight: 600; }

        .acciones-superiores { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }

        .formulario-filtro { display: flex; gap: 8px; align-items: center; }
        .formulario-filtro input {
            padding: 8px 12px; font-family: 'Poppins', sans-serif; font-size: 12.5px;
            background: rgba(255, 255, 255, 0.9); border: 1px solid rgba(227, 168, 180, 0.5);
            border-radius: 8px; outline: none; color: var(--color-texto);
        }
        .formulario-filtro button {
            padding: 9px 15px; background-color: #ffffff; color: var(--color-texto);
            border: 1px solid rgba(227, 168, 180, 0.6); border-radius: 8px;
            font-family: 'Poppins', sans-serif; font-size: 12.5px; font-weight: 600;
            cursor: pointer; transition: 0.3s;
        }
        .formulario-filtro button:hover { background-color: #fdf2f4; color: var(--color-primario-hover); }

        .boton {
            display: inline-block; text-align: center; background: var(--color-primario);
            color: var(--color-blanco); padding: 9px 16px; text-decoration: none;
            border-radius: 8px; font-weight: 600; font-size: 12.5px;
            transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(227, 168, 180, 0.3);
        }
        .boton:hover { background: var(--color-primario-hover); transform: translateY(-2px); box-shadow: 0 6px 15px rgba(209, 149, 161, 0.4); }

        /* --- ALERTAS Y TARJETAS DE CITAS --- */
        .alerta { padding: 14px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center; animation: aparecerSuave 0.5s ease forwards; }
        .alerta-error { background-color: var(--bg-error); color: var(--color-error); border: 1px solid rgba(217, 83, 79, 0.2); }
        .alerta-exito { background-color: var(--bg-exito); color: var(--color-exito); border: 1px solid rgba(46, 125, 50, 0.2); }

        .lista-citas { display: flex; flex-direction: column; gap: 14px; }
        
        .cita-card {
            background: rgba(255, 255, 255, 0.65); border-radius: 12px; padding: 18px 20px;
            border: 1px solid rgba(227, 168, 180, 0.35);
            display: flex; align-items: center; justify-content: space-between;
            gap: 15px; transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .cita-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(227, 168, 180, 0.2); background: rgba(255, 255, 255, 0.9); }

        .cita-cancelada { opacity: 0.6; filter: grayscale(100%); }
        .cita-cancelada:hover { transform: none; box-shadow: none; cursor: not-allowed; }
        .cita-atendida { border-left: 4px solid var(--color-exito); opacity: 0.85; }

        .cita-hora {
            font-size: 17px; font-weight: 600; color: var(--color-primario-hover);
            min-width: 145px; border-right: 2px solid rgba(227, 168, 180, 0.3); padding-right: 15px;
        }
        .cita-hora span { display: block; font-size: 11px; color: var(--color-texto-claro); font-weight: 400; margin-top: 2px; }
        
        .cita-info { flex-grow: 1; padding-left: 10px; }
        .cita-info h4 { font-size: 15.5px; margin-bottom: 4px; color: var(--color-texto); font-weight: 600; }
        .cita-info p { font-size: 13px; color: var(--color-texto-claro); }

        .acciones-cita { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; }

        .cita-estado { font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 20px; text-transform: uppercase; }
        .estado-pendiente { background: rgba(227, 168, 180, 0.2); color: var(--color-primario-hover); }
        .estado-cancelada { background: var(--bg-error); color: var(--color-error); }
        .estado-atendida { background: var(--bg-exito); color: var(--color-exito); }

        .grupo-botones { display: flex; gap: 8px; flex-wrap: wrap; justify-content: flex-end; }

        .btn-cancelar, .btn-atendida, .btn-modificar {
            background: none; padding: 5px 12px; border-radius: 6px; font-size: 11px;
            font-family: 'Poppins', sans-serif; cursor: pointer; transition: 0.3s; font-weight: 500;
            text-decoration: none; display: inline-block;
        }
        .btn-modificar { border: 1px solid var(--color-primario-hover); color: var(--color-primario-hover); }
        .btn-modificar:hover { background: var(--color-primario); color: white; }

        .btn-atendida { border: 1px solid var(--color-exito); color: var(--color-exito); }
        .btn-atendida:hover { background: var(--color-exito); color: white; }

        .btn-cancelar { border: 1px solid var(--color-error); color: var(--color-error); }
        .btn-cancelar:hover { background: var(--color-error); color: white; }

        .mensaje-vacio {
            text-align: center; padding: 35px 20px; color: var(--color-texto-claro);
            background: rgba(255, 255, 255, 0.45); border-radius: 12px; font-size: 13.5px;
        }

        footer { text-align: center; padding: 20px; color: var(--color-texto-claro); font-size: 11px; margin-top: auto; animation: aparecerSuave 1s ease forwards; }

        @media (max-width: 650px) {
            header { flex-direction: column; padding: 15px; text-align: center; }
            .header-izquierda { flex-direction: column; gap: 10px; }
            .usuario { flex-direction: column; gap: 8px; }
            main { margin: 25px auto; }
            .panel-citas { padding: 20px 15px; }
            .cita-card { flex-direction: column; align-items: flex-start; }
            .cita-hora { border-right: none; border-bottom: 1px solid rgba(227, 168, 180, 0.3); padding-right: 0; padding-bottom: 8px; width: 100%; }
            .cita-info { padding-left: 0; }
            .acciones-cita { align-items: flex-start; width: 100%; }
        }
    </style>
</head>
<body>

    <!-- --- 3. BARRA SUPERIOR --- -->
    <header>
        <div class="header-izquierda">
            <h1>NailData</h1>

            <?php if ($_SESSION['rol'] !== 'clienta'): ?>
                <nav class="menu-nav">
                    <!-- Menú Clientas -->
                    <div class="desplegable">
                        <button type="button" class="desplegable-boton">Clientas &#9662;</button>
                        <div class="desplegable-contenido">
                            <a href="clientas.php">Todas las clientas</a>
                            <a href="clienta_id.php">clienta en específico</a>
                            <!-- Pendiente: agregar clienta -->
                            <a href="#" class="pendiente" onclick="return false;">Agregar clienta</a>
                        </div>
                    </div>

                    <!-- Menú Servicios -->
                    <div class="desplegable">
                        <button type="button" class="desplegable-boton">Servicios &#9662;</button>
                        <div class="desplegable-contenido">
                            <a href="servicios.php">Gestionar servicios </a>

                        </div>
                    </div>

                    <!-- Menú Contabilidad -->
                    <div class="desplegable">
                        <button type="button" class="desplegable-boton">Contabilidad &#9662;</button>
                        <div class="desplegable-contenido">
                            <a href="contabilidad_dia.php" >Ingresos por día</a>
                            <a href="contabilidad_mes.php">Ingresos por mes</a>
                        </div>
                    </div>
                </nav>
            <?php endif; ?>
        </div>

        <div class="usuario">
            <span>Bienvenida(o), <strong><?= htmlspecialchars($nombre_mostrar, ENT_QUOTES, "UTF-8") ?></strong></span>
            <a href="cerrar_sesion.php" class="cerrar-sesion">Cerrar sesión</a>
        </div>
    </header>

    <!-- --- 4. CONTENIDO PRINCIPAL --- -->
    <main>
        <section class="bienvenida">
            <h2>Panel Principal</h2>
            <p>Administra la información de tu estudio, gestiona a tus clientas y mantén el control de tus citas de manera sencilla.</p>
        </section>

        <?php if ($_SESSION['rol'] === 'clienta'): ?>
            <section style="display: flex; justify-content: center;">
                <article class="tarjeta" style="width: 100%; max-width: 400px;">
                    <h3 style="color: #c2185b;">Atención</h3>
                    <p>Aún no tienes citas registradas en el sistema.</p>
                </article>
            </section>
        <?php else: ?>
            <section class="panel-citas">
                <div class="panel-citas-encabezado">
                    <h3>Agenda del día</h3>

                    <div class="acciones-superiores">
                        <form method="GET" action="inicio.php" class="formulario-filtro">
                            <input type="date" name="fecha" value="<?= htmlspecialchars($fecha_filtro) ?>" required>
                            <button type="submit">Buscar</button>
                        </form>

                        <a href="agendar.php" class="boton">+ Agendar cita</a>
                    </div>
                </div>

                <?php if ($mensaje): ?>
                    <div class="alerta <?= $tipo_mensaje == 'error' ? 'alerta-error' : 'alerta-exito' ?>">
                        <?= $mensaje ?>
                    </div>
                <?php endif; ?>

                <div class="lista-citas">
                    <?php if (empty($citas)): ?>
                        <div class="mensaje-vacio">No tienes citas programadas para esta fecha</div>
                    <?php else: ?>
                        <?php foreach ($citas as $cita): ?>
                            <?php 
                                $hora_in_formato = date("h:i A", strtotime($cita['hora_inicio']));
                                $hora_fin_formato = date("h:i A", strtotime($cita['hora_fin']));
                                
                                $es_cancelada = ($cita['estado'] === 'cancelada');
                                $es_atendida = ($cita['estado'] === 'atendida');
                                $es_pendiente = ($cita['estado'] === 'pendiente');

                                $clase_tarjeta = $es_cancelada ? 'cita-cancelada' : ($es_atendida ? 'cita-atendida' : '');
                                $clase_etiqueta = $es_cancelada ? 'estado-cancelada' : ($es_atendida ? 'estado-atendida' : 'estado-pendiente');
                            ?>

                            <div class="cita-card <?= $clase_tarjeta ?>">
                                <div class="cita-hora">
                                    <?= $hora_in_formato ?>
                                    <span>hasta las <?= $hora_fin_formato ?></span>
                                </div>

                                <div class="cita-info">
                                    <h4><?= htmlspecialchars($cita['nombre_clienta']) ?></h4>
                                    <p>Servicios: <?= htmlspecialchars($cita['nombre_servicio']) ?></p>
                                </div>
                                
                                <div class="acciones-cita">
                                    <span class="cita-estado <?= $clase_etiqueta ?>">
                                        <?= htmlspecialchars($cita['estado']) ?>
                                    </span>

                                    <?php if ($es_pendiente): ?>
                                        <div class="grupo-botones">
                                            <!-- Pendiente: modificar cita -->
                                            <a href="#" class="btn-modificar" onclick="return false;">Modificar</a>

                                            <form method="POST" action="inicio.php?fecha=<?= htmlspecialchars($fecha_filtro) ?>" onsubmit="return pedirMontoPago(this);">
                                                <input type="hidden" name="id_cita_atendida" value="<?= $cita['id_cita'] ?>">
                                                <input type="hidden" name="id_usuario_cita" value="<?= $cita['id_usuario'] ?>">
                                                <input type="hidden" name="fecha_cita" value="<?= $cita['fecha'] ?>">
                                                <input type="hidden" name="monto_pago" value="">
                                                <button type="submit" class="btn-atendida">Completar cita</button>
                                            </form>

                                            <form method="POST" action="inicio.php?fecha=<?= htmlspecialchars($fecha_filtro) ?>" onsubmit="return confirm('¿Estás segura de que deseas cancelar esta cita?');">
                                                <input type="hidden" name="id_cita_cancelar" value="<?= $cita['id_cita'] ?>">
                                                <button type="submit" class="btn-cancelar">Eliminar cita</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer>Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <!-- --- 5. VALIDACIÓN DEL PAGO --- -->
    <script>
        // Pide el monto pagado antes de enviar el formulario de cita atendida
        function pedirMontoPago(formulario) {
            var monto = prompt("Ingrese el valor total pagado por la clienta (ej: 45000):");

            if (monto === null || monto.trim() === "") {
                return false;
            }

            if (isNaN(monto) || Number(monto) <= 0) {
                alert("Por favor ingrese un valor numérico válido.");
                return false;
            }

            formulario.monto_pago.value = monto.trim();
            return true;
        }
    </script>

</body>
</html>