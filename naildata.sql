-- =========================================================
-- BASE DE DATOS: NAILDATA
-- Motor: MySQL (XAMPP)
-- =========================================================

CREATE DATABASE IF NOT EXISTS naildata
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE naildata;

SET FOREIGN_KEY_CHECKS = 0;

-- Borrar tablas si ya existen para reiniciar limpiamente
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS cita_servicio;
DROP TABLE IF EXISTS citas;
DROP TABLE IF EXISTS servicio;
DROP TABLE IF EXISTS clientas;
DROP TABLE IF EXISTS usuario;

SET FOREIGN_KEY_CHECKS = 1;

-- =========================================================
-- 1. TABLA USUARIO
-- Controla el acceso al sistema (administradora o clienta)
-- =========================================================
CREATE TABLE usuario (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    usuario VARCHAR(50) UNIQUE NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    rol ENUM('administradora', 'clienta') NOT NULL
) ENGINE=InnoDB;

-- =========================================================
-- 2. TABLA CLIENTAS
-- Guarda los datos de las clientas y su estado para archivado lógico
-- =========================================================
CREATE TABLE clientas (
    id_clienta INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) UNIQUE NOT NULL,
    preferencias TEXT,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',

    CONSTRAINT fk_clientas_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 3. TABLA SERVICIO
-- Catálogo de servicios ofrecidos y duración en minutos
-- =========================================================
CREATE TABLE servicio (
    id_servicio INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(80) NOT NULL,
    tipo VARCHAR(40),
    duracion_min INT NOT NULL,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo'
) ENGINE=InnoDB;

-- =========================================================
-- 4. TABLA CITAS
-- Registra las citas programadas y su estado
-- =========================================================
CREATE TABLE citas (
    id_cita INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    estado ENUM('pendiente', 'atendida', 'cancelada', 'no_asistio') NOT NULL DEFAULT 'pendiente',

    CONSTRAINT fk_citas_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 5. TABLA CITA_SERVICIO
-- Relación N:M entre citas y servicios
-- =========================================================
CREATE TABLE cita_servicio (
    id_cita INT NOT NULL,
    id_servicio INT NOT NULL,
    PRIMARY KEY (id_cita, id_servicio),

    CONSTRAINT fk_cs_cita
        FOREIGN KEY (id_cita)
        REFERENCES citas(id_cita)
        ON UPDATE CASCADE
        ON DELETE CASCADE,

    CONSTRAINT fk_cs_servicio
        FOREIGN KEY (id_servicio)
        REFERENCES servicio(id_servicio)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 6. TABLA PAGOS
-- Registra el valor pagado al completar cada cita
-- =========================================================
CREATE TABLE pagos (
    id_pago INT PRIMARY KEY AUTO_INCREMENT,
    id_cita INT UNIQUE NOT NULL,
    id_usuario INT NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    fecha DATE NOT NULL,

    CONSTRAINT fk_pagos_cita
        FOREIGN KEY (id_cita)
        REFERENCES citas(id_cita)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_pagos_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuario(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- DATOS DE PRUEBA PARA TEST Y SUSTENTACIÓN
-- =========================================================

-- USUARIOS (Administradora + 10 Clientas con teléfono como usuario/clave)
INSERT INTO usuario (id_usuario, usuario, contrasena, rol) VALUES
(1, 'admin', 'admin123', 'administradora'),
(2, '3104567821', '3104567821', 'clienta'),
(3, '3157893345', '3157893345', 'clienta'),
(4, '3202345567', '3202345567', 'clienta'),
(5, '3118890012', '3118890012', 'clienta'),
(6, '3009876543', '3009876543', 'clienta'),
(7, '3173456789', '3173456789', 'clienta'),
(8, '3226781234', '3226781234', 'clienta'),
(9, '3145559090', '3145559090', 'clienta'),
(10, '3012223344', '3012223344', 'clienta'),
(11, '3189997766', '3189997766', 'clienta');

-- CLIENTAS
INSERT INTO clientas (id_usuario, nombre, telefono, preferencias, estado) VALUES
(2, 'Valentina Ríos', '3104567821', 'Uñas cortas y tonos nude', 'activo'),
(3, 'Camila Gómez', '3157893345', 'Diseños con flores', 'activo'),
(4, 'Daniela Torres', '3202345567', 'Acrílico largo en forma almendra', 'activo'),
(5, 'Laura Mejía', '3118890012', 'Semipermanente en colores oscuros', 'activo'),
(6, 'Sofía Herrera', '3009876543', 'Francesa clásica', 'activo'),
(7, 'Mariana López', '3173456789', 'Nail art con brillos', 'activo'),
(8, 'Isabela Cano', '3226781234', 'Colores pastel', 'activo'),
(9, 'Juliana Ospina', '3145559090', 'Uñas cuadradas con esmalte rojo', 'activo'),
(10, 'Paula Vargas', '3012223344', 'Sin preferencias definidas', 'activo'),
(11, 'Andrea Salazar', '3189997766', 'Gel natural y diseño minimalista', 'inactivo');

-- SERVICIOS
INSERT INTO servicio (nombre, tipo, duracion_min, estado) VALUES
('Uñas Acrílicas', 'Manicure', 120, 'activo'),
('Esmaltado Semipermanente', 'Manicure', 60, 'activo'),
('Pedicure Spa Clásico', 'Pedicure', 90, 'activo'),
('Retoque de Acrílico', 'Manicure', 90, 'activo'),
('Jelly Spa Completo', 'Spa', 60, 'activo');

-- CITAS DE PRUEBA (Fechas relativas a CURDATE() para ver datos el día de la sustentación)
INSERT INTO citas (id_cita, id_usuario, fecha, hora_inicio, hora_fin, estado) VALUES
(1, 2, CURDATE(), '09:00:00', '10:00:00', 'atendida'),
(2, 3, CURDATE(), '10:30:00', '12:30:00', 'pendiente'),
(3, 4, CURDATE(), '14:00:00', '16:30:00', 'pendiente'),
(4, 5, CURDATE(), '17:00:00', '18:30:00', 'pendiente'),
(5, 2, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:00:00', '11:30:00', 'atendida'),
(6, 6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '14:00:00', '16:00:00', 'cancelada'),
(7, 7, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '16:30:00', '17:30:00', 'no_asistio'),
(8, 8, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:00:00', '14:00:00', 'atendida'),
(9, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '11:00:00', '12:30:00', 'pendiente'),
(10, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '15:00:00', '16:00:00', 'cancelada');

-- SERVICIOS ASOCIADOS A CADA CITA (N:M)
INSERT INTO cita_servicio (id_cita, id_servicio) VALUES
(1, 2),
(2, 1),
(3, 4),
(3, 5),
(4, 3),
(5, 3),
(6, 1),
(7, 2),
(8, 1),
(8, 2),
(9, 4),
(10, 5);

-- PAGOS REGISTRADOS PARA LAS CITAS ATENDIDAS
INSERT INTO pagos (id_cita, id_usuario, monto, fecha) VALUES
(1, 2, 45000.00, CURDATE()),
(5, 2, 55000.00, DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(8, 8, 110000.00, DATE_SUB(CURDATE(), INTERVAL 2 DAY));
