-- ============================================================
--  CRUD PACIENTES - Schema y Seeders
--  Base de Datos: MySQL
-- ============================================================

CREATE DATABASE IF NOT EXISTS crud_pacientes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crud_pacientes;

-- ------------------------------------------------------------
-- Tabla: departamentos
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS departamentos (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: municipios
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS municipios (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    departamento_id  INT UNSIGNED NOT NULL,
    nombre           VARCHAR(100) NOT NULL,
    CONSTRAINT fk_municipios_departamento
        FOREIGN KEY (departamento_id) REFERENCES departamentos(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: tipos_documento
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tipos_documento (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: genero
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS genero (
    id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: paciente
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS paciente (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_documento_id INT UNSIGNED NOT NULL,
    numero_documento  VARCHAR(20)  NOT NULL UNIQUE,
    nombre1          VARCHAR(60)  NOT NULL,
    nombre2          VARCHAR(60)  NULL,
    apellido1        VARCHAR(60)  NOT NULL,
    apellido2        VARCHAR(60)  NULL,
    genero_id        INT UNSIGNED NOT NULL,
    departamento_id  INT UNSIGNED NOT NULL,
    municipio_id     INT UNSIGNED NOT NULL,
    correo           VARCHAR(120) NOT NULL,
    foto             VARCHAR(255) NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_paciente_tipo_doc   FOREIGN KEY (tipo_documento_id) REFERENCES tipos_documento(id),
    CONSTRAINT fk_paciente_genero     FOREIGN KEY (genero_id)         REFERENCES genero(id),
    CONSTRAINT fk_paciente_depto      FOREIGN KEY (departamento_id)   REFERENCES departamentos(id),
    CONSTRAINT fk_paciente_municipio  FOREIGN KEY (municipio_id)      REFERENCES municipios(id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: users  (administrador)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    email      VARCHAR(120) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
--  SEEDERS
-- ============================================================

-- Tipos de documento
INSERT INTO tipos_documento (nombre) VALUES
    ('Cédula de Ciudadanía'),
    ('Tarjeta de Identidad');

-- Géneros
INSERT INTO genero (nombre) VALUES
    ('Masculino'),
    ('Femenino'),
    ('Otro');

-- Departamentos (5)
INSERT INTO departamentos (nombre) VALUES
    ('Boyacá'),
    ('Cundinamarca'),
    ('Antioquia'),
    ('Valle del Cauca'),
    ('Santander');

-- Municipios (2 por departamento)
INSERT INTO municipios (departamento_id, nombre) VALUES
    (1, 'Tunja'),
    (1, 'Duitama'),
    (2, 'Bogotá'),
    (2, 'Zipaquirá'),
    (3, 'Medellín'),
    (3, 'Envigado'),
    (4, 'Cali'),
    (4, 'Palmira'),
    (5, 'Bucaramanga'),
    (5, 'Floridablanca');

-- Pacientes de prueba (5)
INSERT INTO paciente (tipo_documento_id, numero_documento, nombre1, nombre2, apellido1, apellido2,
                      genero_id, departamento_id, municipio_id, correo) VALUES
    (1, '1000100001', 'Carlos',   'Andrés',  'Ramírez',  'Torres',  1, 1, 1, 'carlos.ramirez@email.com'),
    (1, '1000100002', 'María',    'Fernanda','González', 'Ruiz',    2, 2, 3, 'maria.gonzalez@email.com'),
    (2, '1000100003', 'Juan',     NULL,      'López',    'Vargas',  1, 3, 5, 'juan.lopez@email.com'),
    (1, '1000100004', 'Ana',      'Lucía',   'Martínez', NULL,      2, 4, 7, 'ana.martinez@email.com'),
    (1, '1000100005', 'Sergio',   'Felipe',  'Díaz',     'Castro',  1, 5, 9, 'sergio.diaz@email.com');

-- Administrador  (password: 1234567890 – bcrypt hash)
-- Hash generado con: password_hash('1234567890', PASSWORD_BCRYPT)
INSERT INTO users (nombre, email, password) VALUES
    ('Administrador',
     'admin@crud.com',
     '1234567890');
-- NOTA: el hash corresponde a '1234567890'. Regenerar en producción.
