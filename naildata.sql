-- =========================================================
-- BASE DE DATOS: NAILDATA
-- Motor: MySQL
-- =========================================================

CREATE DATABASE IF NOT EXISTS naildata
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE naildata;

SET FOREIGN_KEY_CHECKS = 0;

-- Borrar tablas si ya existen para empezar desde cero
DROP TABLE IF EXISTS pagos;
DROP TABLE IF EXISTS cita_servicio;
DROP TABLE IF EXISTS citas;
DROP TABLE IF EXISTS servicio;
DROP TABLE IF EXISTS alergia_clienta;
DROP TABLE IF EXISTS alergia;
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
    rol ENUM ('administradora', 'clienta') NOT NULL
) ENGINE=InnoDB;

-- =========================================================
-- 2. TABLA CLIENTAS
-- Guarda los datos básicos de las clientas y preferencias
-- =========================================================

CREATE TABLE clientas (
    id_clienta INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT UNIQUE NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(20) UNIQUE NOT NULL,
    preferencias TEXT,

    CONSTRAINT fk_clientas_usuario
        FOREIGN KEY (id_usuario) 
        REFERENCES usuario(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 3. TABLA SERVICIO
-- Catálogo de servicios ofrecidos y duración
-- (El precio final se registra en pagos según el diseño)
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
-- Registra las citas programadas por los usuarios
-- =========================================================

CREATE TABLE citas (
    id_cita INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    estado ENUM ('pendiente', 'atendida', 'cancelada', 'no_asistio') NOT NULL DEFAULT 'pendiente',

    CONSTRAINT fk_citas_usuario
        FOREIGN KEY (id_usuario) 
        REFERENCES usuario(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

-- =========================================================
-- 5. TABLA CITA_SERVICIO
-- Relaciona las citas con los servicios realizados (N:M)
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
-- Registra los pagos realizados por cita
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
-- INSERTAR DATOS DE PRUEBA
-- =========================================================

-- USUARIOS

INSERT INTO usuario (id_usuario, usuario, contrasena, rol) VALUES
(1,  'admin',      'admin123',   'administradora'),
(2,  '3104567821', '3104567821', 'clienta'),
(3,  '3157893345', '3157893345', 'clienta'),
(4,  '3202345567', '3202345567', 'clienta'),
(5,  '3118890012', '3118890012', 'clienta'),
(6,  '3009876543', '3009876543', 'clienta'),
(7,  '3173456789', '3173456789', 'clienta'),
(8,  '3226781234', '3226781234', 'clienta'),
(9,  '3145559090', '3145559090', 'clienta'),
(10, '3012223344', '3012223344', 'clienta'),
(11, '3189997766', '3189997766', 'clienta');

-- CLIENTAS

INSERT INTO clientas (id_usuario, nombre, telefono, preferencias) VALUES
(2,  'Valentina Ríos',  '3104567821', 'Uñas cortas y tonos nude'),
(3,  'Camila Gómez',    '3157893345', 'Diseños con flores'),
(4,  'Daniela Torres',  '3202345567', 'Acrílico largo en forma almendra'),
(5,  'Laura Mejía',     '3118890012', 'Semipermanente en colores oscuros'),
(6,  'Sofía Herrera',   '3009876543', 'Francesa clásica'),
(7,  'Mariana López',   '3173456789', 'Nail art con brillos'),
(8,  'Isabela Cano',    '3226781234', 'Colores pastel'),
(9,  'Juliana Ospina',  '3145559090', 'Uñas cuadradas con esmalte rojo'),
(10, 'Paula Vargas',    '3012223344', 'Sin preferencias definidas'),
(11, 'Andrea Salazar',  '3189997766', 'Gel natural y diseño minimalista');

-- SERVICIOS

INSERT INTO servicio (nombre, tipo, duracion_min, estado) VALUES
('Uñas Acrílicas', 'Manicure', 120, 'activo'),
('Esmaltado Semipermanente', 'Manicure', 60, 'activo'),
('Pedicure Spa Clásico', 'Pedicure', 90, 'activo'),
('Retoque de Acrílico', 'Manicure', 90, 'activo'),
('Jelly Spa Completo', 'Pedicure', 60, 'activo');

-- =========================================================
-- CONSULTAS PARA VERIFICAR LOS DATOS 
-- =========================================================

SELECT * FROM usuario;
SELECT * FROM clientas;
SELECT * FROM servicio;
SELECT * FROM citas;
SELECT * FROM cita_servicio;
SELECT * FROM pagos;