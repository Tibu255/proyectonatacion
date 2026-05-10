-- Ejecutar solo si YA tienes la base cargada y quieres actualizar/añadir usuarios de prueba.
-- Contraseña para todos: password
USE swimranks_federators;

DELETE FROM usuario WHERE email = 'nadador@swimranks.test';

INSERT INTO usuario (email, password_hash, nombre_visible, rol) VALUES
('sergio.moreno@swimranks.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sergio Moreno Pablos', 'nadador'),
('ana.garcia@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ana García López', 'nadador'),
('marcos@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marcos Suárez Ruiz', 'nadador'),
('test@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Usuario prueba genérico', 'nadador')
ON DUPLICATE KEY UPDATE nombre_visible = VALUES(nombre_visible), rol = VALUES(rol);

UPDATE usuario SET nombre_visible = 'Manuel Vega López (entrenador)' WHERE email = 'coach@swimranks.test';

UPDATE nadador n
INNER JOIN usuario u ON u.email = 'sergio.moreno@swimranks.net'
SET n.id_usuario = u.id_usuario
WHERE n.licencia_federacion = 'ES-DAW-1001';

UPDATE nadador n
INNER JOIN usuario u ON u.email = 'ana.garcia@swimranks.test'
SET n.id_usuario = u.id_usuario
WHERE n.licencia_federacion = 'ES-DAW-1002';

UPDATE nadador n
INNER JOIN usuario u ON u.email = 'marcos@swimranks.test'
SET n.id_usuario = u.id_usuario
WHERE n.licencia_federacion = 'ES-DAW-1003';
