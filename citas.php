<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$estado_filtro = $_GET['estado'] ?? 'todas';
$estados_validos = ['pendiente', 'atendida', 'cancelada', 'no_asistio'];
$etiquetas_estado = [
    'pendiente' => 'Pendiente',
    'atendida' => 'Atendida',
    'cancelada' => 'Cancelada',
    'no_asistio' => 'No asistió'
];

// Procesar acciones sobre citas pendientes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_cita'], $_POST['id_cita'])) {
    $accion = $_POST['accion_cita'];
    $id_cita = filter_var($_POST['id_cita'], FILTER_VALIDATE_INT);

    if (!$id_cita) {
        $mensaje = "ID de cita no válido.";
        $tipo_mensaje = "error";
    } else {
        try {
            $stmt_ver = $conexion->prepare("SELECT id_cita, id_usuario, fecha, estado FROM citas WHERE id_cita = :id");
            $stmt_ver->execute([':id' => $id_cita]);
            $cita_obj = $stmt_ver->fetch();

            if (!$cita_obj) {
                $mensaje = "La cita seleccionada no existe.";
                $tipo_mensaje = "error";
            } elseif ($cita_obj['estado'] !== 'pendiente') {
                $mensaje = "Esta cita ya no se encuentra pendiente.";
                $tipo_mensaje = "error";
            } elseif ($accion === 'cancelada') {
                $stmt_upd = $conexion->prepare("UPDATE citas SET estado = 'cancelada' WHERE id_cita = :id");
                $stmt_upd->execute([':id' => $id_cita]);
                $mensaje = "Cita #$id_cita cancelada y archivada correctamente.";
                $tipo_mensaje = "exito";
            } elseif ($accion === 'no_asistio') {
                $stmt_upd = $conexion->prepare("UPDATE citas SET estado = 'no_asistio' WHERE id_cita = :id");
                $stmt_upd->execute([':id' => $id_cita]);
                $mensaje = "Cita #$id_cita marcada como 'No asistió'.";
                $tipo_mensaje = "exito";
            } elseif ($accion === 'atendida') {
                $monto_raw = trim($_POST['monto_pago'] ?? '');
                if ($monto_raw === '' || !is_numeric($monto_raw) || (float) $monto_raw <= 0) {
                    $mensaje = "Debes ingresar un monto válido mayor a cero.";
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
                    $mensaje = "Cita #$id_cita completada y pago registrado con éxito.";
                    $tipo_mensaje = "exito";
                }
            }
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $mensaje = "Error al actualizar la cita.";
            $tipo_mensaje = "error";
        }
    }
}

// Consulta general de citas
$citas = [];
try {
    $filtro_sql = "";
    $params = [];

    if (in_array($estado_filtro, $estados_validos, true)) {
        $filtro_sql = "WHERE c.estado = :estado";
        $params[':estado'] = $estado_filtro;
    }

    $sql = "SELECT c.id_cita, c.fecha, c.hora_inicio, c.hora_fin, c.estado,
                   cl.nombre AS nombre_clienta,
                   COALESCE(GROUP_CONCAT(s.nombre SEPARATOR ', '), 'Sin servicios') AS servicios,
                   p.monto
            FROM citas c
            JOIN clientas cl ON c.id_usuario = cl.id_usuario
            LEFT JOIN cita_servicio cs ON c.id_cita = cs.id_cita
            LEFT JOIN servicio s ON cs.id_servicio = s.id_servicio
            LEFT JOIN pagos p ON c.id_cita = p.id_cita
            $filtro_sql
            GROUP BY c.id_cita, c.fecha, c.hora_inicio, c.hora_fin, c.estado, cl.nombre, p.monto
            ORDER BY c.fecha DESC, c.hora_inicio ASC";
    $stmt = $conexion->prepare($sql);
    $stmt->execute($params);
    $citas = $stmt->fetchAll();
} catch (PDOException $e) {
    $mensaje = "Error al consultar el listado general de citas.";
    $tipo_mensaje = "error";
}

