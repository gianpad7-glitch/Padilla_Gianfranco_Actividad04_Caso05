USE portal_aprobaciones_gianfranco_pruebas;
DROP TRIGGER IF EXISTS prueba_fallo_movimiento;
DELIMITER //
CREATE TRIGGER prueba_fallo_movimiento BEFORE INSERT ON movimientos FOR EACH ROW
BEGIN
    IF NEW.accion = 'Voto registrado' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'P07: fallo de movimiento inducido en la base de pruebas';
    END IF;
END//
DELIMITER ;
