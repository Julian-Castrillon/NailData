<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$clienta = null;
$error = "";
$id_buscado = "";

if (isset($_GET['id'])) {
    $id_buscado = trim($_GET['id']);
    if ($id_buscado === '') {
        $error = "Por favor ingresa un ID de clienta para realizar la búsqueda.";
    } elseif (!ctype_digit($id_buscado) || (int) $id_buscado <= 0) {
        $error = "El ID debe ser un número entero positivo.";
    } else {
        try {
            $sql = "SELECT cl.id_clienta, cl.nombre, cl.telefono, cl.preferencias, cl.estado,
                           COUNT(c.id_cita) AS total_citas
                    FROM clientas cl
                    LEFT JOIN citas c ON cl.id_usuario = c.id_usuario
                    WHERE cl.id_clienta = :id
                    GROUP BY cl.id_clienta, cl.nombre, cl.telefono, cl.preferencias, cl.estado";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([':id' => (int) $id_buscado]);
            $clienta = $stmt->fetch();

            if (!$clienta) {
                $error = "No se encontró ninguna clienta con el ID: " . htmlspecialchars($id_buscado);
            }
        } catch (PDOException $e) {
            $error = "Error al ejecutar la consulta.";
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
    <title>Buscar Clienta por ID - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--angosto">
        <div class="barra-acciones">
            <a href="clientas.php" class="boton-volver">&larr; Volver a todas las clientas</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Consulta Individual de Clienta</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Busca el perfil de una clienta mediante su identificador numérico.
            </p>

            <form id="form-buscar-clienta" method="GET" action="clienta_id.php">
                <div class="grupo-campo">
                    <label for="id" class="campo-etiqueta">ID de la Clienta (Ej: 1, 2, 3...) <span class="campo-obligatorio">*</span></label>
                    <input type="number" id="id" name="id" min="1" class="campo-entrada" value="<?= htmlspecialchars($id_buscado) ?>" placeholder="Ingrese el ID..." required>
                </div>
                <button type="submit" class="boton boton--ancho">Buscar Clienta</button>
            </form>

            <?php if ($error): ?>
                <div class="alerta alerta--error" style="margin-top: 20px; margin-bottom: 0;"><?= $error ?></div>
            <?php endif; ?>

            <?php if ($clienta): ?>
                <div class="resultado-detalle">
                    <h3 class="resultado-detalle__titulo">Información Detallada</h3>
                    <table class="tabla-detalle">
                        <tr>
                            <th>ID Clienta</th>
                            <td>#<?= (int) $clienta['id_clienta'] ?></td>
                        </tr>
                        <tr>
                            <th>Nombre Completo</th>
                            <td><?= htmlspecialchars($clienta['nombre']) ?></td>
                        </tr>
                        <tr>
                            <th>Teléfono / Usuario</th>
                            <td><?= htmlspecialchars($clienta['telefono']) ?></td>
                        </tr>
                        <tr>
                            <th>Preferencias</th>
                            <td><?= htmlspecialchars($clienta['preferencias'] ?: 'Sin preferencias registradas') ?></td>
                        </tr>
                        <tr>
                            <th>Estado</th>
                            <td>
                                <span class="insignia insignia--<?= htmlspecialchars($clienta['estado']) ?>">
                                    <?= $clienta['estado'] === 'activo' ? 'Activa' : 'Archivada' ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Citas en historial</th>
                            <td><?= (int) $clienta['total_citas'] ?></td>
                        </tr>
                    </table>

                    <div style="margin-top: 18px; text-align: center;">
                        <a href="modificar_clienta.php?id=<?= (int) $clienta['id_clienta'] ?>" class="boton">Modificar clienta</a>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <script>
        document.getElementById('form-buscar-clienta').addEventListener('submit', function(e) {
            const valor = document.getElementById('id').value.trim();
            if (valor === '' || Number(valor) <= 0) {
                e.preventDefault();
                alert('Por favor ingresa un ID de clienta válido mayor a cero.');
            }
        });
    </script>
</body>
</html>
