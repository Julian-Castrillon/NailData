<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$id_clienta = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id_clienta) {
    header("Location: clientas.php");
    exit;
}

$mensaje = "";
$tipo_mensaje = "";
$clienta_actual = null;

try {
    $stmt = $conexion->prepare(
        "SELECT id_clienta, id_usuario, nombre, telefono, preferencias, estado
         FROM clientas
         WHERE id_clienta = :id"
    );
    $stmt->execute([':id' => $id_clienta]);
    $clienta_actual = $stmt->fetch();

    if (!$clienta_actual) {
        header("Location: clientas.php");
        exit;
    }
} catch (PDOException $e) {
    $mensaje = "Error al cargar los datos de la clienta.";
    $tipo_mensaje = "error";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $clienta_actual) {
    $nombre = trim($_POST['nombre'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $preferencias = trim($_POST['preferencias'] ?? '');
    $estado = $_POST['estado'] ?? 'activo';

    if ($nombre === '' || $telefono === '') {
        $mensaje = "El nombre y el teléfono son campos obligatorios.";
        $tipo_mensaje = "error";
    } elseif (!preg_match('/^[0-9]{7,15}$/', $telefono)) {
        $mensaje = "El teléfono debe contener solo números (entre 7 y 15 dígitos).";
        $tipo_mensaje = "error";
    } elseif (!in_array($estado, ['activo', 'inactivo'], true)) {
        $mensaje = "Estado no válido.";
        $tipo_mensaje = "error";
    } else {
        try {
            // Si pasa a inactivo, verificar que no tenga citas pendientes
            $bloqueado_por_citas = false;
            if ($estado === 'inactivo' && $clienta_actual['estado'] === 'activo') {
                $stmt_pend = $conexion->prepare(
                    "SELECT COUNT(*) FROM citas WHERE id_usuario = :id_u AND estado = 'pendiente'"
                );
                $stmt_pend->execute([':id_u' => $clienta_actual['id_usuario']]);
                if ((int) $stmt_pend->fetchColumn() > 0) {
                    $bloqueado_por_citas = true;
                    $mensaje = "No se puede archivar esta clienta porque tiene citas pendientes agendadas.";
                    $tipo_mensaje = "error";
                }
            }

            if (!$bloqueado_por_citas) {
                // Validar que el teléfono no pertenezca a otra clienta o usuario
                $stmt_dup = $conexion->prepare(
                    "SELECT (SELECT COUNT(*) FROM clientas WHERE telefono = :t1 AND id_clienta != :id_c) +
                            (SELECT COUNT(*) FROM usuario WHERE usuario = :t2 AND id_usuario != :id_u) AS total"
                );
                $stmt_dup->execute([
                    ':t1' => $telefono,
                    ':id_c' => $id_clienta,
                    ':t2' => $telefono,
                    ':id_u' => $clienta_actual['id_usuario']
                ]);

                if ((int) $stmt_dup->fetchColumn() > 0) {
                    $mensaje = "El número de teléfono ingresado ya está registrado en otra cuenta.";
                    $tipo_mensaje = "error";
                } else {
                    $conexion->beginTransaction();

                    $stmt_upd_c = $conexion->prepare(
                        "UPDATE clientas
                         SET nombre = :nombre, telefono = :telefono, preferencias = :preferencias, estado = :estado
                         WHERE id_clienta = :id_clienta"
                    );
                    $stmt_upd_c->execute([
                        ':nombre' => $nombre,
                        ':telefono' => $telefono,
                        ':preferencias' => $preferencias,
                        ':estado' => $estado,
                        ':id_clienta' => $id_clienta
                    ]);

                    // Mantener sincronizado el usuario/clave si cambió el teléfono
                    if ($telefono !== $clienta_actual['telefono']) {
                        $stmt_upd_u = $conexion->prepare(
                            "UPDATE usuario
                             SET usuario = :nuevo_tel,
                                 contrasena = CASE WHEN contrasena = :viejo_tel THEN :nuevo_tel_pass ELSE contrasena END
                             WHERE id_usuario = :id_usuario"
                        );
                        $stmt_upd_u->execute([
                            ':nuevo_tel' => $telefono,
                            ':viejo_tel' => $clienta_actual['telefono'],
                            ':nuevo_tel_pass' => $telefono,
                            ':id_usuario' => $clienta_actual['id_usuario']
                        ]);
                    }

                    $conexion->commit();

                    $clienta_actual['nombre'] = $nombre;
                    $clienta_actual['telefono'] = $telefono;
                    $clienta_actual['preferencias'] = $preferencias;
                    $clienta_actual['estado'] = $estado;

                    $mensaje = "Datos de la clienta actualizados correctamente.";
                    $tipo_mensaje = "exito";
                }
            }
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $mensaje = "Error al actualizar los datos de la clienta.";
            $tipo_mensaje = "error";
        }
    }
}

$seccion_activa = 'clientas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Clienta - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--angosto">
        <div class="barra-acciones">
            <a href="clientas.php" class="boton-volver">&larr; Volver a clientas</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Modificar Clienta #<?= (int) $clienta_actual['id_clienta'] ?></h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Actualiza la información de contacto, preferencias o estado de la clienta.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form id="form-modificar-clienta" method="POST" action="modificar_clienta.php?id=<?= (int) $clienta_actual['id_clienta'] ?>">
                <div class="grupo-campo">
                    <label for="nombre" class="campo-etiqueta">Nombre completo <span class="campo-obligatorio">*</span></label>
                    <input type="text" id="nombre" name="nombre" class="campo-entrada"
                           value="<?= htmlspecialchars($clienta_actual['nombre']) ?>" required>
                </div>

                <div class="grupo-campo">
                    <label for="telefono" class="campo-etiqueta">Teléfono celular <span class="campo-obligatorio">*</span></label>
                    <input type="tel" id="telefono" name="telefono" class="campo-entrada"
                           value="<?= htmlspecialchars($clienta_actual['telefono']) ?>"
                           pattern="[0-9]{7,15}" required>
                    <p class="ayuda-campo">Si cambias el teléfono, también se actualizará su usuario de acceso.</p>
                </div>

                <div class="grupo-campo">
                    <label for="preferencias" class="campo-etiqueta">Preferencias / Notas</label>
                    <textarea id="preferencias" name="preferencias" class="campo-entrada"><?= htmlspecialchars($clienta_actual['preferencias'] ?? '') ?></textarea>
                </div>

                <div class="grupo-campo">
                    <label for="estado" class="campo-etiqueta">Estado <span class="campo-obligatorio">*</span></label>
                    <select id="estado" name="estado" class="campo-entrada" required>
                        <option value="activo" <?= $clienta_actual['estado'] === 'activo' ? 'selected' : '' ?>>Activa</option>
                        <option value="inactivo" <?= $clienta_actual['estado'] === 'inactivo' ? 'selected' : '' ?>>Archivada (Inactiva)</option>
                    </select>
                </div>

                <button type="submit" class="boton boton--ancho">Guardar Cambios</button>
            </form>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <script>
        document.getElementById('form-modificar-clienta').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const telefono = document.getElementById('telefono').value.trim();
            if (nombre === '' || telefono === '') {
                e.preventDefault();
                alert('El nombre y el teléfono son obligatorios.');
                return;
            }
            if (!/^[0-9]{7,15}$/.test(telefono)) {
                e.preventDefault();
                alert('El teléfono debe contener únicamente entre 7 y 15 números.');
            }
        });
    </script>
</body>
</html>
