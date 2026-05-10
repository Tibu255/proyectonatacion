-- Elimina todos los resultados (marcas/tiempos), inscripciones, relevos,
-- fichas de nadador y usuarios. Conserva clubes, competiciones, catálogo, etc.
-- Ejecutar en phpMyAdmin (pestaña SQL) sobre la base swimranks_federators.
-- Después de ejecutar, cierra sesión en el navegador o borra cookies si había un usuario ya borrado.

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DELETE FROM resultado;
DELETE FROM inscripcion;
DELETE FROM relevo_nadador;
DELETE FROM equipo_relevo;
DELETE FROM nadador;
DELETE FROM log_accion;
DELETE FROM usuario;

SET FOREIGN_KEY_CHECKS = 1;

ALTER TABLE usuario AUTO_INCREMENT = 1;
ALTER TABLE nadador AUTO_INCREMENT = 1;
ALTER TABLE resultado AUTO_INCREMENT = 1;
