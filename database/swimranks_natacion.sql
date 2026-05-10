-- =============================================================================
-- SwimRanksFederators — Esquema base de datos natación en piscina
-- MySQL 8+ · utf8mb4
-- Incluye: tipos de piscina (25 m / 50 m), estilos, pruebas oficiales,
--          categorías por edad (referencia RFEN), datos semilla.
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS swimranks_federators;
CREATE DATABASE swimranks_federators
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE swimranks_federators;

-- -----------------------------------------------------------------------------
-- Tipos de piscina (vanos)
-- -----------------------------------------------------------------------------
CREATE TABLE tipo_piscina (
  id_tipo_piscina TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo            VARCHAR(10) NOT NULL COMMENT 'SC25 = piscina corta, LC50 = olímpica',
  nombre            VARCHAR(80) NOT NULL,
  longitud_vano_m   DECIMAL(4,1) NOT NULL COMMENT '25 o 50',
  descripcion       VARCHAR(255) DEFAULT NULL,
  UNIQUE KEY uk_tipo_piscina_codigo (codigo)
) ENGINE=InnoDB;

INSERT INTO tipo_piscina (codigo, nombre, longitud_vano_m, descripcion) VALUES
('SC25', 'Piscina corta (25 m)', 25, 'Récords y rankings en piscina de 25 metros'),
('LC50', 'Piscina larga / olímpica (50 m)', 50, 'Récords y rankings en piscina de 50 metros');

-- -----------------------------------------------------------------------------
-- Estilos de natación
-- -----------------------------------------------------------------------------
CREATE TABLE estilo (
  id_estilo TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo    VARCHAR(20) NOT NULL,
  nombre    VARCHAR(40) NOT NULL,
  UNIQUE KEY uk_estilo_codigo (codigo)
) ENGINE=InnoDB;

INSERT INTO estilo (codigo, nombre) VALUES
('LIB', 'Libre (crol)'),
('ESP', 'Espalda'),
('BRA', 'Braza'),
('MAR', 'Mariposa'),
('EST', 'Estilos (medley individual)'),
('REL_LIB', 'Relevo libre'),
('REL_EST', 'Relevo estilos');

