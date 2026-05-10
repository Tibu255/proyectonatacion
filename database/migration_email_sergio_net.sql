-- Cuenta demo: sergio.moreno@swimranks.net / password
-- Incluye: usuario, ficha de nadador vinculada y marcas en todas las pruebas individuales (2 temporadas).
-- Requiere catálogo mínimo (prueba, categoria ABS M, tipo_piscina SC25). Si la base está vacía, importa antes database/swimranks_natacion.sql

USE swimranks_federators;

UPDATE usuario
SET email = 'sergio.moreno@swimranks.net'
WHERE email = 'sergio.moreno@swimranks.test';

INSERT INTO usuario (email, password_hash, nombre_visible, rol, activo)
SELECT 'sergio.moreno@swimranks.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sergio Moreno Pablos', 'nadador', 1
WHERE NOT EXISTS (SELECT 1 FROM usuario u WHERE u.email = 'sergio.moreno@swimranks.net');

-- Club demo (si no existe)
INSERT INTO club (nombre, codigo_federacion, ciudad)
SELECT 'Club Natación Demo', 'ES-DEMO-001', 'Avilés'
WHERE NOT EXISTS (SELECT 1 FROM club c WHERE c.codigo_federacion = 'ES-DEMO-001');

-- Categoría ABS masculino (por si la base es mínima)
INSERT INTO categoria (codigo, nombre, sexo, edad_min, edad_max, tipo_categoria, orden)
SELECT 'ABS', 'Absoluto', 'M', 15, NULL, 'absoluto', 70
WHERE NOT EXISTS (SELECT 1 FROM categoria c WHERE c.codigo = 'ABS' AND c.sexo = 'M');

-- Piscina corta + instalación Las Mestas (si no existen)
INSERT INTO tipo_piscina (codigo, nombre, longitud_vano_m, descripcion)
SELECT 'SC25', 'Piscina corta (25 m)', 25, 'demo'
WHERE NOT EXISTS (SELECT 1 FROM tipo_piscina t WHERE t.codigo = 'SC25');

INSERT INTO piscina (nombre, ciudad, id_tipo_piscina)
SELECT 'Piscina Cubierta Las Mestas', 'Gijón', t.id_tipo_piscina
FROM tipo_piscina t
WHERE t.codigo = 'SC25'
  AND NOT EXISTS (
    SELECT 1 FROM piscina p
    WHERE p.nombre = 'Piscina Cubierta Las Mestas' AND p.ciudad = 'Gijón'
  );

-- Vincular ficha existente del SQL grande (licencia ES-DAW-1001) o crear una nueva
UPDATE nadador n
INNER JOIN usuario u ON u.email = 'sergio.moreno@swimranks.net'
SET n.id_usuario = u.id_usuario
WHERE n.licencia_federacion = 'ES-DAW-1001'
  AND (n.id_usuario IS NULL OR n.id_usuario <> u.id_usuario);

