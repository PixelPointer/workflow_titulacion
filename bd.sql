CREATE DATABASE IF NOT EXISTS titulacion;

USE titulacion;

CREATE TABLE usuario (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    contrasena VARCHAR(20) NOT NULL,
    rol VARCHAR(20) NOT NULL
);

CREATE TABLE flujo_proceso (
    flujo VARCHAR(3),
    proceso VARCHAR(3),
    proceso_siguiente VARCHAR(3),
    tipo VARCHAR(1),
    rol VARCHAR(20),
    pantalla VARCHAR(20)
);

CREATE TABLE condicional (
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
    matricula VARCHAR(10) PRIMARY KEY UNIQUE,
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

INSERT INTO flujo_proceso (flujo, proceso, proceso_siguiente, tipo, rol, pantalla) VALUES
('f1', 'p1', 'p2', 'i', 'postulante', 'registro'),
('f1','p2','p3', 'p', 'kardex','verificacion'),
('f1','p3',NULL,'c','kardex','cumple_requisitos'),
('f1','p4','p2','p','postulante','subsanacion'),
('f1','p5','p6','p','tutor','revision'),
('f1','p6',NULL,'c','tutor','otorga_aval'),
('f1','p7','p8','p','direccion','designacion'),
('f1','p8','p9','p','tribunal','evaluacion'),
('f1','p9',NULL,'C','tribunal','aprobar_proyecto'),
('f1','p10','p8','p','postulante','correccion'),
('f1','p11',NULL,'f','direccion','aprobacion_final');

INSERT INTO condicional (flujo, proceso, si, no) VALUES
('f1','p3','p5','p4'),
('f1','p6','p7','p4'),
('f1','p9','p11','p10');

INSERT INTO usuario (nombre, apellido, correo, contrasena, rol) VALUES
('Juan', 'Perez', 'juan.perez@example.com', '12345', 'postulante'),
('Luisa', 'Fernandez', 'luisa.fernandez@example.com', '12345', 'postulante'),
('Maria', 'Gomez', 'maria.gomez@example.com', '12345', 'kardex'),
('Carlos', 'Lopez', 'carlos.lopez@example.com', '12345', 'tutor'),
('Ana', 'Martinez', 'ana.martinez@example.com', '12345', 'direccion'),
('Luis', 'Ramirez', 'luis.ramirez@example.com', '12345', 'tribunal');

INSERT INTO postulante (matricula, usuario_id, carrera) VALUES
('2021001', 1, 'informatica'),
('2021002', 2, 'estadistica');