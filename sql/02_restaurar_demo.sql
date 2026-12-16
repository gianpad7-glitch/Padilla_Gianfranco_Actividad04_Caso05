-- Solo para restaurar la base ficticia de esta práctica.
USE portal_aprobaciones_gianfranco_pruebas;
START TRANSACTION;
UPDATE expedientes SET revision_id = NULL, publicada_id = NULL;
DELETE FROM movimientos;
DELETE FROM votos;
DELETE FROM versiones;
DELETE FROM expedientes;
DELETE FROM permisos;
DELETE FROM cuentas;
DELETE FROM espacios;

INSERT INTO espacios VALUES (1,'Académico'),(2,'Administrativo');
INSERT INTO cuentas VALUES
(1,'ana','Ana','$2y$10$5kDYL2jl1KOdL3ercLkSo.SHoUoWIwp5Dbk1nhk1MMfiGdzsLpqpq'),
(2,'rita','Rita','$2y$10$5kDYL2jl1KOdL3ercLkSo.SHoUoWIwp5Dbk1nhk1MMfiGdzsLpqpq'),
(3,'sol','Sol','$2y$10$5kDYL2jl1KOdL3ercLkSo.SHoUoWIwp5Dbk1nhk1MMfiGdzsLpqpq'),
(4,'mario','Mario','$2y$10$5kDYL2jl1KOdL3ercLkSo.SHoUoWIwp5Dbk1nhk1MMfiGdzsLpqpq'),
(5,'leo','Leo','$2y$10$5kDYL2jl1KOdL3ercLkSo.SHoUoWIwp5Dbk1nhk1MMfiGdzsLpqpq'),
(6,'auditoria','Auditoria','$2y$10$5kDYL2jl1KOdL3ercLkSo.SHoUoWIwp5Dbk1nhk1MMfiGdzsLpqpq');
INSERT INTO permisos VALUES
(1,1,'editor'),(1,1,'revisor'),(2,1,'revisor'),(3,1,'revisor'),(4,1,'revisor'),
(5,2,'revisor'),(6,1,'auditoria');
INSERT INTO expedientes (id,codigo,espacio_id,titulo)
VALUES (9,'E-09',1,'Portal académico'),(10,'E-10',2,'Portal administrativo');
INSERT INTO versiones (id,expediente_id,numero,autor_id,contenido,huella,estado,creada_en) VALUES
(1,9,1, 1,'Calendario vigente',SHA2('Calendario vigente',256),'Publicada','2026-12-10 09:00:00'),
(2,9,2, 1,'Calendario actualizado',SHA2('Calendario actualizado',256),'En revisión','2026-12-10 10:00:00');
UPDATE expedientes SET revision_id=2, publicada_id=1 WHERE id=9;
INSERT INTO votos VALUES (2,2,'Aprobar',NULL,'2026-12-10 10:15:00');
INSERT INTO movimientos (version_id,actor_id,accion,detalle,registrado_en) VALUES
(1,1,'Publicada','Publicación inicial ficticia','2026-12-10 09:30:00'),
(2,1,'En revisión',NULL,'2026-12-10 10:00:00'),
(2,2,'Voto registrado','Aprobar','2026-12-10 10:15:00');
COMMIT;
