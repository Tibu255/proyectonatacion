-- Elimina todas las filas de entrenador. En nadador, id_entrenador pasa a NULL (ON DELETE SET NULL).
USE swimranks_federators;

DELETE FROM entrenador;
