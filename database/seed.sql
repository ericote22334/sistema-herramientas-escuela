SET NAMES utf8mb4;
-- Datos de prueba (ejecutar DESPUÉS de schema.sql). Cargar UNA sola vez.
-- Usuarios: director / Director123 · mlopez, cmendez, dsuarez / Encargado123 (cambiar las claves luego)
USE herramientas_eest1;

INSERT INTO usuarios (nombre, usuario, password_hash, rol, turno, hora_ingreso, hora_salida) VALUES
('Laura Fernández', 'director', '$2y$10$NfGqkhdmmBFLkh5KM0xAp.Cfzb4OAlpXKw.oj3hLVKPZ6zl8SwFL2', 'director', NULL, NULL, NULL),
('Martín López', 'mlopez', '$2y$10$QEhoWP1cYZWQGkMpQ4PS0enbR/X8c3VWOO11jds5zIt2uvk22IiAa', 'encargado', 'mañana', '07:30', '12:30'),
('Carla Méndez', 'cmendez', '$2y$10$QEhoWP1cYZWQGkMpQ4PS0enbR/X8c3VWOO11jds5zIt2uvk22IiAa', 'encargado', 'tarde', '12:30', '17:30'),
('Diego Suárez', 'dsuarez', '$2y$10$QEhoWP1cYZWQGkMpQ4PS0enbR/X8c3VWOO11jds5zIt2uvk22IiAa', 'encargado', 'vespertino', '17:30', '22:00');

INSERT INTO herramientas (codigo, nombre, categoria, ubicacion, stock_total, stock_minimo, stock_disponible, descripcion) VALUES
('HER-001', 'Martillo de uña', 'Manuales', 'Estante A · Nivel 2', 24, 5, 24, 'Martillo de uña de 500 g con mango de fibra.'),
('HER-002', 'Taladro percutor', 'Eléctricas', 'Estante B · Nivel 1', 6, 2, 6, NULL),
('HER-003', 'Destornillador Phillips', 'Manuales', 'Estante A · Nivel 1', 30, 5, 30, NULL),
('HER-004', 'Alicate universal', 'Manuales', 'Estante A · Nivel 3', 12, 3, 12, NULL),
('HER-005', 'Amoladora angular', 'Eléctricas', 'Estante B · Nivel 2', 5, 2, 5, NULL),
('HER-006', 'Llave ajustable', 'Manuales', 'Estante A · Nivel 3', 16, 4, 16, NULL),
('HER-007', 'Calibre', 'Medición', 'Armario C', 6, 2, 6, NULL);
