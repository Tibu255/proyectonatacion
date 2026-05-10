-- Catálogo de piscinas (nombre de instalación) y enlace desde competicion.
-- Ejecutar sobre swimranks_federators ya creada (sin tabla piscina).
USE swimranks_federators;

CREATE TABLE piscina (
  id_piscina         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre             VARCHAR(160) NOT NULL COMMENT 'Ej. Piscina Municipal de Avilés',
  ciudad             VARCHAR(80) NOT NULL DEFAULT '',
  id_tipo_piscina    TINYINT UNSIGNED NOT NULL COMMENT 'Vaso de la instalación',
  creado_en          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_piscina_nombre_ciudad (nombre, ciudad),
  CONSTRAINT fk_piscina_tipo FOREIGN KEY (id_tipo_piscina) REFERENCES tipo_piscina (id_tipo_piscina)
) ENGINE=InnoDB;

INSERT INTO piscina (nombre, ciudad, id_tipo_piscina)
SELECT 'Piscina Municipal Avilés', 'Avilés', tp.id_tipo_piscina FROM tipo_piscina tp WHERE tp.codigo = 'LC50'
UNION ALL
SELECT 'Piscina Cubierta Las Mestas', 'Gijón', tp.id_tipo_piscina FROM tipo_piscina tp WHERE tp.codigo = 'SC25';

ALTER TABLE competicion
  ADD COLUMN id_piscina SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Instalación (catálogo)' AFTER id_tipo_piscina,
  ADD CONSTRAINT fk_comp_piscina FOREIGN KEY (id_piscina) REFERENCES piscina (id_piscina) ON DELETE SET NULL;

UPDATE competicion co
INNER JOIN piscina pi
  ON pi.nombre = 'Piscina Municipal Avilés' AND pi.ciudad = 'Avilés'
SET co.id_piscina = pi.id_piscina
WHERE co.sede = 'Piscina Municipal Avilés';

-- Si sede no coincide (p. ej. otra codificación), enlazar por mismo tipo de vaso que la competición.
UPDATE competicion co
INNER JOIN piscina pi
  ON pi.id_tipo_piscina = co.id_tipo_piscina
  AND pi.id_piscina = (
    SELECT MIN(pi2.id_piscina) FROM piscina pi2 WHERE pi2.id_tipo_piscina = co.id_tipo_piscina
  )
SET co.id_piscina = pi.id_piscina
WHERE co.id_piscina IS NULL;
