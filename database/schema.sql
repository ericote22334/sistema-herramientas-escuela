SET NAMES utf8mb4;
-- Base de datos del Sistema de herramientas (E.E.S.T. Nº 1) — Versión 3
-- ATENCIÓN: este script BORRA y vuelve a crear las tablas. Usarlo solo para instalar o reiniciar.
CREATE DATABASE IF NOT EXISTS herramientas_eest1 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE herramientas_eest1;

DROP TABLE IF EXISTS telegram_conversaciones;
DROP TABLE IF EXISTS notificaciones;
DROP TABLE IF EXISTS devoluciones;
DROP TABLE IF EXISTS prestamos;
DROP TABLE IF EXISTS herramientas;
DROP TABLE IF EXISTS usuarios;

CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL,
  usuario VARCHAR(40) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('director','encargado') NOT NULL,
  turno ENUM('mañana','tarde','vespertino') NULL,
  hora_ingreso TIME NULL,
  hora_salida TIME NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE herramientas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  codigo VARCHAR(20) NOT NULL UNIQUE,
  nombre VARCHAR(100) NOT NULL,
  categoria VARCHAR(50) NOT NULL,
  ubicacion VARCHAR(60) NULL,
  stock_total INT NOT NULL,
  stock_minimo INT NOT NULL DEFAULT 0,
  stock_disponible INT NOT NULL,
  descripcion VARCHAR(255) NULL,
  activa TINYINT(1) NOT NULL DEFAULT 1,  -- 0 = dada de baja (se conserva el historial)
  creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CHECK (stock_disponible >= 0 AND stock_disponible <= stock_total)
) ENGINE=InnoDB;

-- Estado de las conversaciones del bot por chat
CREATE TABLE telegram_conversaciones (
  chat_id VARCHAR(40) PRIMARY KEY,
  tipo ENUM('retiros','devoluciones') NULL,
  filtros VARCHAR(2000) NULL,
  offset_lista INT NOT NULL DEFAULT 0,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Un registro por retiro
CREATE TABLE prestamos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  herramienta_id INT NOT NULL,
  cantidad INT NOT NULL,
  nombre VARCHAR(60) NOT NULL,
  apellido VARCHAR(60) NOT NULL,
  tipo_persona ENUM('alumno','profesor') NOT NULL,
  curso VARCHAR(10) NULL,               -- solo alumnos
  encargado_retiro_id INT NOT NULL,
  fecha_retiro DATETIME NOT NULL,
  FOREIGN KEY (herramienta_id) REFERENCES herramientas(id),
  FOREIGN KEY (encargado_retiro_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
CREATE INDEX idx_prestamos_fecha_retiro ON prestamos (fecha_retiro);
CREATE INDEX idx_prestamos_persona ON prestamos (apellido, nombre);
CREATE INDEX idx_prestamos_tipo_curso ON prestamos (tipo_persona, curso);

-- Un registro por devolución (puede ser parcial: un préstamo tiene muchas devoluciones)
CREATE TABLE devoluciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prestamo_id INT NOT NULL,
  cantidad INT NOT NULL,
  encargado_id INT NOT NULL,
  fecha_devolucion DATETIME NOT NULL,
  FOREIGN KEY (prestamo_id) REFERENCES prestamos(id),
  FOREIGN KEY (encargado_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
CREATE INDEX idx_devoluciones_fecha ON devoluciones (fecha_devolucion);

-- Un registro por aviso de Telegram (V3). Guarda el resultado de cada envío para poder reintentar los fallidos.
CREATE TABLE notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prestamo_id INT NOT NULL,
  cantidad INT NULL,
  tipo ENUM('retiro','devolucion','no_devuelta') NOT NULL,
  estado ENUM('enviada','fallida','pendiente') NOT NULL DEFAULT 'pendiente',
  mensaje VARCHAR(600) NOT NULL,        -- texto exacto del aviso (se reenvía igual al reintentar)
  detalle_error VARCHAR(255) NULL,      -- motivo si falló o quedó pendiente
  intentos INT NOT NULL DEFAULT 0,
  fecha DATETIME NOT NULL,
  FOREIGN KEY (prestamo_id) REFERENCES prestamos(id),
  INDEX idx_notificaciones_estado (estado)
) ENGINE=InnoDB;
