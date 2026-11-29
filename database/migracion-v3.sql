SET NAMES utf8mb4;
-- MIGRACIÓN V2 → V3. Para quienes YA tienen la base instalada y no quieren perder los datos.
-- Solo agrega la tabla "notificaciones". Se puede ejecutar más de una vez sin problemas.
-- (Si instalás desde cero, alcanza con schema.sql: ya incluye esta tabla.)
USE herramientas_eest1;

CREATE TABLE IF NOT EXISTS notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prestamo_id INT NOT NULL,
  tipo ENUM('retiro','devolucion','no_devuelta') NOT NULL,
  estado ENUM('enviada','fallida','pendiente') NOT NULL DEFAULT 'pendiente',
  mensaje VARCHAR(600) NOT NULL,
  detalle_error VARCHAR(255) NULL,
  intentos INT NOT NULL DEFAULT 0,
  fecha DATETIME NOT NULL,
  FOREIGN KEY (prestamo_id) REFERENCES prestamos(id),
  INDEX idx_notificaciones_estado (estado)
) ENGINE=InnoDB;
