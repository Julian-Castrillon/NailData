<?php
$nombre_barra = $nombre_mostrar ?? ($_SESSION['usuario'] ?? '');
$rol_barra = $_SESSION['rol'] ?? '';
$seccion_actual = $seccion_activa ?? '';
?>
<header class="encabezado">
    <div class="encabezado__izquierda">
        <a href="inicio.php" class="marca">
            <img src="img/logo.svg" alt="Logo NailData" class="marca__logo">
            <span class="marca__titulo">NailData</span>
        </a>

        <?php if ($rol_barra === 'administradora'): ?>
            <nav class="menu-nav" aria-label="Menú principal">
                <div class="desplegable">
                    <button type="button" class="desplegable__boton <?= $seccion_actual === 'citas' ? 'desplegable__boton--activo' : '' ?>">
                        Citas &#9662;
                    </button>
                    <div class="desplegable__contenido">
                        <a href="inicio.php" class="desplegable__enlace">Agenda del día</a>
                        <a href="citas.php" class="desplegable__enlace">Todas las citas</a>
                        <a href="cita_id.php" class="desplegable__enlace">Buscar cita por ID</a>
                        <a href="agendar.php" class="desplegable__enlace">Agendar cita</a>
                    </div>
                </div>

                <div class="desplegable">
                    <button type="button" class="desplegable__boton <?= $seccion_actual === 'clientas' ? 'desplegable__boton--activo' : '' ?>">
                        Clientas &#9662;
                    </button>
                    <div class="desplegable__contenido">
                        <a href="clientas.php" class="desplegable__enlace">Todas las clientas</a>
                        <a href="clienta_id.php" class="desplegable__enlace">Buscar clienta por ID</a>
                        <a href="agregar_clienta.php" class="desplegable__enlace">Agregar clienta</a>
                    </div>
                </div>

                <div class="desplegable">
                    <button type="button" class="desplegable__boton <?= $seccion_actual === 'servicios' ? 'desplegable__boton--activo' : '' ?>">
                        Servicios &#9662;
                    </button>
                    <div class="desplegable__contenido">
                        <a href="servicios.php" class="desplegable__enlace">Gestionar servicios</a>
                        <a href="agregar_servicio.php" class="desplegable__enlace">Agregar servicio</a>
                    </div>
                </div>

                <div class="desplegable">
                    <button type="button" class="desplegable__boton <?= $seccion_actual === 'contabilidad' ? 'desplegable__boton--activo' : '' ?>">
                        Contabilidad &#9662;
                    </button>
                    <div class="desplegable__contenido">
                        <a href="contabilidad_dia.php" class="desplegable__enlace">Ingresos por día</a>
                        <a href="contabilidad_mes.php" class="desplegable__enlace">Ingresos por mes</a>
                    </div>
                </div>
            </nav>
        <?php endif; ?>
    </div>

    <div class="encabezado__usuario">
        <span class="etiqueta-rol"><?= $rol_barra === 'administradora' ? 'Administradora' : 'Clienta' ?></span>
        <span>Hola, <strong><?= htmlspecialchars($nombre_barra, ENT_QUOTES, "UTF-8") ?></strong></span>
        <a href="cerrar_sesion.php" class="boton-salir">Cerrar sesión</a>
    </div>
</header>
