-- Datos de prueba (ejecutar DESPUÉS de schema.sql). Alternativa a "php database/seed.php".
-- En phpMyAdmin: elegir la base herramientas_eest1 > pestaña SQL > pegar esto > Continuar.
USE herramientas_eest1;

INSERT IGNORE INTO usuarios (nombre, usuario, password_hash, rol, turno, horario) VALUES
('Director/a', 'director', '$2y$10$AHVu/vtM.2b6nvgDoAqywuX8WQbHPKauHbgLQnuMJ9ZH8XLYdAIiC', 'director', NULL, NULL),
('Encargado de Pañol', 'encargado', '$2y$10$BC5DKT95K89IEOvDj5yireqthGCv/RpAshgispp8CvReFRmLbTJWm', 'encargado', 'mañana', '07:30 a 12:30');

INSERT INTO herramientas (nombre, categoria, stock_total, stock_disponible) VALUES
('Martillo', 'Manuales', 10, 10),
('Destornillador Phillips', 'Manuales', 15, 15),
('Taladro', 'Eléctricas', 4, 4),
('Calibre', 'Medición', 6, 6);
-- Usuarios de prueba: director / Director123  y  encargado / Encargado123 (cambiar las claves luego)
