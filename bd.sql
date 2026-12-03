CREATE DATABASE IF NOT EXISTS titulacion;

USE titulacion;

CREATE TABLE rol (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(20) NOT NULL UNIQUE
);

CREATE TABLE usuario (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    contrasena VARCHAR(20) NOT NULL,
    rol_id INT,
    FOREIGN KEY (rol_id) REFERENCES rol(id)
);

CREATE TABLE flujo_proceso (
    id INT PRIMARY KEY AUTO_INCREMENT,
    flujo VARCHAR(3),
    proceso VARCHAR(3),
    proceso_siguiente VARCHAR(3),
    tipo VARCHAR(1),
    rol_id INT,
    pantalla VARCHAR(20),
    FOREIGN KEY (rol_id) REFERENCES rol(id)
);

CREATE TABLE condicional (
    id INT PRIMARY KEY AUTO_INCREMENT,
    flujo VARCHAR(3),
    proceso VARCHAR(3),
    si VARCHAR(3),
    no VARCHAR(3)   
);

CREATE TABLE historial (
    id INT PRIMARY KEY AUTO_INCREMENT,
    flujo VARCHAR(3),
    proceso VARCHAR(3),
    usuario_id INT,
    fecha_ini DATETIME,
    fecha_fin DATETIME,
    FOREIGN KEY (usuario_id) REFERENCES usuario(id)
);

CREATE TABLE postulante (
    matricula VARCHAR(10) PRIMARY KEY,
    usuario_id INT,
    carrera VARCHAR(100),
    FOREIGN KEY (usuario_id) REFERENCES usuario(id)
);

CREATE TABLE proyecto (
    id_proyecto INT PRIMARY KEY AUTO_INCREMENT,
    nro_tramite INT NOT NULL UNIQUE,
    id_postulante VARCHAR(10),
    tutor VARCHAR(100),
    titulo VARCHAR(200),
    modalidad ENUM('TESIS', 'PROYECTO', 'TRABAJO DIRIGIDO') NOT NULL,
    FOREIGN KEY (id_postulante) REFERENCES postulante(matricula)
);

INSERT INTO rol (nombre) VALUES
('postulante'),
('kardex'),
('tutor'),
('direccion'),
('tribunal');

INSERT INTO flujo_proceso (flujo, proceso, proceso_siguiente, tipo, rol_id, pantalla) VALUES
('f1','p1', 'p2', 'i', 1, 'registro'),
('f1','p2','p3', 'p', 2,'verificacion'),
('f1','p3', ' ','c',2,'cumple_requisitos'),
('f1','p4','p2','p',1,'subsanacion'),
('f1','p5','p6','p',3,'revision'),
('f1','p6', ' ','c',3,'otorga_aval'),
('f1','p7','p8','p',4,'designacion'),
('f1','p8','p9','p',5,'evaluacion'),
('f1','p9', ' ','C',5,'aprobar_proyecto'),
('f1','p10','p8','p',1,'correccion'),
('f1','p11', ' ','f',4,'aprobacion_final');

INSERT INTO condicional (flujo, proceso, si, no) VALUES
('f1','p3','p5','p4'),
('f1','p6','p7','p4'),
('f1','p9','p11','p10');

INSERT INTO usuario (nombre, apellido, correo, contrasena, rol_id) VALUES
('Juan', 'Perez', 'juan.perez@example.com', '12345', 1),
('Luisa', 'Fernandez', 'luisa.fernandez@example.com', '12345', 1),
('Maria', 'Gomez', 'maria.gomez@example.com', '12345', 2),
('Carlos', 'Lopez', 'carlos.lopez@example.com', '12345', 3),
('Ana', 'Martinez', 'ana.martinez@example.com', '12345', 4),
('Luis', 'Ramirez', 'luis.ramirez@example.com', '12345', 5);

INSERT INTO postulante (matricula, usuario_id, carrera) VALUES
('2021001', 1, 'informatica'),
('2021002', 2, 'estadistica');

-- Borradores de las pantallas de proceso (datos al retroceder con "Anterior")
CREATE TABLE IF NOT EXISTS proceso_datos (
    nro_tramite INT NOT NULL,
    flujo VARCHAR(3) NOT NULL,
    proceso VARCHAR(3) NOT NULL,
    datos TEXT NOT NULL,
    fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (nro_tramite, flujo, proceso)
);