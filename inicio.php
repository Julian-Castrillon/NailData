<?php
session_start();
require_once 'conexion.php';

if (!isset($_SESSION["usuario_id"])) {
    header("Location: index.html");
    exit;
}

$rol = $_SESSION['rol'] ?? '';
$nombre_mostrar = $_SESSION["usuario"];
$mensaje = "";
$tipo_mensaje = "";
$fecha_filtro = $_GET['fecha'] ?? date('Y-m-d');
$estado_filtro = $_GET['estado'] ?? 'todas';
$citas = [];

$etiquetas_estado = [
    'pendiente' => 'Pendiente',
    'atendida' => 'Atendida',
    'cancelada' => 'Cancelada',
    'no_asistio' => 'No asistió'
];

if ($rol === 'clienta') {
    // --- VISTA CLIENTA: NOMBRE REAL E HISTORIAL COMPLETO DE SUS CITAS ---
    $resumen_clienta = [
        'pendiente' => 0,
        'atendida' => 0,
        'cancelada' => 0,
        'no_asistio' => 0
    ];

    try {
        $sql_cl = "SELECT nombre, estado FROM clientas WHERE id_usuario = :id_usuario";
        $stmt_cl = $conexion->prepare($sql_cl);
        $stmt_cl->execute([':id_usuario' => $_SESSION['usuario_id']]);
        $datos_clienta = $stmt_cl->fetch();

        if ($datos_clienta && !empty($datos_clienta['nombre'])) {
            $nombre_mostrar = $datos_clienta['nombre'];
        }

        // Conteo general por estado para las tarjetas resumen
        $sql_conteo = "SELECT estado, COUNT(*) AS total
                       FROM citas
                       WHERE id_usuario = :id_usuario
                       GROUP BY estado";
        $stmt_conteo = $conexion->prepare($sql_conteo);
        $stmt_conteo->execute([':id_usuario' => $_SESSION['usuario_id']]);
        foreach ($stmt_conteo->fetchAll() as $fila_c) {
            if (isset($resumen_clienta[$fila_c['estado']])) {
                $resumen_clienta[$fila_c['estado']] = (int) $fila_c['total'];
            }
        }

        // Consulta del historial de citas de la clienta
        $estados_validos = ['pendiente', 'atendida', 'cancelada', 'no_asistio'];
        $filtro_sql = "";
        $params = [':id_usuario' => $_SESSION['usuario_id']];

        if (in_array($estado_filtro, $estados_validos, true)) {
            $filtro_sql = " AND c.estado = :estado";
            $params[':estado'] = $estado_filtro;
        }

        $sql_hist = "SELECT c.id_cita, c.fecha, c.hora_inicio, c.hora_fin, c.estado,
                            COALESCE(GROUP_CONCAT(s.nombre SEPARATOR ', '), 'Sin servicios') AS nombre_servicio,
                            p.monto
                     FROM citas c
                     LEFT JOIN cita_servicio cs ON c.id_cita = cs.id_cita
                     LEFT JOIN servicio s ON cs.id_servicio = s.id_servicio
                     LEFT JOIN pagos p ON c.id_cita = p.id_cita
                     WHERE c.id_usuario = :id_usuario $filtro_sql
                     GROUP BY c.id_cita, c.fecha, c.hora_inicio, c.hora_fin, c.estado, p.monto
                     ORDER BY c.fecha DESC, c.hora_inicio DESC";
        $stmt_hist = $conexion->prepare($sql_hist);
        $stmt_hist->execute($params);
        $citas = $stmt_hist->fetchAll();
    } catch (PDOException $e) {
        $mensaje = "Error al consultar tu historial de citas.";
        $tipo_mensaje = "error";
    }
} else {
    // --- VISTA ADMINISTRADORA: ACCIONES SOBRE CITAS Y AGENDA DEL DÍA ---
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_cita'], $_POST['id_cita'])) {
        $accion = $_POST['accion_cita'];
        $id_cita = filter_var($_POST['id_cita'], FILTER_VALIDATE_INT);

        if (!$id_cita) {
            $mensaje = "Identificador de cita no válido.";
            $tipo_mensaje = "error";
        } else {
            try {
                // Verificar que la cita exista y siga en estado pendiente
                $stmt_ver = $conexion->prepare("SELECT id_cita, id_usuario, fecha, estado FROM citas WHERE id_cita = :id");
                $stmt_ver->execute([':id' => $id_cita]);
                $cita_obj = $stmt_ver->fetch();

                if (!$cita_obj) {
                    $mensaje = "La cita seleccionada no existe.";
                    $tipo_mensaje = "error";
                } elseif ($cita_obj['estado'] !== 'pendiente') {
                    $mensaje = "Esta cita ya fue procesada anteriormente y no se puede cambiar.";
                    $tipo_mensaje = "error";
                } elseif ($accion === 'cancelada') {
                    $stmt_upd = $conexion->prepare("UPDATE citas SET estado = 'cancelada' WHERE id_cita = :id");
                    $stmt_upd->execute([':id' => $id_cita]);
                    $mensaje = "Cita cancelada y archivada correctamente. El horario quedó disponible.";
                    $tipo_mensaje = "exito";
                } elseif ($accion === 'no_asistio') {
                    $stmt_upd = $conexion->prepare("UPDATE citas SET estado = 'no_asistio' WHERE id_cita = :id");
                    $stmt_upd->execute([':id' => $id_cita]);
                    $mensaje = "La cita se marcó como 'No asistió' correctamente.";
                    $tipo_mensaje = "exito";
                } elseif ($accion === 'atendida') {
                    $monto_raw = trim($_POST['monto_pago'] ?? '');
                    if ($monto_raw === '' || !is_numeric($monto_raw) || (float) $monto_raw <= 0) {
                        $mensaje = "Debes ingresar un monto numérico mayor a cero para completar la cita.";
                        $tipo_mensaje = "error";
                    } else {
                        $monto = (float) $monto_raw;
                        $conexion->beginTransaction();

                        $stmt_upd = $conexion->prepare("UPDATE citas SET estado = 'atendida' WHERE id_cita = :id");
                        $stmt_upd->execute([':id' => $id_cita]);

                        $stmt_pago = $conexion->prepare(
                            "INSERT INTO pagos (id_cita, id_usuario, monto, fecha)
                             VALUES (:id_cita, :id_usuario, :monto, :fecha)"
                        );
                        $stmt_pago->execute([
                            ':id_cita' => $id_cita,
                            ':id_usuario' => $cita_obj['id_usuario'],
                            ':monto' => $monto,
                            ':fecha' => $cita_obj['fecha']
                        ]);

                        $conexion->commit();
                        $mensaje = "Cita marcada como atendida y pago de $" . number_format($monto, 0, ',', '.') . " registrado.";
                        $tipo_mensaje = "exito";
                    }
                }
            } catch (PDOException $e) {
                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }
                $mensaje = "Error al actualizar el estado de la cita.";
                $tipo_mensaje = "error";
            }
        }
    }

    // Consultar agenda del día seleccionado
    try {
        $sql = "SELECT c.id_cita, c.id_usuario, c.hora_inicio, c.hora_fin, c.estado, c.fecha,
                       cl.nombre AS nombre_clienta,
                       COALESCE(GROUP_CONCAT(s.nombre SEPARATOR ', '), 'Sin servicios') AS nombre_servicio,
                       p.monto
                FROM citas c
                JOIN clientas cl ON c.id_usuario = cl.id_usuario
                LEFT JOIN cita_servicio cs ON c.id_cita = cs.id_cita
                LEFT JOIN servicio s ON cs.id_servicio = s.id_servicio
                LEFT JOIN pagos p ON c.id_cita = p.id_cita
                WHERE c.fecha = :fecha
                GROUP BY c.id_cita, c.id_usuario, c.hora_inicio, c.hora_fin, c.estado, cl.nombre, c.fecha, p.monto
                ORDER BY c.hora_inicio ASC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([':fecha' => $fecha_filtro]);
        $citas = $stmt->fetchAll();
    } catch (PDOException $e) {
        $mensaje = "Error al consultar la agenda del día.";
        $tipo_mensaje = "error";
    }
}

