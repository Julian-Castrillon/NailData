<?php
require_once 'includes/verificar_admin.php';
require_once 'conexion.php';

$id_cita = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if (!$id_cita) {
    header("Location: citas.php");
    exit;
}

$mensaje = "";
$tipo_mensaje = "";
$cita_actual = null;
$servicios_actuales = [];
$solo_lectura = false;

// Cargar cita actual
try {
    $stmt_c = $conexion->prepare("SELECT id_cita, id_usuario, fecha, hora_inicio, hora_fin, estado FROM citas WHERE id_cita = :id");
    $stmt_c->execute([':id' => $id_cita]);
    $cita_actual = $stmt_c->fetch();

    if (!$cita_actual) {
        header("Location: citas.php");
        exit;
    }

    if ($cita_actual['estado'] !== 'pendiente') {
        $solo_lectura = true;
        $mensaje = "Solo se pueden modificar citas que estén en estado pendiente.";
        $tipo_mensaje = "error";
    }

    $stmt_cs = $conexion->prepare("SELECT id_servicio FROM cita_servicio WHERE id_cita = :id");
    $stmt_cs->execute([':id' => $id_cita]);
    $servicios_actuales = array_map('intval', $stmt_cs->fetchAll(PDO::FETCH_COLUMN));
} catch (PDOException $e) {
    $mensaje = "Error al cargar los datos de la cita.";
    $tipo_mensaje = "error";
}

// Procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$solo_lectura) {
    $id_usuario = filter_var($_POST['id_usuario'] ?? '', FILTER_VALIDATE_INT);
    $servicios_seleccionados = $_POST['servicios'] ?? [];
    $fecha = trim($_POST['fecha'] ?? '');
    $hora_inicio = trim($_POST['hora_inicio'] ?? '');
    $hora_fin = trim($_POST['hora_fin'] ?? '');

    if (!$id_usuario || $fecha === '' || $hora_inicio === '' || $hora_fin === '') {
        $mensaje = "Por favor completa todos los campos obligatorios.";
        $tipo_mensaje = "error";
    } elseif (!is_array($servicios_seleccionados) || empty($servicios_seleccionados)) {
        $mensaje = "Debes seleccionar al menos un servicio.";
        $tipo_mensaje = "error";
    } else {
        $hora_inicio_sql = date("H:i:s", strtotime($hora_inicio));
        $hora_fin_sql = date("H:i:s", strtotime($hora_fin));

        if ($hora_fin_sql <= $hora_inicio_sql) {
            $mensaje = "La hora de fin debe ser posterior a la hora de inicio.";
            $tipo_mensaje = "error";
        } else {
            try {
                // Validar cruce excluyendo la cita que se está editando
                $sql_cruce = "SELECT COUNT(*) FROM citas
                              WHERE fecha = :fecha
                                AND id_cita != :id_cita
                                AND estado IN ('pendiente', 'atendida')
                                AND hora_inicio < :hora_fin
                                AND hora_fin > :hora_inicio";
                $stmt_cruce = $conexion->prepare($sql_cruce);
                $stmt_cruce->execute([
                    ':fecha' => $fecha,
                    ':id_cita' => $id_cita,
                    ':hora_inicio' => $hora_inicio_sql,
                    ':hora_fin' => $hora_fin_sql
                ]);

                if ((int) $stmt_cruce->fetchColumn() > 0) {
                    $mensaje = "El nuevo horario se cruza con otra cita ya registrada.";
                    $tipo_mensaje = "error";
                } else {
                    $conexion->beginTransaction();

                    $stmt_upd = $conexion->prepare(
                        "UPDATE citas
                         SET id_usuario = :id_usuario, fecha = :fecha, hora_inicio = :hora_inicio, hora_fin = :hora_fin
                         WHERE id_cita = :id_cita"
                    );
                    $stmt_upd->execute([
                        ':id_usuario' => $id_usuario,
                        ':fecha' => $fecha,
                        ':hora_inicio' => $hora_inicio_sql,
                        ':hora_fin' => $hora_fin_sql,
                        ':id_cita' => $id_cita
                    ]);

                    $stmt_del = $conexion->prepare("DELETE FROM cita_servicio WHERE id_cita = :id_cita");
                    $stmt_del->execute([':id_cita' => $id_cita]);

                    $stmt_ins = $conexion->prepare("INSERT INTO cita_servicio (id_cita, id_servicio) VALUES (:id_cita, :id_servicio)");
                    $nuevos_servs = [];
                    foreach ($servicios_seleccionados as $id_serv) {
                        $id_serv_int = filter_var($id_serv, FILTER_VALIDATE_INT);
                        if ($id_serv_int) {
                            $stmt_ins->execute([
                                ':id_cita' => $id_cita,
                                ':id_servicio' => $id_serv_int
                            ]);
                            $nuevos_servs[] = $id_serv_int;
                        }
                    }

                    $conexion->commit();

                    // Refrescar valores en memoria
                    $cita_actual['id_usuario'] = $id_usuario;
                    $cita_actual['fecha'] = $fecha;
                    $cita_actual['hora_inicio'] = $hora_inicio_sql;
                    $cita_actual['hora_fin'] = $hora_fin_sql;
                    $servicios_actuales = $nuevos_servs;

                    $mensaje = "Cita #$id_cita actualizada correctamente.";
                    $tipo_mensaje = "exito";
                }
            } catch (PDOException $e) {
                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }
                $mensaje = "Error al guardar los cambios de la cita.";
                $tipo_mensaje = "error";
            }
        }
    }
}

