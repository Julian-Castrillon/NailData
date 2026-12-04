<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$mensaje = "";
$tipo_mensaje = "";
$clientas = [];
$servicios = [];

// Valores para conservar en el formulario si hay error de validación
$sel_usuario = $_POST['id_usuario'] ?? '';
$sel_servicios = $_POST['servicios'] ?? [];
$sel_fecha = $_POST['fecha'] ?? date('Y-m-d');
$sel_hora_inicio = $_POST['hora_inicio'] ?? '';
$sel_hora_fin = $_POST['hora_fin'] ?? '';

try {
    $stmt_clientas = $conexion->prepare(
        "SELECT id_usuario, nombre, telefono
         FROM clientas
         WHERE estado = 'activo'
         ORDER BY nombre ASC"
    );
    $stmt_clientas->execute();
    $clientas = $stmt_clientas->fetchAll();

    $stmt_servicios = $conexion->prepare(
        "SELECT id_servicio, nombre, duracion_min
         FROM servicio
         WHERE estado = 'activo'
         ORDER BY nombre ASC"
    );
    $stmt_servicios->execute();
    $servicios = $stmt_servicios->fetchAll();
} catch (PDOException $e) {
    $mensaje = "Error al cargar las clientas y servicios activos.";
    $tipo_mensaje = "error";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = filter_var($_POST['id_usuario'] ?? '', FILTER_VALIDATE_INT);
    $servicios_seleccionados = $_POST['servicios'] ?? [];
    $fecha = trim($_POST['fecha'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '');
    $hora_fin = trim($_POST['hora_fin'] ?? '');

    if (!$id_usuario || $fecha === '' || $hora_inicio === '' || $hora_fin === '') {
        $mensaje = "Por favor completa todos los campos obligatorios.";
        $tipo_mensaje = "error";
    } elseif (!is_array($servicios_seleccionados) || empty($servicios_seleccionados)) {
        $mensaje = "Por favor selecciona al menos un servicio para la cita.";
        $tipo_mensaje = "error";
    } else {
        $hora_inicio_sql = date("H:i:s", strtotime($hora_inicio));
        $hora_fin_sql = date("H:i:s", strtotime($hora_fin));

        if ($hora_fin_sql <= $hora_inicio_sql) {
            $mensaje = "La hora de fin debe ser posterior a la hora de inicio.";
            $tipo_mensaje = "error";
        } else {
            try {
                // Verificar que la clienta exista y esté activa
                $stmt_cl_ok = $conexion->prepare("SELECT COUNT(*) FROM clientas WHERE id_usuario = :id AND estado = 'activo'");
                $stmt_cl_ok->execute([':id' => $id_usuario]);

                if ((int) $stmt_cl_ok->fetchColumn() === 0) {
                    $mensaje = "La clienta seleccionada no existe o se encuentra archivada.";
                    $tipo_mensaje = "error";
                } else {
                    // Verificar cruce de horarios
                    $sql_cruce = "SELECT COUNT(*) FROM citas
                                  WHERE fecha = :fecha
                                    AND estado IN ('pendiente', 'atendida')
                                    AND hora_inicio < :hora_fin
                                    AND hora_fin > :hora_inicio";
                    $stmt_cruce = $conexion->prepare($sql_cruce);
                    $stmt_cruce->execute([
                        ':fecha' => $fecha,
                        ':hora_inicio' => $hora_inicio_sql,
                        ':hora_fin' => $hora_fin_sql
                    ]);

                    if ((int) $stmt_cruce->fetchColumn() > 0) {
                        $mensaje = "El horario seleccionado se cruza con otra cita ya programada.";
                        $tipo_mensaje = "error";
                    } else {
                        $conexion->beginTransaction();

                        $sql_insert = "INSERT INTO citas (id_usuario, fecha, hora_inicio, hora_fin, estado)
                                       VALUES (:id_usuario, :fecha, :hora_inicio, :hora_fin, 'pendiente')";
                        $stmt_insert = $conexion->prepare($sql_insert);
                        $stmt_insert->execute([
                            ':id_usuario' => $id_usuario,
                            ':fecha' => $fecha,
                            ':hora_inicio' => $hora_inicio_sql,
                            ':hora_fin' => $hora_fin_sql
                        ]);

                        $id_cita_nueva = $conexion->lastInsertId();

                        $stmt_detalle = $conexion->prepare(
                            "INSERT INTO cita_servicio (id_cita, id_servicio) VALUES (:id_cita, :id_servicio)"
                        );
                        foreach ($servicios_seleccionados as $id_serv) {
                            $id_serv_int = filter_var($id_serv, FILTER_VALIDATE_INT);
                            if ($id_serv_int) {
                                $stmt_detalle->execute([
                                    ':id_cita' => $id_cita_nueva,
                                    ':id_servicio' => $id_serv_int
                                ]);
                            }
                        }

                        $conexion->commit();
                        $mensaje = "¡Cita #$id_cita_nueva agendada con éxito!";
                        $tipo_mensaje = "exito";

                        // Limpiar formulario tras guardar
                        $sel_usuario = '';
                        $sel_servicios = [];
                        $sel_fecha = date('Y-m-d');
                        $sel_hora_inicio = '';
                        $sel_hora_fin = '';
                    }
                }
            } catch (PDOException $e) {
                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }
                $mensaje = "Error al guardar la cita en la base de datos.";
                $tipo_mensaje = "error";
            }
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
    <title>Agendar Cita - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--angosto">
        <div class="barra-acciones">
            <a href="inicio.php" class="boton-volver">&larr; Volver al panel principal</a>
            <a href="citas.php" class="boton boton--secundario">Ver todas las citas</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Agendar Nueva Cita</h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Selecciona una clienta activa, los servicios y el horario deseado.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form id="form-agendar" method="POST" action="agendar.php">
                <div class="grupo-campo">
                    <label for="id_usuario" class="campo-etiqueta">Seleccionar Clienta <span class="campo-obligatorio">*</span></label>
                    <select id="id_usuario" name="id_usuario" class="campo-entrada" required>
                        <option value="">-- Elige una clienta --</option>
                        <?php foreach ($clientas as $c): ?>
                            <option value="<?= (int) $c['id_usuario'] ?>" <?= ((string) $sel_usuario === (string) $c['id_usuario']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre']) ?> (<?= htmlspecialchars($c['telefono']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grupo-campo">
                    <label class="campo-etiqueta">Servicios a realizar (elige uno o varios) <span class="campo-obligatorio">*</span></label>
                    <div class="lista-servicios-check">
                        <?php foreach ($servicios as $s): ?>
                            <?php $marcado = in_array((string) $s['id_servicio'], array_map('strval', $sel_servicios), true); ?>
                            <label class="item-servicio">
                                <span class="item-servicio__izq">
                                    <input type="checkbox" name="servicios[]" class="check-servicio"
                                           value="<?= (int) $s['id_servicio'] ?>"
                                           data-duracion="<?= (int) $s['duracion_min'] ?>"
                                           <?= $marcado ? 'checked' : '' ?>>
                                    <span><?= htmlspecialchars($s['nombre']) ?></span>
                                </span>
                                <span class="duracion-texto"><?= (int) $s['duracion_min'] ?> min</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grupo-campo">
                    <label for="fecha" class="campo-etiqueta">Fecha de la cita <span class="campo-obligatorio">*</span></label>
                    <input type="date" id="fecha" name="fecha" class="campo-entrada" value="<?= htmlspecialchars($sel_fecha) ?>" required>
                </div>

                <div class="fila-campos">
                    <div class="grupo-campo">
                        <label for="hora_inicio" class="campo-etiqueta">Hora de inicio <span class="campo-obligatorio">*</span></label>
                        <input type="time" id="hora_inicio" name="hora_inicio" class="campo-entrada" value="<?= htmlspecialchars($sel_hora_inicio) ?>" required>
                    </div>

                    <div class="grupo-campo">
                        <label for="hora_fin" class="campo-etiqueta">Hora de fin <span class="campo-obligatorio">*</span></label>
                        <div class="opcion-auto">
                            <input type="checkbox" id="calculo_auto" checked>
                            <label for="calculo_auto" style="cursor: pointer;">Calcular automático</label>
                        </div>
                        <input type="time" id="hora_fin" name="hora_fin" class="campo-entrada" value="<?= htmlspecialchars($sel_hora_fin) ?>" readonly required>
                    </div>
                </div>

                <button type="submit" class="boton boton--ancho">Agendar y Guardar</button>
            </form>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <script>
        const checksServicios = document.querySelectorAll('.check-servicio');
        const inputInicio = document.getElementById('hora_inicio');
        const inputFin = document.getElementById('hora_fin');
        const checkAuto = document.getElementById('calculo_auto');
        const formAgendar = document.getElementById('form-agendar');

        function calcularHoraFin() {
            if (!checkAuto.checked) return;

            let duracionTotal = 0;
            checksServicios.forEach(function(chk) {
                if (chk.checked) {
                    duracionTotal += parseInt(chk.getAttribute('data-duracion'), 10);
                }
            });

            if (duracionTotal > 0 && inputInicio.value !== "") {
                const partes = inputInicio.value.split(':').map(Number);
                const fechaCalculo = new Date();
                fechaCalculo.setHours(partes[0], partes[1] + duracionTotal, 0, 0);

                const horasFin = String(fechaCalculo.getHours()).padStart(2, '0');
                const minutosFin = String(fechaCalculo.getMinutes()).padStart(2, '0');
                inputFin.value = horasFin + ':' + minutosFin;
            } else {
                inputFin.value = "";
            }
        }

        checkAuto.addEventListener('change', function() {
            if (this.checked) {
                inputFin.setAttribute('readonly', true);
                calcularHoraFin();
            } else {
                inputFin.removeAttribute('readonly');
            }
        });

        checksServicios.forEach(function(chk) {
            chk.addEventListener('change', calcularHoraFin);
        });
        inputInicio.addEventListener('change', calcularHoraFin);

        formAgendar.addEventListener('submit', function(e) {
            let algunoMarcado = false;
            checksServicios.forEach(function(chk) {
                if (chk.checked) algunoMarcado = true;
            });

            if (!algunoMarcado) {
                e.preventDefault();
                alert('Por favor selecciona al menos un servicio para agendar la cita.');
                return;
            }

            if (inputInicio.value === '' || inputFin.value === '' || inputFin.value <= inputInicio.value) {
                e.preventDefault();
                alert('La hora de fin debe ser posterior a la hora de inicio.');
            }
        });
    </script>
</body>
</html>