$seccion_activa = 'citas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Todas las Citas - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor">
        <div class="barra-acciones">
            <a href="inicio.php" class="boton-volver">&larr; Volver a la agenda del día</a>
            <div class="barra-acciones__grupo">
                <a href="cita_id.php" class="boton boton--secundario">Buscar cita por ID</a>
                <a href="agendar.php" class="boton">+ Agendar cita</a>
            </div>
        </div>

        <section class="tarjeta">
            <div class="tarjeta__encabezado">
                <div>
                    <h2 class="tarjeta__titulo">Consulta General de Citas</h2>
                    <p class="tarjeta__descripcion">Listado completo de citas registradas en la base de datos.</p>
                </div>
            </div>

            <div class="filtros-pastillas">
                <a href="citas.php?estado=todas" class="pastilla <?= $estado_filtro === 'todas' ? 'pastilla--activa' : '' ?>">Todas</a>
                <a href="citas.php?estado=pendiente" class="pastilla <?= $estado_filtro === 'pendiente' ? 'pastilla--activa' : '' ?>">Pendientes</a>
                <a href="citas.php?estado=atendida" class="pastilla <?= $estado_filtro === 'atendida' ? 'pastilla--activa' : '' ?>">Atendidas</a>
                <a href="citas.php?estado=cancelada" class="pastilla <?= $estado_filtro === 'cancelada' ? 'pastilla--activa' : '' ?>">Canceladas</a>
                <a href="citas.php?estado=no_asistio" class="pastilla <?= $estado_filtro === 'no_asistio' ? 'pastilla--activa' : '' ?>">No asistió</a>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <div class="tabla-contenedor">
                <?php if (empty($citas)): ?>
                    <div class="mensaje-vacio">No hay citas registradas para este filtro.</div>
                <?php else: ?>
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Fecha</th>
                                <th>Horario</th>
                                <th>Clienta</th>
                                <th>Servicios</th>
                                <th>Estado</th>
                                <th>Pago</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($citas as $c): ?>
                                <?php $est = $c['estado']; ?>
                                <tr>
                                    <td><strong>#<?= (int) $c['id_cita'] ?></strong></td>
                                    <td><?= date('d/m/Y', strtotime($c['fecha'])) ?></td>
                                    <td><?= date('h:i A', strtotime($c['hora_inicio'])) ?> - <?= date('h:i A', strtotime($c['hora_fin'])) ?></td>
                                    <td><?= htmlspecialchars($c['nombre_clienta']) ?></td>
                                    <td><?= htmlspecialchars($c['servicios']) ?></td>
                                    <td>
                                        <span class="insignia insignia--<?= htmlspecialchars($est) ?>">
                                            <?= htmlspecialchars($etiquetas_estado[$est] ?? $est) ?>
                                        </span>
                                    </td>
                                    <td class="monto-celda">
                                        <?= $c['monto'] !== null ? '$' . number_format((float) $c['monto'], 0, ',', '.') : '—' ?>
                                    </td>
                                    <td>
                                        <div class="grupo-acciones">
                                            <a href="cita_id.php?id=<?= (int) $c['id_cita'] ?>" class="btn-accion btn-accion--editar">Ver</a>

                                            <?php if ($est === 'pendiente'): ?>
                                                <a href="modificar_cita.php?id=<?= (int) $c['id_cita'] ?>" class="btn-accion btn-accion--editar">Modificar</a>

                                                <form method="POST" action="citas.php?estado=<?= urlencode($estado_filtro) ?>" onsubmit="return pedirMontoPago(this);">
                                                    <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                                    <input type="hidden" name="accion_cita" value="atendida">
                                                    <input type="hidden" name="monto_pago" value="">
                                                    <button type="submit" class="btn-accion btn-accion--exito">Completar</button>
                                                </form>

                                                <form method="POST" action="citas.php?estado=<?= urlencode($estado_filtro) ?>" onsubmit="return confirm('¿Confirmas marcar esta cita como No asistió?');">
                                                    <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                                    <input type="hidden" name="accion_cita" value="no_asistio">
                                                    <button type="submit" class="btn-accion btn-accion--advertencia">No asistió</button>
                                                </form>

                                                <form method="POST" action="citas.php?estado=<?= urlencode($estado_filtro) ?>" onsubmit="return confirm('¿Estás segura de que deseas cancelar y archivar esta cita?');">
                                                    <input type="hidden" name="id_cita" value="<?= (int) $c['id_cita'] ?>">
                                                    <input type="hidden" name="accion_cita" value="cancelada">
                                                    <button type="submit" class="btn-accion btn-accion--peligro">Cancelar</button>
                                                </form>
                                            <?php endif; ?>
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
</body>
</html>