-- -----------------------------------------------------------------------------
-- Pruebas individuales y relevos (distancia en metros del segmento o total)
-- codigo_oficial: referencia interna estable para informes y rankings
-- -----------------------------------------------------------------------------
CREATE TABLE prueba (
  id_prueba       SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo_oficial  VARCHAR(30) NOT NULL,
  nombre_corto    VARCHAR(80) NOT NULL,
  nombre_largo    VARCHAR(160) NOT NULL,
  id_estilo       TINYINT UNSIGNED NOT NULL,
  distancia_m     SMALLINT UNSIGNED NOT NULL COMMENT 'Metros totales de la prueba',
  es_relevo       TINYINT(1) NOT NULL DEFAULT 0,
  num_relevo      TINYINT UNSIGNED DEFAULT NULL COMMENT 'Nadadores en equipo, ej. 4',
  orden_listado   SMALLINT UNSIGNED NOT NULL DEFAULT 100,
  CONSTRAINT fk_prueba_estilo FOREIGN KEY (id_estilo) REFERENCES estilo (id_estilo),
  UNIQUE KEY uk_prueba_codigo (codigo_oficial)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Qué prueba se homologa en qué tipo de piscina (algunas solo SC o solo LC)
-- -----------------------------------------------------------------------------
CREATE TABLE prueba_tipo_piscina (
  id_prueba_tipo_piscina INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_prueba              SMALLINT UNSIGNED NOT NULL,
  id_tipo_piscina        TINYINT UNSIGNED NOT NULL,
  notas                  VARCHAR(255) DEFAULT NULL,
  CONSTRAINT fk_ptp_prueba FOREIGN KEY (id_prueba) REFERENCES prueba (id_prueba) ON DELETE CASCADE,
  CONSTRAINT fk_ptp_tipo   FOREIGN KEY (id_tipo_piscina) REFERENCES tipo_piscina (id_tipo_piscina) ON DELETE CASCADE,
  UNIQUE KEY uk_prueba_piscina (id_prueba, id_tipo_piscina)
) ENGINE=InnoDB;

-- -----------------------------------------------------------------------------
-- Categorías por edad (referencia típica competición base en España;
-- ajustar rangos según reglamento vigente de la federación)
-- sexo: M masculino, F femenino, X mixto (relevos mixtos / categorías abiertas)
-- -----------------------------------------------------------------------------
CREATE TABLE categoria (
  id_categoria TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  codigo       VARCHAR(20) NOT NULL,
  nombre       VARCHAR(80) NOT NULL,
  sexo         ENUM('M','F','X') NOT NULL DEFAULT 'X',
  edad_min     TINYINT UNSIGNED DEFAULT NULL COMMENT 'Edad cumplida al 31/12 temporada',
  edad_max     TINYINT UNSIGNED DEFAULT NULL,
  tipo_categoria ENUM('formativa','base','junior','absoluto','master') NOT NULL DEFAULT 'base',
  orden        TINYINT UNSIGNED NOT NULL DEFAULT 0,
  UNIQUE KEY uk_categoria_codigo_sexo (codigo, sexo)
) ENGINE=InnoDB;

-- Datos orientativos: revisar RFEN cada temporada (edades y denominaciones).
INSERT INTO categoria (codigo, nombre, sexo, edad_min, edad_max, tipo_categoria, orden) VALUES
-- Formativa / benjamín (ejemplo de rango)
('PREBEN', 'Pre-benjamín', 'M', 7, 8, 'formativa', 10),
('PREBEN', 'Pre-benjamín', 'F', 7, 8, 'formativa', 10),
('BEN', 'Benjamín', 'M', 9, 10, 'formativa', 20),
('BEN', 'Benjamín', 'F', 9, 10, 'formativa', 20),
('ALEV', 'Alevín', 'M', 11, 12, 'base', 30),
('ALEV', 'Alevín', 'F', 11, 12, 'base', 30),
('INF', 'Infantil', 'M', 13, 14, 'base', 40),
('INF', 'Infantil', 'F', 13, 14, 'base', 40),
('JUN', 'Junior', 'M', 17, 18, 'junior', 60),
('JUN', 'Junior', 'F', 17, 18, 'junior', 60),
('ABS', 'Absoluto', 'M', 15, NULL, 'absoluto', 70),
('ABS', 'Absoluto', 'F', 15, NULL, 'absoluto', 70),
('M25', 'Máster 25-29', 'X', 25, 29, 'master', 80),
('M30', 'Máster 30-34', 'X', 30, 34, 'master', 81),
('M35', 'Máster 35-39', 'X', 35, 39, 'master', 82),
('M40', 'Máster 40-44', 'X', 40, 44, 'master', 83),
('M45', 'Máster 45-49', 'X', 45, 49, 'master', 84),
('M50', 'Máster 50-54', 'X', 50, 54, 'master', 85),
('M55', 'Máster 55-59', 'X', 55, 59, 'master', 86),
('M60', 'Máster 60-64', 'X', 60, 64, 'master', 87),
('M65', 'Máster 65-69', 'X', 65, 69, 'master', 88),
('M70', 'Máster 70-74', 'X', 70, 74, 'master', 89),
('M75', 'Máster 75-79', 'X', 75, 79, 'master', 90),
('M80', 'Máster 80+', 'X', 80, NULL, 'master', 91);

-- -----------------------------------------------------------------------------
-- Inserción de pruebas: individuales (libre, espalda, braza, mariposa, estilos)
-- -----------------------------------------------------------------------------

-- Estilos IDs: 1 LIB, 2 ESP, 3 BRA, 4 MAR, 5 EST, 6 REL_LIB, 7 REL_EST

-- Libre individual
INSERT INTO prueba (codigo_oficial, nombre_corto, nombre_largo, id_estilo, distancia_m, es_relevo, num_relevo, orden_listado) VALUES
('50_LIB', '50 Lib', '50 m libre', 1, 50, 0, NULL, 10),
('100_LIB', '100 Lib', '100 m libre', 1, 100, 0, NULL, 11),
('200_LIB', '200 Lib', '200 m libre', 1, 200, 0, NULL, 12),
('400_LIB', '400 Lib', '400 m libre', 1, 400, 0, NULL, 13),
('800_LIB', '800 Lib', '800 m libre', 1, 800, 0, NULL, 14),
('1500_LIB', '1500 Lib', '1500 m libre', 1, 1500, 0, NULL, 15);

-- Espalda
INSERT INTO prueba (codigo_oficial, nombre_corto, nombre_largo, id_estilo, distancia_m, es_relevo, num_relevo, orden_listado) VALUES
('50_ESP', '50 Esp', '50 m espalda', 2, 50, 0, NULL, 20),
('100_ESP', '100 Esp', '100 m espalda', 2, 100, 0, NULL, 21),
('200_ESP', '200 Esp', '200 m espalda', 2, 200, 0, NULL, 22);

-- Braza
INSERT INTO prueba (codigo_oficial, nombre_corto, nombre_largo, id_estilo, distancia_m, es_relevo, num_relevo, orden_listado) VALUES
('50_BRA', '50 Bra', '50 m braza', 3, 50, 0, NULL, 30),
('100_BRA', '100 Bra', '100 m braza', 3, 100, 0, NULL, 31),
('200_BRA', '200 Bra', '200 m braza', 3, 200, 0, NULL, 32);

-- Mariposa
INSERT INTO prueba (codigo_oficial, nombre_corto, nombre_largo, id_estilo, distancia_m, es_relevo, num_relevo, orden_listado) VALUES
('50_MAR', '50 Mar', '50 m mariposa', 4, 50, 0, NULL, 40),
('100_MAR', '100 Mar', '100 m mariposa', 4, 100, 0, NULL, 41),
('200_MAR', '200 Mar', '200 m mariposa', 4, 200, 0, NULL, 42);

-- Estilos (medley individual)
INSERT INTO prueba (codigo_oficial, nombre_corto, nombre_largo, id_estilo, distancia_m, es_relevo, num_relevo, orden_listado) VALUES
('100_EST', '100 Est', '100 m estilos', 5, 100, 0, NULL, 50),
('200_EST', '200 Est', '200 m estilos', 5, 200, 0, NULL, 51),
('400_EST', '400 Est', '400 m estilos', 5, 400, 0, NULL, 52);

-- Relevos (distancia = total del equipo)
INSERT INTO prueba (codigo_oficial, nombre_corto, nombre_largo, id_estilo, distancia_m, es_relevo, num_relevo, orden_listado) VALUES
('4x50_LIB', '4x50 Lib', '4x50 m libre', 6, 200, 1, 4, 110),
('4x100_LIB', '4x100 Lib', '4x100 m libre', 6, 400, 1, 4, 111),
('4x200_LIB', '4x200 Lib', '4x200 m libre', 6, 800, 1, 4, 112),
('4x50_EST', '4x50 Est', '4x50 m estilos', 7, 200, 1, 4, 120),
('4x100_EST', '4x100 Est', '4x100 m estilos', 7, 400, 1, 4, 121),
('4x100_LIB_MX', '4x100 Lib MX', '4x100 m libre mixto', 6, 400, 1, 4, 130),
('4x100_EST_MX', '4x100 Est MX', '4x100 m estilos mixto', 7, 400, 1, 4, 131);

-- -----------------------------------------------------------------------------
-- Asociación prueba ↔ tipo de piscina
-- Reglas habituales:
--  - 100 m estilos: oficial en piscina corta (25 m); en 50 m no suele homologarse igual.
--  - 4x50: típico de piscina corta.
--  - Resto: ambos vanos salvo indicación.
-- -----------------------------------------------------------------------------

INSERT INTO prueba_tipo_piscina (id_prueba, id_tipo_piscina, notas)
SELECT p.id_prueba, t.id_tipo_piscina, NULL
FROM prueba p
CROSS JOIN tipo_piscina t
WHERE NOT (
  -- 100 m estilos: principalmente SC
  (p.codigo_oficial = '100_EST' AND t.codigo = 'LC50')
  OR
  -- 4x50 solo tiene sentido homogéneo en 25 m (8 vanos); en 50 m no es estándar FINA
  (p.codigo_oficial IN ('4x50_LIB', '4x50_EST') AND t.codigo = 'LC50')
);
-- 100 m estilos queda solo en SC25 (excluido LC50 arriba); 100_EST+SC25 ya insertado en el SELECT.

-- =============================================================================
-- Usuarios y roles (federación, club, entrenador, nadador)
-- =============================================================================
CREATE TABLE usuario (
  id_usuario       INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email            VARCHAR(120) NOT NULL,
  password_hash    VARCHAR(255) NOT NULL,
  nombre_visible   VARCHAR(120) NOT NULL,
  rol              ENUM('admin','federacion','club','entrenador','nadador') NOT NULL,
  activo           TINYINT(1) NOT NULL DEFAULT 1,
  creado_en        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_usuario_email (email),
  KEY idx_usuario_rol (rol)
) ENGINE=InnoDB;

CREATE TABLE temporada (
  id_temporada TINYINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(40) NOT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin    DATE NOT NULL,
  UNIQUE KEY uk_temporada_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE club (
  id_club            SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre             VARCHAR(160) NOT NULL,
  codigo_federacion  VARCHAR(32) DEFAULT NULL COMMENT 'Código otorgado por la federación',
  id_usuario_gestor  INT UNSIGNED DEFAULT NULL COMMENT 'Usuario con rol club',
  ciudad             VARCHAR(80) DEFAULT NULL,
  creado_en          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_club_codigo_fed (codigo_federacion),
  CONSTRAINT fk_club_usuario FOREIGN KEY (id_usuario_gestor) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE entrenador (
  id_entrenador   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_club         SMALLINT UNSIGNED NOT NULL,
  id_usuario      INT UNSIGNED DEFAULT NULL,
  nombre          VARCHAR(80) NOT NULL,
  apellidos       VARCHAR(120) NOT NULL,
  telefono        VARCHAR(30) DEFAULT NULL,
  CONSTRAINT fk_entrenador_club FOREIGN KEY (id_club) REFERENCES club (id_club) ON DELETE CASCADE,
  CONSTRAINT fk_entrenador_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  UNIQUE KEY uk_entrenador_usuario (id_usuario)
) ENGINE=InnoDB;

CREATE TABLE nadador (
  id_nadador          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_club             SMALLINT UNSIGNED NOT NULL,
  id_entrenador       SMALLINT UNSIGNED DEFAULT NULL,
  id_usuario          INT UNSIGNED DEFAULT NULL COMMENT 'Login del propio nadador, si tiene',
  nombre              VARCHAR(80) NOT NULL,
  apellidos           VARCHAR(120) NOT NULL,
  fecha_nacimiento    DATE NOT NULL,
  sexo                ENUM('M','F') NOT NULL,
  licencia_federacion VARCHAR(32) DEFAULT NULL,
  activo              TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_nadador_club FOREIGN KEY (id_club) REFERENCES club (id_club) ON DELETE RESTRICT,
  CONSTRAINT fk_nadador_entrenador FOREIGN KEY (id_entrenador) REFERENCES entrenador (id_entrenador) ON DELETE SET NULL,
  CONSTRAINT fk_nadador_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  UNIQUE KEY uk_nadador_licencia (licencia_federacion),
  UNIQUE KEY uk_nadador_usuario (id_usuario),
  KEY idx_nadador_club (id_club),
  KEY idx_nadador_nac (fecha_nacimiento)
) ENGINE=InnoDB;

-- =============================================================================
-- Instalaciones (nombre de piscina / sede habitual; el vaso 25 m o 50 m)
-- =============================================================================
CREATE TABLE piscina (
  id_piscina         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre             VARCHAR(160) NOT NULL COMMENT 'Ej. Piscina Municipal de Avilés',
  ciudad             VARCHAR(80) NOT NULL DEFAULT '',
  id_tipo_piscina    TINYINT UNSIGNED NOT NULL COMMENT 'Vaso de la instalación',
  creado_en          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_piscina_nombre_ciudad (nombre, ciudad),
  CONSTRAINT fk_piscina_tipo FOREIGN KEY (id_tipo_piscina) REFERENCES tipo_piscina (id_tipo_piscina)
) ENGINE=InnoDB;

-- =============================================================================
-- Plantillas de competición (encuentros que se repiten; nombre y valores por defecto)
-- =============================================================================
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

-- =============================================================================
-- Competición: sede, tipo de piscina, calendario de pruebas del encuentro
-- =============================================================================
CREATE TABLE competicion (
  id_competicion       SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_temporada         TINYINT UNSIGNED DEFAULT NULL,
  id_plantilla         SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Plantilla de la que procede (si aplica)',
  nombre               VARCHAR(200) NOT NULL,
  fecha_inicio         DATE NOT NULL,
  fecha_fin            DATE NOT NULL,
  id_tipo_piscina      TINYINT UNSIGNED NOT NULL,
  id_piscina           SMALLINT UNSIGNED DEFAULT NULL COMMENT 'Instalación (catálogo); sede puede usarse como texto libre',
  sede                 VARCHAR(200) DEFAULT NULL,
  id_club_organizador  SMALLINT UNSIGNED DEFAULT NULL,
  estado               ENUM('borrador','publicada','en_curso','finalizada','cancelada') NOT NULL DEFAULT 'borrador',
  notas                VARCHAR(500) DEFAULT NULL,
  CONSTRAINT fk_comp_temp FOREIGN KEY (id_temporada) REFERENCES temporada (id_temporada) ON DELETE SET NULL,
  CONSTRAINT fk_comp_plantilla FOREIGN KEY (id_plantilla) REFERENCES plantilla_competicion (id_plantilla) ON DELETE SET NULL,
  CONSTRAINT fk_comp_tpiscina FOREIGN KEY (id_tipo_piscina) REFERENCES tipo_piscina (id_tipo_piscina),
  CONSTRAINT fk_comp_piscina FOREIGN KEY (id_piscina) REFERENCES piscina (id_piscina) ON DELETE SET NULL,
  CONSTRAINT fk_comp_club_org FOREIGN KEY (id_club_organizador) REFERENCES club (id_club) ON DELETE SET NULL,
  KEY idx_comp_fechas (fecha_inicio, fecha_fin)
) ENGINE=InnoDB;

CREATE TABLE competicion_prueba (
  id_competicion_prueba INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_competicion        SMALLINT UNSIGNED NOT NULL,
  id_prueba             SMALLINT UNSIGNED NOT NULL,
  dia_evento            DATE DEFAULT NULL,
  sesion                VARCHAR(40) DEFAULT NULL COMMENT 'Mañana, tarde, serie…',
  orden_calendario      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  CONSTRAINT fk_cp_comp FOREIGN KEY (id_competicion) REFERENCES competicion (id_competicion) ON DELETE CASCADE,
  CONSTRAINT fk_cp_prueba FOREIGN KEY (id_prueba) REFERENCES prueba (id_prueba),
  UNIQUE KEY uk_comp_prueba (id_competicion, id_prueba)
) ENGINE=InnoDB;

-- =============================================================================
-- Inscripción individual (pruebas con es_relevo = 0)
-- =============================================================================
CREATE TABLE inscripcion (
  id_inscripcion   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_competicion   SMALLINT UNSIGNED NOT NULL,
  id_prueba        SMALLINT UNSIGNED NOT NULL,
  id_nadador       INT UNSIGNED NOT NULL,
  id_categoria     TINYINT UNSIGNED NOT NULL COMMENT 'Categoría en la fecha de la competición',
  estado           ENUM('pendiente','confirmada','lista_partida','no_presentado','retirado') NOT NULL DEFAULT 'pendiente',
  fecha_inscripcion TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ins_comp FOREIGN KEY (id_competicion) REFERENCES competicion (id_competicion) ON DELETE CASCADE,
  CONSTRAINT fk_ins_prueba FOREIGN KEY (id_prueba) REFERENCES prueba (id_prueba),
  CONSTRAINT fk_ins_nadador FOREIGN KEY (id_nadador) REFERENCES nadador (id_nadador) ON DELETE CASCADE,
  CONSTRAINT fk_ins_cat FOREIGN KEY (id_categoria) REFERENCES categoria (id_categoria),
  UNIQUE KEY uk_ins_nadador_prueba (id_competicion, id_prueba, id_nadador)
) ENGINE=InnoDB;

-- =============================================================================
-- Relevos: equipo inscrito por club + nadadores por posición
-- =============================================================================
CREATE TABLE equipo_relevo (
  id_equipo_relevo INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_competicion   SMALLINT UNSIGNED NOT NULL,
  id_prueba        SMALLINT UNSIGNED NOT NULL,
  id_categoria     TINYINT UNSIGNED NOT NULL,
  id_club          SMALLINT UNSIGNED NOT NULL,
  etiqueta         VARCHAR(16) NOT NULL DEFAULT 'A' COMMENT 'Equipo A, B…',
  CONSTRAINT fk_er_comp FOREIGN KEY (id_competicion) REFERENCES competicion (id_competicion) ON DELETE CASCADE,
  CONSTRAINT fk_er_prueba FOREIGN KEY (id_prueba) REFERENCES prueba (id_prueba),
  CONSTRAINT fk_er_cat FOREIGN KEY (id_categoria) REFERENCES categoria (id_categoria),
  CONSTRAINT fk_er_club FOREIGN KEY (id_club) REFERENCES club (id_club),
  UNIQUE KEY uk_equipo_clave (id_competicion, id_prueba, id_club, etiqueta)
) ENGINE=InnoDB;

CREATE TABLE relevo_nadador (
  id_equipo_relevo INT UNSIGNED NOT NULL,
  id_nadador       INT UNSIGNED NOT NULL,
  posicion         TINYINT UNSIGNED NOT NULL COMMENT '1..4 según prueba',
  PRIMARY KEY (id_equipo_relevo, posicion),
  CONSTRAINT fk_rn_equipo FOREIGN KEY (id_equipo_relevo) REFERENCES equipo_relevo (id_equipo_relevo) ON DELETE CASCADE,
  CONSTRAINT fk_rn_nadador FOREIGN KEY (id_nadador) REFERENCES nadador (id_nadador) ON DELETE CASCADE,
  UNIQUE KEY uk_rn_nad_equipo (id_equipo_relevo, id_nadador)
) ENGINE=InnoDB;

-- =============================================================================
-- Resultados / marcas (individual o relevo; tiempo en centésimas de segundo)
-- =============================================================================
CREATE TABLE resultado (
  id_resultado           INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_inscripcion         INT UNSIGNED DEFAULT NULL,
  id_equipo_relevo       INT UNSIGNED DEFAULT NULL,
  tiempo_centesimas      INT UNSIGNED DEFAULT NULL COMMENT 'Ej. 01:05.12 → 6512',
  puesto                 SMALLINT UNSIGNED DEFAULT NULL,
  codigo_incidencia      VARCHAR(12) DEFAULT NULL COMMENT 'DNS, DSQ, DNF…',
  validado_federacion    TINYINT(1) NOT NULL DEFAULT 0,
  registrado_en          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_res_ins FOREIGN KEY (id_inscripcion) REFERENCES inscripcion (id_inscripcion) ON DELETE CASCADE,
  CONSTRAINT fk_res_eq FOREIGN KEY (id_equipo_relevo) REFERENCES equipo_relevo (id_equipo_relevo) ON DELETE CASCADE,
  UNIQUE KEY uk_res_inscripcion (id_inscripcion),
  UNIQUE KEY uk_res_equipo (id_equipo_relevo),
  CONSTRAINT chk_res_un_origen CHECK (
    (id_inscripcion IS NOT NULL AND id_equipo_relevo IS NULL)
    OR (id_inscripcion IS NULL AND id_equipo_relevo IS NOT NULL)
  )
) ENGINE=InnoDB;

-- =============================================================================
-- Registro de acciones sensibles (RGPD / auditoría básica)
-- =============================================================================
CREATE TABLE log_accion (
  id_log_accion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario    INT UNSIGNED DEFAULT NULL,
  accion        VARCHAR(80) NOT NULL,
  entidad       VARCHAR(60) DEFAULT NULL,
  id_entidad    VARCHAR(40) DEFAULT NULL,
  ip_origen     VARCHAR(45) DEFAULT NULL,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  KEY idx_log_fecha (creado_en)
) ENGINE=InnoDB;

-- =============================================================================
-- Datos de ejemplo (demo)
-- =============================================================================
-- Usuarios de prueba. Contraseña común: password
-- (hash bcrypt $2y$10$92IXUN... = "password" en entornos tipo Laravel)
INSERT INTO usuario (email, password_hash, nombre_visible, rol) VALUES
('admind@admin.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'admin'),
('club@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Gestor CN Demo', 'club'),
('coach@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Manuel Vega López (entrenador)', 'entrenador'),
('sergio.moreno@swimranks.net', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sergio Moreno Pablos', 'nadador'),
('ana.garcia@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ana García López', 'nadador'),
('marcos@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Marcos Suárez Ruiz', 'nadador'),
('test@swimranks.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Usuario prueba genérico', 'nadador');

INSERT INTO temporada (nombre, fecha_inicio, fecha_fin) VALUES
('2025-2026', '2025-09-01', '2026-08-31');

INSERT INTO piscina (nombre, ciudad, id_tipo_piscina)
SELECT 'Piscina Municipal Avilés', 'Avilés', tp.id_tipo_piscina FROM tipo_piscina tp WHERE tp.codigo = 'LC50'
UNION ALL
SELECT 'Piscina Cubierta Las Mestas', 'Gijón', tp.id_tipo_piscina FROM tipo_piscina tp WHERE tp.codigo = 'SC25';

INSERT INTO club (nombre, codigo_federacion, id_usuario_gestor, ciudad)
SELECT 'Club Natación Demo', 'ES-DEMO-001', u.id_usuario, 'Avilés'
FROM usuario u WHERE u.email = 'club@swimranks.test';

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

INSERT INTO nadador (id_club, id_entrenador, id_usuario, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, u.id_usuario, 'Sergio', 'Moreno Pablos', '2007-03-15', 'M', 'ES-DAW-1001'
FROM club c
CROSS JOIN usuario u
WHERE c.codigo_federacion = 'ES-DEMO-001' AND u.email = 'sergio.moreno@swimranks.net'
LIMIT 1;

INSERT INTO nadador (id_club, id_entrenador, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, 'Ana', 'García López', '2011-07-22', 'F', 'ES-DAW-1002'
FROM club c
WHERE c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

INSERT INTO nadador (id_club, id_entrenador, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, 'Marcos', 'Suárez Ruiz', '2005-11-02', 'M', 'ES-DAW-1003'
FROM club c
WHERE c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

INSERT INTO nadador (id_club, id_entrenador, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, 'Iván', 'Fernández Díaz', '2004-01-18', 'M', 'ES-DAW-1004'
FROM club c
WHERE c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

INSERT INTO nadador (id_club, id_entrenador, nombre, apellidos, fecha_nacimiento, sexo, licencia_federacion)
SELECT c.id_club, NULL, 'Hugo', 'Álvarez Castro', '2006-09-30', 'M', 'ES-DAW-1005'
FROM club c
WHERE c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

-- Vincular ficha de nadador con el login (mismo email en usuario)
UPDATE nadador n
INNER JOIN usuario u ON u.email = 'ana.garcia@swimranks.test'
SET n.id_usuario = u.id_usuario
WHERE n.licencia_federacion = 'ES-DAW-1002';

UPDATE nadador n
INNER JOIN usuario u ON u.email = 'marcos@swimranks.test'
SET n.id_usuario = u.id_usuario
WHERE n.licencia_federacion = 'ES-DAW-1003';

INSERT INTO competicion (id_temporada, id_plantilla, nombre, fecha_inicio, fecha_fin, id_tipo_piscina, id_piscina, sede, id_club_organizador, estado)
SELECT t.id_temporada, pl.id_plantilla, 'Trofeo Demo SwimRanks 2026', '2026-03-14', '2026-03-15', tp.id_tipo_piscina, pi.id_piscina, NULL, c.id_club, 'publicada'
FROM temporada t
CROSS JOIN tipo_piscina tp
INNER JOIN piscina pi ON pi.id_tipo_piscina = tp.id_tipo_piscina AND pi.nombre = 'Piscina Municipal Avilés' AND pi.ciudad = 'Avilés'
CROSS JOIN club c
INNER JOIN plantilla_competicion pl ON pl.nombre = 'Trofeo SwimRanks (demo)'
WHERE t.nombre = '2025-2026' AND tp.codigo = 'LC50' AND c.codigo_federacion = 'ES-DEMO-001'
LIMIT 1;

INSERT INTO competicion_prueba (id_competicion, id_prueba, dia_evento, sesion, orden_calendario)
SELECT co.id_competicion, p.id_prueba, co.fecha_inicio, 'Mañana', p.orden_listado
FROM competicion co
JOIN prueba p ON p.codigo_oficial IN ('50_LIB', '100_LIB', '200_LIB', '100_ESP', '4x100_LIB')
WHERE co.nombre = 'Trofeo Demo SwimRanks 2026';

INSERT INTO inscripcion (id_competicion, id_prueba, id_nadador, id_categoria, estado)
SELECT co.id_competicion, p.id_prueba, n.id_nadador, cat.id_categoria, 'confirmada'
FROM competicion co
JOIN prueba p ON p.codigo_oficial = '100_LIB'
JOIN nadador n ON n.licencia_federacion = 'ES-DAW-1001'
JOIN categoria cat ON cat.codigo = 'JUN' AND cat.sexo = 'M'
WHERE co.nombre = 'Trofeo Demo SwimRanks 2026'
LIMIT 1;

INSERT INTO inscripcion (id_competicion, id_prueba, id_nadador, id_categoria, estado)
SELECT co.id_competicion, p.id_prueba, n.id_nadador, cat.id_categoria, 'confirmada'
FROM competicion co
JOIN prueba p ON p.codigo_oficial = '50_LIB'
JOIN nadador n ON n.licencia_federacion = 'ES-DAW-1002'
JOIN categoria cat ON cat.codigo = 'ALEV' AND cat.sexo = 'F'
WHERE co.nombre = 'Trofeo Demo SwimRanks 2026'
LIMIT 1;

INSERT INTO resultado (id_inscripcion, tiempo_centesimas, puesto, validado_federacion)
SELECT i.id_inscripcion, 5825, 3, 1
FROM inscripcion i
JOIN competicion co ON co.id_competicion = i.id_competicion
JOIN prueba p ON p.id_prueba = i.id_prueba
WHERE co.nombre = 'Trofeo Demo SwimRanks 2026' AND p.codigo_oficial = '100_LIB'
LIMIT 1;

INSERT INTO equipo_relevo (id_competicion, id_prueba, id_categoria, id_club, etiqueta)
SELECT co.id_competicion, p.id_prueba, cat.id_categoria, c.id_club, 'A'
FROM competicion co
JOIN prueba p ON p.codigo_oficial = '4x100_LIB'
JOIN categoria cat ON cat.codigo = 'ABS' AND cat.sexo = 'M'
JOIN club c ON c.codigo_federacion = 'ES-DEMO-001'
WHERE co.nombre = 'Trofeo Demo SwimRanks 2026'
LIMIT 1;

INSERT INTO relevo_nadador (id_equipo_relevo, id_nadador, posicion)
SELECT er.id_equipo_relevo, n.id_nadador, x.posicion
FROM equipo_relevo er
JOIN (
  SELECT 'ES-DAW-1001' AS licencia_federacion, 1 AS posicion UNION ALL
  SELECT 'ES-DAW-1003', 2 UNION ALL
  SELECT 'ES-DAW-1004', 3 UNION ALL
  SELECT 'ES-DAW-1005', 4
) AS x ON 1=1
JOIN nadador n ON n.licencia_federacion = x.licencia_federacion
WHERE er.id_equipo_relevo = (SELECT MAX(id_equipo_relevo) FROM equipo_relevo);

INSERT INTO resultado (id_equipo_relevo, tiempo_centesimas, puesto, validado_federacion)
SELECT er.id_equipo_relevo, 21542, 1, 1
FROM equipo_relevo er
WHERE er.id_equipo_relevo = (SELECT MAX(id_equipo_relevo) FROM equipo_relevo);

INSERT INTO log_accion (id_usuario, accion, entidad, id_entidad)
SELECT u.id_usuario, 'IMPORT_SQL_DEMO', 'database', 'swimranks_federators'
FROM usuario u WHERE u.email = 'admind@admin.com';

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- Fin: esquema completo SwimRanksFederators (referencias cruzadas operativas).
-- =============================================================================
