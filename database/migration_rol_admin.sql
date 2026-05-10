-- Añade el rol 'admin' y normaliza la cuenta administrador (admind@admin.com / nombre visible admin).
-- Ejecutar sobre una base ya importada (antes sin el valor 'admin' en el ENUM).
-- mysql -u root swimranks_federators < database/migration_rol_admin.sql

USE swimranks_federators;

ALTER TABLE usuario
  MODIFY COLUMN rol ENUM('admin','federacion','club','entrenador','nadador') NOT NULL;

UPDATE usuario
SET email = 'admind@admin.com',
    nombre_visible = 'admin',
    rol = 'admin'
WHERE email = 'admin@swimranks.test' OR email = 'admind@admin.com';
