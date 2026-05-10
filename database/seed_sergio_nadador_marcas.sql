-- =============================================================================
-- Usuario demo «Sergio» (nadador) con marcas en TODAS las pruebas individuales
-- en 2025-2026 y marcas distintas (más lentas) en 2024-2025.
-- Contraseña: password (mismo hash bcrypt que el resto de demos)
-- Email: sergio.nadador@swimranks.test
-- Ejecutar sobre la base swimranks_federators (tras swimranks_natacion.sql).
-- Para la cuenta sergio.moreno@swimranks.net usa en su lugar migration_email_sergio_net.sql
-- =============================================================================

SET NAMES utf8mb4;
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

DELETE n FROM nadador n
INNER JOIN usuario u ON u.id_usuario = n.id_usuario
WHERE u.email = 'sergio.nadador@swimranks.test';

DELETE FROM usuario WHERE email = 'sergio.nadador@swimranks.test';

SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO temporada (nombre, fecha_inicio, fecha_fin)
SELECT '2024-2025', '2024-09-01', '2025-08-31'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM temporada t WHERE t.nombre = '2024-2025');

INSERT INTO usuario (email, password_hash, nombre_visible, rol, activo) VALUES
('sergio.nadador@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sergio Nadador', 'nadador', 1);

INSERT INTO nadador (id_club, id_entrenador, id_usuario, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, u.id_usuario, 'Sergio', 'Nadador Demo', '2003-06-01', 'M', 'ES-DEMO-SERGIO-ALL'
FROM club c
CROSS JOIN usuario u
WHERE c.codigo_federacion = 'ES-DEMO-001' AND u.email = 'sergio.nadador@swimranks.test'
LIMIT 1;

-- Piscina corta: todas las pruebas individuales (incl. 100 m estilos)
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
INNER JOIN nadador n ON n.licencia_federacion = 'ES-DEMO-SERGIO-ALL'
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
INNER JOIN nadador n ON n.id_nadador = i.id_nadador AND n.licencia_federacion = 'ES-DEMO-SERGIO-ALL'
WHERE co.nombre IN ('CTRL Demo Sergio 2425', 'CTRL Demo Sergio 2526');
