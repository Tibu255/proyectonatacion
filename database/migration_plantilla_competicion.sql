-- Catálogo plantilla_competicion y enlace id_plantilla en competicion.
USE swimranks_federators;

CREATE TABLE plantilla_competicion (
  id_plantilla         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre               VARCHAR(200) NOT NULL COMMENT 'Nombre habitual del torneo / mítin',
  id_temporada         TINYINT UNSIGNED DEFAULT NULL COMMENT 'Temporada de referencia (opcional)',
  id_club_organizador  SMALLINT UNSIGNED DEFAULT NULL,
  id_tipo_piscina      TINYINT UNSIGNED NOT NULL,
  id_piscina           SMALLINT UNSIGNED DEFAULT NULL,
  notas                VARCHAR(500) DEFAULT NULL,
  creado_en            TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_plantilla_nombre (nombre),
  CONSTRAINT fk_plant_temp FOREIGN KEY (id_temporada) REFERENCES temporada (id_temporada) ON DELETE SET NULL,
  CONSTRAINT fk_plant_club FOREIGN KEY (id_club_organizador) REFERENCES club (id_club) ON DELETE SET NULL,
  CONSTRAINT fk_plant_tpiscina FOREIGN KEY (id_tipo_piscina) REFERENCES tipo_piscina (id_tipo_piscina),
  CONSTRAINT fk_plant_piscina FOREIGN KEY (id_piscina) REFERENCES piscina (id_piscina) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO plantilla_competicion (nombre, id_temporada, id_club_organizador, id_tipo_piscina, id_piscina, notas)
SELECT 'Trofeo SwimRanks (demo)', t.id_temporada, c.id_club, tp.id_tipo_piscina, pi.id_piscina, 'Plantilla ejemplo trofeo anual en piscina larga.'
FROM temporada t
CROSS JOIN club c
CROSS JOIN tipo_piscina tp
INNER JOIN piscina pi ON pi.id_tipo_piscina = tp.id_tipo_piscina AND pi.nombre = 'Piscina Municipal Avilés' AND pi.ciudad = 'Avilés'
WHERE t.nombre = '2025-2026' AND c.codigo_federacion = 'ES-DEMO-001' AND tp.codigo = 'LC50'
LIMIT 1;

INSERT INTO plantilla_competicion (nombre, id_club_organizador, id_tipo_piscina, id_piscina, notas)
SELECT 'Copa piscina corta Gijón', c.id_club, tp.id_tipo_piscina, pi.id_piscina, 'Encuentro habitual 25 m.'
FROM club c
CROSS JOIN tipo_piscina tp
INNER JOIN piscina pi ON pi.id_tipo_piscina = tp.id_tipo_piscina AND pi.nombre = 'Piscina Cubierta Las Mestas' AND pi.ciudad = 'Gijón'
WHERE c.codigo_federacion = 'ES-DEMO-001' AND tp.codigo = 'SC25'
LIMIT 1;

ALTER TABLE competicion
  ADD COLUMN id_plantilla SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Plantilla de la que procede (si aplica)' AFTER id_temporada,
  ADD CONSTRAINT fk_comp_plantilla FOREIGN KEY (id_plantilla) REFERENCES plantilla_competicion (id_plantilla) ON DELETE SET NULL;

UPDATE competicion co
INNER JOIN plantilla_competicion pl ON pl.nombre = 'Trofeo SwimRanks (demo)'
SET co.id_plantilla = pl.id_plantilla
WHERE co.nombre LIKE 'Trofeo Demo SwimRanks%';