$seccion_activa = 'citas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $rol === 'clienta' ? 'Mis Citas - NailData' : 'Panel Principal - NailData' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--mediano">
        <?php if ($rol === 'clienta'): ?>
            <section class="bienvenida">
                <h2 class="bienvenida__titulo">Historial de Mis Citas</h2>
                <p class="bienvenida__texto">
                    Consulta aquí tus citas programadas, las citas que ya fueron atendidas y las que hayan sido canceladas.
                </p>
            </section>

            <div class="resumen-tarjetas">
                <div class="resumen-item">
                    <div class="resumen-item__numero"><?= $resumen_clienta['pendiente'] ?></div>
                    <div class="resumen-item__etiqueta">Pendientes</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-item__numero"><?= $resumen_clienta['atendida'] ?></div>
                    <div class="resumen-item__etiqueta">Atendidas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-item__numero"><?= $resumen_clienta['cancelada'] ?></div>
                    <div class="resumen-item__etiqueta">Canceladas</div>
                </div>
                <div class="resumen-item">
                    <div class="resumen-item__numero"><?= $resumen_clienta['no_asistio'] ?></div>
                    <div class="resumen-item__etiqueta">No asistió</div>
                </div>
            </div>

            <section class="tarjeta">
                <div class="tarjeta__encabezado">
                    <div>
                        <h3 class="tarjeta__titulo">Mis citas registradas</h3>
                        <p class="tarjeta__descripcion">Ordenadas desde la fecha más reciente.</p>
                    </div>
                </div>

                <div class="filtros-pastillas">
                    <a href="inicio.php?estado=todas" class="pastilla <?= $estado_filtro === 'todas' ? 'pastilla--activa' : '' ?>">Todas</a>
                    <a href="inicio.php?estado=pendiente" class="pastilla <?= $estado_filtro === 'pendiente' ? 'pastilla--activa' : '' ?>">Pendientes</a>
                    <a href="inicio.php?estado=atendida" class="pastilla <?= $estado_filtro === 'atendida' ? 'pastilla--activa' : '' ?>">Atendidas</a>
                    <a href="inicio.php?estado=cancelada" class="pastilla <?= $estado_filtro === 'cancelada' ? 'pastilla--activa' : '' ?>">Canceladas</a>
                    <a href="inicio.php?estado=no_asistio" class="pastilla <?= $estado_filtro === 'no_asistio' ? 'pastilla--activa' : '' ?>">No asistió</a>
                </div>

                <?php if ($mensaje): ?>
                    <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>

                <div class="lista-citas">
                    <?php if (empty($citas)): ?>
                        <div class="mensaje-vacio">No se encontraron citas registradas para este filtro.</div>
                    <?php else: ?>
                        <?php foreach ($citas as $cita): ?>
                            <?php
                            $fecha_fmt = date("d/m/Y", strtotime($cita['fecha']));
                            $hora_in = date("h:i A", strtotime($cita['hora_inicio']));
                            $hora_fin = date("h:i A", strtotime($cita['hora_fin']));
                            $est = $cita['estado'];
                            ?>
                            <article class="cita-tarjeta cita-tarjeta--<?= htmlspecialchars($est) ?>">
                                <div class="cita-tarjeta__hora">
                                    <?= $fecha_fmt ?>
                                    <span><?= $hora_in ?> - <?= $hora_fin ?></span>
                                </div>
                                <div class="cita-tarjeta__info">
                                    <h4>Cita #<?= (int) $cita['id_cita'] ?></h4>
                                    <p>Servicios: <?= htmlspecialchars($cita['nombre_servicio']) ?></p>
                                    <?php if ($cita['monto'] !== null): ?>
                                        <p>Valor pagado: <strong class="monto-celda">$<?= number_format((float) $cita['monto'], 0, ',', '.') ?></strong></p>
                                    <?php endif; ?>
                                </div>
                                <div class="cita-tarjeta__acciones">
                                    <span class="insignia insignia--<?= htmlspecialchars($est) ?>">
                                        <?= htmlspecialchars($etiquetas_estado[$est] ?? $est) ?>
                                    </span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>

        <?php else: ?>
            <section class="bienvenida">
                <h2 class="bienvenida__titulo">Panel Principal</h2>
                <p class="bienvenida__texto">
                    Administra la agenda diaria de tu estudio, gestiona tus citas, clientas, servicios e ingresos desde un solo lugar.
                </p>
            </section>

            <section class="tarjeta">
                <div class="tarjeta__encabezado">
                    <div>
                        <h3 class="tarjeta__titulo">Agenda del día</h3>
                        <p class="tarjeta__descripcion">Mostrando citas para el <?= date('d/m/Y', strtotime($fecha_filtro)) ?></p>
                    </div>

                    <div class="barra-acciones__grupo">
                        <form method="GET" action="inicio.php" class="formulario-filtro">
                            <input type="date" name="fecha" class="campo-entrada campo-entrada--compacto" value="<?= htmlspecialchars($fecha_filtro) ?>" required>
                            <button type="submit" class="boton boton--secundario">Buscar</button>
                        </form>
                        <a href="citas.php" class="boton boton--secundario">Ver todas</a>
                        <a href="agendar.php" class="boton">+ Agendar cita</a>
                    </div>
                </div>

                <?php if ($mensaje): ?>
                    <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
                <?php endif; ?>

                <div class="lista-citas">
                    <?php if (empty($citas)): ?>
                        <div class="mensaje-vacio">No tienes citas programadas para esta fecha.</div>
                    <?php else: ?>
                        <?php foreach ($citas as $cita): ?>
                            <?php
                            $hora_in = date("h:i A", strtotime($cita['hora_inicio']));
                            $hora_fin = date("h:i A", strtotime($cita['hora_fin']));
                            $est = $cita['estado'];
                            ?>
                            <article class="cita-tarjeta cita-tarjeta--<?= htmlspecialchars($est) ?>">
                                <div class="cita-tarjeta__hora">
                                    <?= $hora_in ?>
                                    <span>hasta las <?= $hora_fin ?></span>
                                </div>

                                <div class="cita-tarjeta__info">
                                    <h4>#<?= (int) $cita['id_cita'] ?> &middot; <?= htmlspecialchars($cita['nombre_clienta']) ?></h4>
                                    <p>Servicios: <?= htmlspecialchars($cita['nombre_servicio']) ?></p>
                                    <?php if ($cita['monto'] !== null): ?>
                                        <p>Pago registrado: <strong class="monto-celda">$<?= number_format((float) $cita['monto'], 0, ',', '.') ?></strong></p>
                                    <?php endif; ?>
                                </div>

                                <div class="cita-tarjeta__acciones">
                                    <span class="insignia insignia--<?= htmlspecialchars($est) ?>">
                                        <?= htmlspecialchars($etiquetas_estado[$est] ?? $est) ?>
                                    </span>

                                    <?php if ($est === 'pendiente'): ?>
                                        <div class="grupo-acciones grupo-acciones--derecha">
                                            <a href="modificar_cita.php?id=<?= (int) $cita['id_cita'] ?>" class="btn-accion btn-accion--editar">Modificar</a>

                                            <form method="POST" action="inicio.php?fecha=<?= urlencode($fecha_filtro) ?>" onsubmit="return pedirMontoPago(this);">
                                                <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">
                                                <input type="hidden" name="accion_cita" value="atendida">
                                                <input type="hidden" name="monto_pago" value="">
                                                <button type="submit" class="btn-accion btn-accion--exito">Completar</button>
                                            </form>

                                            <form method="POST" action="inicio.php?fecha=<?= urlencode($fecha_filtro) ?>" onsubmit="return confirm('¿Confirmas marcar esta cita como No asistió?');">
                                                <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">
                                                <input type="hidden" name="accion_cita" value="no_asistio">
                                                <button type="submit" class="btn-accion btn-accion--advertencia">No asistió</button>
                                            </form>

                                            <form method="POST" action="inicio.php?fecha=<?= urlencode($fecha_filtro) ?>" onsubmit="return confirm('¿Estás segura de que deseas cancelar y archivar esta cita? El espacio volverá a estar disponible.');">
                                                <input type="hidden" name="id_cita" value="<?= (int) $cita['id_cita'] ?>">
                                                <input type="hidden" name="accion_cita" value="cancelada">
                                                <button type="submit" class="btn-accion btn-accion--peligro">Cancelar</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <?php if ($rol === 'administradora'): ?>
    <script>
        function pedirMontoPago(formulario) {
            const monto = prompt("Ingrese el valor total pagado por la clienta (ej: 45000):");
            if (monto === null || monto.trim() === "") {
                return false;
            }
            const valor = Number(monto.trim());
            if (isNaN(valor) || valor <= 0) {
                alert("Por favor ingrese un valor numérico mayor a cero.");
                return false;
            }
            formulario.monto_pago.value = valor;
            return true;
        }
    </script>
    <?php endif; ?>
</body>
</html>
