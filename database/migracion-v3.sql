SET NAMES utf8mb4;
-- MIGRACIÓN V2 → V3. Para quienes YA tienen la base instalada y no quieren perder los datos.
-- Solo agrega la tabla "notificaciones". Se puede ejecutar más de una vez sin problemas.
-- (Si instalás desde cero, alcanza con schema.sql: ya incluye esta tabla.)
USE herramientas_eest1;

CREATE TABLE IF NOT EXISTS notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  prestamo_id INT NOT NULL,
  cantidad INT NULL,
  tipo ENUM('retiro','devolucion','no_devuelta') NOT NULL,
  estado ENUM('enviada','fallida','pendiente') NOT NULL DEFAULT 'pendiente',
  mensaje VARCHAR(600) NOT NULL,
  detalle_error VARCHAR(255) NULL,
  intentos INT NOT NULL DEFAULT 0,
  fecha DATETIME NOT NULL,
  FOREIGN KEY (prestamo_id) REFERENCES prestamos(id),
  INDEX idx_notificaciones_estado (estado)
) ENGINE=InnoDB;

SET @existe_cantidad_notificacion = (SELECT COUNT(*) FROM information_schema.columns
  WHERE table_schema = DATABASE() AND table_name = 'notificaciones' AND column_name = 'cantidad');
SET @sql_cantidad_notificacion = IF(@existe_cantidad_notificacion = 0,
  'ALTER TABLE notificaciones ADD COLUMN cantidad INT NULL AFTER prestamo_id',
  'SELECT 1');
PREPARE sentencia_cantidad_notificacion FROM @sql_cantidad_notificacion;
EXECUTE sentencia_cantidad_notificacion;
DEALLOCATE PREPARE sentencia_cantidad_notificacion;

UPDATE notificaciones
SET cantidad = CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(mensaje, '(', -1), ' unidad', 1) AS UNSIGNED)
WHERE cantidad IS NULL AND mensaje REGEXP '[(][0-9]+ unidad(es)?[)]';

CREATE TABLE IF NOT EXISTS telegram_conversaciones (
  chat_id VARCHAR(40) PRIMARY KEY,
  tipo ENUM('retiros','devoluciones') NULL,
  filtros VARCHAR(2000) NULL,
  offset_lista INT NOT NULL DEFAULT 0,
  actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET @existe_persona = (SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE() AND table_name = 'prestamos' AND index_name = 'idx_prestamos_persona');
SET @sql_persona = IF(@existe_persona = 0,
  'ALTER TABLE prestamos ADD INDEX idx_prestamos_persona (apellido, nombre)',
  'SELECT 1');
PREPARE sentencia_persona FROM @sql_persona;
EXECUTE sentencia_persona;
DEALLOCATE PREPARE sentencia_persona;

SET @existe_tipo_curso = (SELECT COUNT(*) FROM information_schema.statistics
  WHERE table_schema = DATABASE() AND table_name = 'prestamos' AND index_name = 'idx_prestamos_tipo_curso');
SET @sql_tipo_curso = IF(@existe_tipo_curso = 0,
  'ALTER TABLE prestamos ADD INDEX idx_prestamos_tipo_curso (tipo_persona, curso)',
  'SELECT 1');
PREPARE sentencia_tipo_curso FROM @sql_tipo_curso;
EXECUTE sentencia_tipo_curso;
DEALLOCATE PREPARE sentencia_tipo_curso;
