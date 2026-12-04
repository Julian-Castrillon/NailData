<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$nombre_val = "";
$telefono_val = "";
$preferencias_val = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_val = trim($_POST['nombre'] ?? '');
    $telefono_val = trim($_POST['telefono'] ?? '');
    $preferencias_val = trim($_POST['preferencias'] ?? '');

    if ($nombre_val === '' || $telefono_val === '') {
        $mensaje = "El nombre completo y el teléfono son campos obligatorios.";
        $tipo_mensaje = "error";
    } elseif (!preg_match('/^[0-9]{7,15}$/', $telefono_val)) {
        $mensaje = "El teléfono debe contener solo números (entre 7 y 15 dígitos).";
        $tipo_mensaje = "error";
    } else {
        try {
            // Verificar duplicados en usuario o clientas
            $stmt_dup = $conexion->prepare(
                "SELECT (SELECT COUNT(*) FROM clientas WHERE telefono = :t1) +
                        (SELECT COUNT(*) FROM usuario WHERE usuario = :t2) AS total"
            );
            $stmt_dup->execute([':t1' => $telefono_val, ':t2' => $telefono_val]);

            if ((int) $stmt_dup->fetchColumn() > 0) {
                $mensaje = "Ya existe una clienta o usuario registrado con ese número de teléfono.";
                $tipo_mensaje = "error";
            } else {
                $conexion->beginTransaction();

                // Crear acceso automático con teléfono como usuario y contraseña
                $stmt_u = $conexion->prepare(
                    "INSERT INTO usuario (usuario, contrasena, rol) VALUES (:usuario, :clave, 'clienta')"
                );
                $stmt_u->execute([
                    ':usuario' => $telefono_val,
                    ':clave' => $telefono_val
                ]);

                $id_usuario_nuevo = $conexion->lastInsertId();

                $stmt_c = $conexion->prepare(
                    "INSERT INTO clientas (id_usuario, nombre, telefono, preferencias, estado)
                     VALUES (:id_usuario, :nombre, :telefono, :preferencias, 'activo')"
                );
                $stmt_c->execute([
                    ':id_usuario' => $id_usuario_nuevo,
                    ':nombre' => $nombre_val,
                    ':telefono' => $telefono_val,
                    ':preferencias' => $preferencias_val
                ]);

                $conexion->commit();

                $mensaje = "¡Clienta registrada con éxito! Su usuario y contraseña de acceso es: $telefono_val";
                $tipo_mensaje = "exito";
                $nombre_val = "";
                $telefono_val = "";
                $preferencias_val = "";
            }
        } catch (PDOException $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $mensaje = "Error al registrar la clienta en la base de datos.";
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
    <title>Agregar Clienta - NailData</title>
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
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Registrar Nueva Clienta</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Completa los datos básicos para crear el perfil de la clienta.
            </p>

            <div class="nota-info">
                <strong>Acceso automático:</strong> Al guardar, el sistema creará la cuenta de la clienta usando su <strong>número de teléfono</strong> como usuario y contraseña para consultar su historial de citas.
            </div>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form id="form-agregar-clienta" method="POST" action="agregar_clienta.php">
                <div class="grupo-campo">
                    <label for="nombre" class="campo-etiqueta">Nombre completo <span class="campo-obligatorio">*</span></label>
                    <input type="text" id="nombre" name="nombre" class="campo-entrada"
                           value="<?= htmlspecialchars($nombre_val) ?>"
                           placeholder="Ej: María José Restrepo" required>
                </div>

                <div class="grupo-campo">
                    <label for="telefono" class="campo-etiqueta">Teléfono celular <span class="campo-obligatorio">*</span></label>
                    <input type="tel" id="telefono" name="telefono" class="campo-entrada"
                           value="<?= htmlspecialchars($telefono_val) ?>"
                           pattern="[0-9]{7,15}"
                           placeholder="Ej: 3104567890" required>
                    <p class="ayuda-campo">Ingresa solo números (entre 7 y 15 dígitos).</p>
                </div>

                <div class="grupo-campo">
                    <label for="preferencias" class="campo-etiqueta">Preferencias / Notas</label>
                    <textarea id="preferencias" name="preferencias" class="campo-entrada"
                              placeholder="Ej: Tonos pastel, uñas almendradas, alergia a cierto producto..."><?= htmlspecialchars($preferencias_val) ?></textarea>
                </div>

                <button type="submit" class="boton boton--ancho">Guardar Clienta</button>
            </form>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <script>
        document.getElementById('form-agregar-clienta').addEventListener('submit', function(e) {
            const nombre = document.getElementById('nombre').value.trim();
            const telefono = document.getElementById('telefono').value.trim();
            if (nombre === '' || telefono === '') {
                e.preventDefault();
                alert('El nombre y el teléfono son obligatorios y no pueden ir vacíos.');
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
