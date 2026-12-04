<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$cita = null;
$error = "";
$id_buscado = "";
$etiquetas_estado = [
    'pendiente' => 'Pendiente',
    'atendida' => 'Atendida',
    'cancelada' => 'Cancelada',
    'no_asistio' => 'No asistió'
];

if (isset($_GET['id'])) {
    $id_buscado = trim($_GET['id']);
    if ($id_buscado === '') {
        $error = "Por favor ingresa un ID de cita para consultar.";
    } elseif (!ctype_digit($id_buscado) || (int) $id_buscado <= 0) {
        $error = "El ID de cita debe ser un número entero positivo.";
    } else {
        try {
            $sql = "SELECT c.id_cita, c.fecha, c.hora_inicio, c.hora_fin, c.estado,
                           cl.id_clienta, cl.nombre AS nombre_clienta, cl.telefono,
                           COALESCE(GROUP_CONCAT(s.nombre SEPARATOR ', '), 'Sin servicios') AS servicios,
                           p.monto, p.fecha AS fecha_pago
                    FROM citas c
                    JOIN clientas cl ON c.id_usuario = cl.id_usuario
                    LEFT JOIN cita_servicio cs ON c.id_cita = cs.id_cita
                    LEFT JOIN servicio s ON cs.id_servicio = s.id_servicio
                    LEFT JOIN pagos p ON c.id_cita = p.id_cita
                    WHERE c.id_cita = :id
                    GROUP BY c.id_cita, c.fecha, c.hora_inicio, c.hora_fin, c.estado,
                             cl.id_clienta, cl.nombre, cl.telefono, p.monto, p.fecha";
            $stmt = $conexion->prepare($sql);
            $stmt->execute([':id' => (int) $id_buscado]);
            $cita = $stmt->fetch();

            if (!$cita) {
                $error = "No se encontró ninguna cita con el ID: " . htmlspecialchars($id_buscado);
            }
        } catch (PDOException $e) {
            $error = "Error al ejecutar la consulta de la cita.";
        }
    }
}

$seccion_activa = 'citas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buscar Cita por ID - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--angosto">
        <div class="barra-acciones">
            <a href="citas.php" class="boton-volver">&larr; Volver a todas las citas</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Consulta Individual de Cita</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Ingresa el número identificador de la cita para consultar su información detallada.
            </p>

            <form id="form-buscar-cita" method="GET" action="cita_id.php">
                <div class="grupo-campo">
                    <label for="id" class="campo-etiqueta">ID de la cita (Ej: 1, 2, 3...) <span class="campo-obligatorio">*</span></label>
                    <input type="number" id="id" name="id" min="1" class="campo-entrada" value="<?= htmlspecialchars($id_buscado) ?>" placeholder="Ingrese el ID de la cita..." required>
                </div>
                <button type="submit" class="boton boton--ancho">Buscar Cita</button>
            </form>

            <?php if ($error): ?>
                <div class="alerta alerta--error" style="margin-top: 20px; margin-bottom: 0;"><?= $error ?></div>
            <?php endif; ?>

            <?php if ($cita): ?>
                <div class="resultado-detalle">
                    <h3 class="resultado-detalle__titulo">Detalle de la Cita #<?= (int) $cita['id_cita'] ?></h3>
                    <table class="tabla-detalle">
                        <tr>
                            <th>ID de Cita</th>
                            <td>#<?= (int) $cita['id_cita'] ?></td>
                        </tr>
                        <tr>
                            <th>Clienta</th>
                            <td>
                                <a href="clienta_id.php?id=<?= (int) $cita['id_clienta'] ?>" style="color: var(--color-primario-hover); font-weight: 600;">
                                    <?= htmlspecialchars($cita['nombre_clienta']) ?>
                                </a>
                            </td>
                        </tr>
                        <tr>
                            <th>Teléfono</th>
                            <td><?= htmlspecialchars($cita['telefono']) ?></td>
                        </tr>
                        <tr>
                            <th>Fecha</th>
                            <td><?= date('d/m/Y', strtotime($cita['fecha'])) ?></td>
                        </tr>
                        <tr>
                            <th>Horario</th>
                            <td><?= date('h:i A', strtotime($cita['hora_inicio'])) ?> - <?= date('h:i A', strtotime($cita['hora_fin'])) ?></td>
                        </tr>
                        <tr>
                            <th>Servicios</th>
                            <td><?= htmlspecialchars($cita['servicios']) ?></td>
                        </tr>
                        <tr>
                            <th>Estado</th>
                            <td>
                                <span class="insignia insignia--<?= htmlspecialchars($cita['estado']) ?>">
                                    <?= htmlspecialchars($etiquetas_estado[$cita['estado']] ?? $cita['estado']) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <th>Pago registrado</th>
                            <td class="monto-celda">
                                <?= $cita['monto'] !== null ? '$' . number_format((float) $cita['monto'], 0, ',', '.') : 'Sin pago registrado' ?>
                            </td>
                        </tr>
                    </table>

                    <?php if ($cita['estado'] === 'pendiente'): ?>
                        <div style="margin-top: 18px; text-align: center;">
                            <a href="modificar_cita.php?id=<?= (int) $cita['id_cita'] ?>" class="boton">Modificar esta cita</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <script>
        document.getElementById('form-buscar-cita').addEventListener('submit', function(e) {
            const valor = document.getElementById('id').value.trim();
            if (valor === '' || Number(valor) <= 0) {
                e.preventDefault();
                alert('Por favor ingresa un ID de cita válido mayor a cero.');
            }
        });
    </script>
</body>
</html>