INSERT INTO nadador (id_club, id_entrenador, id_usuario, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, u.id_usuario, 'Sergio', 'Moreno', '2003-06-01', 'M', 'ES-DEMO-SERGIO-NET'
FROM usuario u
INNER JOIN club c ON c.codigo_federacion = 'ES-DEMO-001'
WHERE u.email = 'sergio.moreno@swimranks.net'
  AND NOT EXISTS (SELECT 1 FROM nadador n WHERE n.id_usuario = u.id_usuario)
LIMIT 1;

-- Temporadas
INSERT INTO temporada (nombre, fecha_inicio, fecha_fin)
SELECT '2024-2025', '2024-09-01', '2025-08-31'
WHERE NOT EXISTS (SELECT 1 FROM temporada t WHERE t.nombre = '2024-2025');

INSERT INTO temporada (nombre, fecha_inicio, fecha_fin)
SELECT '2025-2026', '2025-09-01', '2026-08-31'
WHERE NOT EXISTS (SELECT 1 FROM temporada t WHERE t.nombre = '2025-2026');

-- ========== Marcas demo (limpiar re-ejecuciones) ==========
SET FOREIGN_KEY_CHECKS = 0;

DELETE r FROM resultado r
INNER JOIN inscripcion i ON i.id_inscripcion = r.id_inscripcion
INNER JOIN competicion co ON co.id_competicion = i.id_competicion
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526');

DELETE i FROM inscripcion i
INNER JOIN competicion co ON co.id_competicion = i.id_competicion
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526');

DELETE cp FROM competicion_prueba cp
INNER JOIN competicion co ON co.id_competicion = cp.id_competicion
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526');

DELETE FROM competicion WHERE nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526');

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO competicion (id_temporada, id_plantilla, nombre, fecha_inicio, fecha_fin, id_tipo_piscina, id_piscina, sede, id_club_organizador, estado)
SELECT t.id_temporada, NULL, 'CTRL Demo Sergio 2425', '2025-02-15', '2025-02-16', tp.id_tipo_piscina, pi.id_piscina, NULL, c.id_club, 'finalizada'
FROM temporada t
CROSS JOIN tipo_piscina tp
INNER JOIN piscina pi ON pi.id_tipo_piscina = tp.id_tipo_piscina AND pi.nombre = 'Piscina Cubierta Las Mestas' AND pi.ciudad = 'Gijón'
CROSS JOIN club c
WHERE t.nombre = '2024-2025' AND tp.codigo = 'SC25' AND c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

INSERT INTO competicion (id_temporada, id_plantilla, nombre, fecha_inicio, fecha_fin, id_tipo_piscina, id_piscina, sede, id_club_organizador, estado)
SELECT t.id_temporada, NULL, 'CTRL Demo Sergio 2526', '2026-01-18', '2026-01-19', tp.id_tipo_piscina, pi.id_piscina, NULL, c.id_club, 'finalizada'
FROM temporada t
CROSS JOIN tipo_piscina tp
INNER JOIN piscina pi ON pi.id_tipo_piscina = tp.id_tipo_piscina AND pi.nombre = 'Piscina Cubierta Las Mestas' AND pi.ciudad = 'Gijón'
CROSS JOIN club c
WHERE t.nombre = '2025-2026' AND tp.codigo = 'SC25' AND c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

INSERT INTO competicion_prueba (id_competicion, id_prueba, dia_evento, sesion, orden_calendario)
SELECT co.id_competicion, p.id_prueba, co.fecha_inicio, 'Mañana', p.orden_listado
FROM competicion co
CROSS JOIN prueba p
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526') AND p.es_relevo = 0;

INSERT INTO inscripcion (id_competicion, id_prueba, id_nadador, id_categoria, estado)
SELECT co.id_competicion, p.id_prueba, n.id_nadador, cat.id_categoria, 'confirmada'
FROM competicion co
CROSS JOIN prueba p
INNER JOIN usuario u ON u.email = 'sergio.moreno@swimranks.net'
INNER JOIN nadador n ON n.id_usuario = u.id_usuario
INNER JOIN categoria cat ON cat.codigo = 'ABS' AND cat.sexo = 'M'
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526') AND p.es_relevo = 0;

INSERT INTO resultado (id_inscripcion, tiempo_centesimas, puesto, validado_federacion)
SELECT i.id_inscripcion,
  CASE co.nombre
    WHEN 'CTRL Demo Sergio 2526' THEN
      CASE p.codigo_oficial
        WHEN '50_LIB' THEN 2620
        WHEN '100_LIB' THEN 5480
        WHEN '200_LIB' THEN 11840
        WHEN '400_LIB' THEN 26620
        WHEN '800_LIB' THEN 54680
        WHEN '1500_LIB' THEN 102450
        WHEN '50_ESP' THEN 2890
        WHEN '100_ESP' THEN 6220
        WHEN '200_ESP' THEN 13280
        WHEN '50_BRA' THEN 3010
        WHEN '100_BRA' THEN 6450
        WHEN '200_BRA' THEN 13920
        WHEN '50_MAR' THEN 2765
        WHEN '100_MAR' THEN 6010
        WHEN '200_MAR' THEN 12890
        WHEN '100_EST' THEN 6120
        WHEN '200_EST' THEN 12950
        WHEN '400_EST' THEN 27680
        ELSE 99999
      END
    WHEN 'CTRL Demo Sergio 2425' THEN
      CASE p.codigo_oficial
        WHEN '50_LIB' THEN 2750
        WHEN '100_LIB' THEN 5650
        WHEN '200_LIB' THEN 12180
        WHEN '400_LIB' THEN 27350
        WHEN '800_LIB' THEN 56200
        WHEN '1500_LIB' THEN 105200
        WHEN '50_ESP' THEN 3020
        WHEN '100_ESP' THEN 6380
        WHEN '200_ESP' THEN 13620
        WHEN '50_BRA' THEN 3150
        WHEN '100_BRA' THEN 6620
        WHEN '200_BRA' THEN 14210
        WHEN '50_MAR' THEN 2880
        WHEN '100_MAR' THEN 6180
        WHEN '200_MAR' THEN 13180
        WHEN '100_EST' THEN 6280
        WHEN '200_EST' THEN 13290
        WHEN '400_EST' THEN 28350
        ELSE 99999
      END
  END,
  1,
  1
FROM inscripcion i
INNER JOIN competicion co ON co.id_competicion = i.id_competicion
INNER JOIN prueba p ON p.id_prueba = i.id_prueba
INNER JOIN nadador n ON n.id_nadador = i.id_nadador
INNER JOIN usuario u ON u.id_usuario = n.id_usuario AND u.email = 'sergio.moreno@swimranks.net'
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526');