// Cargar clientas activas + la actual, y servicios activos + los actuales
$clientas = [];
$servicios = [];
try {
    $stmt_cl = $conexion->prepare(
        "SELECT id_usuario, nombre, telefono
         FROM clientas
         WHERE estado = 'activo' OR id_usuario = :actual
         ORDER BY nombre ASC"
    );
    $stmt_cl->execute([':actual' => $cita_actual['id_usuario']]);
    $clientas = $stmt_cl->fetchAll();

    $stmt_sv = $conexion->prepare(
        "SELECT DISTINCT s.id_servicio, s.nombre, s.duracion_min
         FROM servicio s
         LEFT JOIN cita_servicio cs ON s.id_servicio = cs.id_servicio AND cs.id_cita = :id_cita
         WHERE s.estado = 'activo' OR cs.id_cita IS NOT NULL
         ORDER BY s.nombre ASC"
    );
    $stmt_sv->execute([':id_cita' => $id_cita]);
    $servicios = $stmt_sv->fetchAll();
} catch (PDOException $e) {
    $mensaje = "Error al cargar los catálogos.";
    $tipo_mensaje = "error";
}

$seccion_activa = 'citas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modificar Cita - NailData</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body class="pagina-sistema">

    <?php require 'includes/encabezado.php'; ?>

    <main class="contenedor contenedor--angosto">
        <div class="barra-acciones">
            <a href="inicio.php?fecha=<?= urlencode($cita_actual['fecha']) ?>" class="boton-volver">&larr; Volver a la agenda</a>
            <a href="citas.php" class="boton boton--secundario">Todas las citas</a>
        </div>

        <section class="tarjeta">
            <h2 class="tarjeta__titulo tarjeta__titulo--centro">Modificar Cita #<?= (int) $cita_actual['id_cita'] ?></h2>
            <p class="tarjeta__descripcion tarjeta__descripcion--centro">
                Actualiza la clienta, los servicios o el horario de la cita pendiente.
            </p>

            <?php if ($mensaje): ?>
                <div class="alerta alerta--<?= $tipo_mensaje ?>"><?= htmlspecialchars($mensaje) ?></div>
            <?php endif; ?>

            <form id="form-modificar-cita" method="POST" action="modificar_cita.php?id=<?= (int) $cita_actual['id_cita'] ?>">
                <div class="grupo-campo">
                    <label for="id_usuario" class="campo-etiqueta">Clienta <span class="campo-obligatorio">*</span></label>
                    <select id="id_usuario" name="id_usuario" class="campo-entrada" <?= $solo_lectura ? 'disabled' : '' ?> required>
                        <option value="">-- Elige una clienta --</option>
                        <?php foreach ($clientas as $c): ?>
                            <option value="<?= (int) $c['id_usuario'] ?>" <?= ((int) $cita_actual['id_usuario'] === (int) $c['id_usuario']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre']) ?> (<?= htmlspecialchars($c['telefono']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grupo-campo">
                    <label class="campo-etiqueta">Servicios a realizar <span class="campo-obligatorio">*</span></label>
                    <div class="lista-servicios-check">
                        <?php foreach ($servicios as $s): ?>
                            <?php $marcado = in_array((int) $s['id_servicio'], $servicios_actuales, true); ?>
                            <label class="item-servicio">
                                <span class="item-servicio__izq">
                                    <input type="checkbox" name="servicios[]" class="check-servicio"
                                           value="<?= (int) $s['id_servicio'] ?>"
                                           data-duracion="<?= (int) $s['duracion_min'] ?>"
                                           <?= $marcado ? 'checked' : '' ?>
                                           <?= $solo_lectura ? 'disabled' : '' ?>>
                                    <span><?= htmlspecialchars($s['nombre']) ?></span>
                                </span>
                                <span class="duracion-texto"><?= (int) $s['duracion_min'] ?> min</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="grupo-campo">
                    <label for="fecha" class="campo-etiqueta">Fecha <span class="campo-obligatorio">*</span></label>
                    <input type="date" id="fecha" name="fecha" class="campo-entrada"
                           value="<?= htmlspecialchars($cita_actual['fecha']) ?>"
                           <?= $solo_lectura ? 'disabled' : '' ?> required>
                </div>

                <div class="fila-campos">
                    <div class="grupo-campo">
                        <label for="hora_inicio" class="campo-etiqueta">Hora de inicio <span class="campo-obligatorio">*</span></label>
                        <input type="time" id="hora_inicio" name="hora_inicio" class="campo-entrada"
                               value="<?= htmlspecialchars(substr($cita_actual['hora_inicio'], 0, 5)) ?>"
                               <?= $solo_lectura ? 'disabled' : '' ?> required>
                    </div>

                    <div class="grupo-campo">
                        <label for="hora_fin" class="campo-etiqueta">Hora de fin <span class="campo-obligatorio">*</span></label>
                        <div class="opcion-auto">
                            <input type="checkbox" id="calculo_auto" checked <?= $solo_lectura ? 'disabled' : '' ?>>
                            <label for="calculo_auto" style="cursor: pointer;">Calcular automático</label>
                        </div>
                        <input type="time" id="hora_fin" name="hora_fin" class="campo-entrada"
                               value="<?= htmlspecialchars(substr($cita_actual['hora_fin'], 0, 5)) ?>"
                               <?= $solo_lectura ? 'disabled' : 'readonly' ?> required>
                    </div>
                </div>

                <?php if (!$solo_lectura): ?>
                    <button type="submit" class="boton boton--ancho">Guardar Cambios</button>
                <?php endif; ?>
            </form>
        </section>
    </main>

    <footer class="pie-pagina">Sistema de gestión para estudios de uñas | NailData &copy; 2026</footer>

    <?php if (!$solo_lectura): ?>
    <script>
        const checksServicios = document.querySelectorAll('.check-servicio');
        const inputInicio = document.getElementById('hora_inicio');
        const inputFin = document.getElementById('hora_fin');
        const checkAuto = document.getElementById('calculo_auto');
        const formModificar = document.getElementById('form-modificar-cita');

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

        formModificar.addEventListener('submit', function(e) {
            let algunoMarcado = false;
            checksServicios.forEach(function(chk) {
                if (chk.checked) algunoMarcado = true;
            });

            if (!algunoMarcado) {
                e.preventDefault();
                alert('Por favor selecciona al menos un servicio.');
                return;
            }

            if (inputInicio.value === '' || inputFin.value === '' || inputFin.value <= inputInicio.value) {
                e.preventDefault();
                alert('La hora de fin debe ser posterior a la hora de inicio.');
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>
