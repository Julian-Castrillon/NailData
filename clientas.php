<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$estado_filtro = $_GET['estado'] ?? 'todas';

// Procesar archivado lógico o reactivación de clienta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_clienta_accion'], $_POST['nuevo_estado'])) {
    $id_clienta = filter_var($_POST['id_clienta_accion'], FILTER_VALIDATE_INT);
    $nuevo_estado = $_POST['nuevo_estado'];

    if (!$id_clienta || !in_array($nuevo_estado, ['activo', 'inactivo'], true)) {
        $mensaje = "Acción no válida sobre el registro de clienta.";
        $tipo_mensaje = "error";
    } else {
        try {
            $stmt_cl = $conexion->prepare("SELECT id_usuario, nombre FROM clientas WHERE id_clienta = :id");
            $stmt_cl->execute([':id' => $id_clienta]);
            $cl_obj = $stmt_cl->fetch();

            if (!$cl_obj) {
                $mensaje = "La clienta seleccionada no existe.";
                $tipo_mensaje = "error";
            } elseif ($nuevo_estado === 'inactivo') {
                // Verificar si tiene citas pendientes antes de archivar
                $stmt_pend = $conexion->prepare(
                    "SELECT COUNT(*) FROM citas WHERE id_usuario = :id_usuario AND estado = 'pendiente'"
                );
                $stmt_pend->execute([':id_usuario' => $cl_obj['id_usuario']]);

                if ((int) $stmt_pend->fetchColumn() > 0) {
                    $mensaje = "No se puede archivar a " . $cl_obj['nombre'] . " porque tiene citas pendientes agendadas.";
                    $tipo_mensaje = "error";
                } else {
                    $stmt_upd = $conexion->prepare("UPDATE clientas SET estado = 'inactivo' WHERE id_clienta = :id");
                    $stmt_upd->execute([':id' => $id_clienta]);
                    $mensaje = "Clienta archivada correctamente. Seguirá conservando acceso a su historial.";
                    $tipo_mensaje = "exito";
                }
            } else {
                $stmt_upd = $conexion->prepare("UPDATE clientas SET estado = 'activo' WHERE id_clienta = :id");
                $stmt_upd->execute([':id' => $id_clienta]);
                $mensaje = "Clienta reactivada correctamente.";
                $tipo_mensaje = "exito";
            }
        } catch (PDOException $e) {
            $mensaje = "Error al actualizar el estado de la clienta.";
            $tipo_mensaje = "error";
        }
    }
}

// Consultar clientas
$clientas = [];
try {
    $where = "";
    $params = [];
    if (in_array($estado_filtro, ['activo', 'inactivo'], true)) {
        $where = "WHERE estado = :estado";
        $params[':estado'] = $estado_filtro;
    }

    $consulta = "SELECT id_clienta, nombre, telefono, preferencias, estado
                 FROM clientas
                 $where
                 ORDER BY estado ASC, nombre ASC";
    $sentencia = $conexion->prepare($consulta);
    $sentencia->execute($params);
    $clientas = $sentencia->fetchAll();
} catch (PDOException $e) {
    $mensaje = "Error al consultar el listado de clientas.";
    $tipo_mensaje = "error";
}

$seccion_activa = 'clientas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de Clientas - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor">
        <div class="barra-acciones">
            <a href="inicio.php" class="boton-volver">&larr; Volver al panel principal</a>
            <div class="barra-acciones__grupo">
                <a href="clienta_id.php" class="boton boton--secundario">Buscar por ID</a>
                <a href="agregar_clienta.php" class="boton">+ Agregar clienta</a>
            </div>
        </div>

        <section class="tarjeta">
            <div class="tarjeta__encabezado">
                <div>
                    <h2 class="tarjeta__titulo">Listado General de Clientas</h2>
                    <p class="tarjeta__descripcion">Registros actuales consultados desde la base de datos del estudio.</p>
                </div>
            </div>

            <div class="filtros-pastillas">
                <a href="clientas.php?estado=todas" class="pastilla <?= $estado_filtro === 'todas' ? 'pastilla--activa' : '' ?>">Todas</a>
                <a href="clientas.php?estado=activo" class="pastilla <?= $estado_filtro === 'activo' ? 'pastilla--activa' : '' ?>">Activas</a>
                <a href="clientas.php?estado=inactivo" class="pastilla <?= $estado_filtro === 'inactivo' ? 'pastilla--activa' : '' ?>">Archivadas</a>
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <div class="tabla-contenedor">
                <?php if (empty($clientas)): ?>
                    <div class="mensaje-vacio">No hay registros de clientas para este filtro.</div>
                <?php else: ?>
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Teléfono</th>
                                <th>Preferencias</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clientas as $fila): ?>
                                <tr>
                                    <td><strong>#<?= (int) $fila['id_clienta'] ?></strong></td>
                                    <td><?= htmlspecialchars($fila['nombre']) ?></td>
                                    <td><?= htmlspecialchars($fila['telefono']) ?></td>
                                    <td><?= htmlspecialchars($fila['preferencias'] ?: 'Sin preferencias') ?></td>
                                    <td>
                                        <span class="insignia insignia--<?= htmlspecialchars($fila['estado']) ?>">
                                            <?= $fila['estado'] === 'activo' ? 'Activa' : 'Archivada' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="grupo-acciones">
                                            <a href="modificar_clienta.php?id=<?= (int) $fila['id_clienta'] ?>" class="btn-accion btn-accion--editar">Modificar</a>

                                            <?php if ($fila['estado'] === 'activo'): ?>
                                                <form method="POST" action="clientas.php?estado=<?= urlencode($estado_filtro) ?>" onsubmit="return confirm('¿Estás segura de que deseas archivar a esta clienta?');">
                                                    <input type="hidden" name="id_clienta_accion" value="<?= (int) $fila['id_clienta'] ?>">
                                                    <input type="hidden" name="nuevo_estado" value="inactivo">
                                                    <button type="submit" class="btn-accion btn-accion--peligro">Archivar</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" action="clientas.php?estado=<?= urlencode($estado_filtro) ?>" onsubmit="return confirm('¿Deseas reactivar a esta clienta?');">
                                                    <input type="hidden" name="id_clienta_accion" value="<?= (int) $fila['id_clienta'] ?>">
                                                    <input type="hidden" name="nuevo_estado" value="activo">
                                                    <button type="submit" class="btn-accion btn-accion--exito">Reactivar</button>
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
</body>
</html>
