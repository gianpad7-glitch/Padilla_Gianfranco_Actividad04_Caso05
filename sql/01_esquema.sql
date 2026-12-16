CREATE DATABASE IF NOT EXISTS portal_aprobaciones_gianfranco_pruebas
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE portal_aprobaciones_gianfranco_pruebas;

CREATE TABLE IF NOT EXISTS espacios (
    id INT UNSIGNED PRIMARY KEY, nombre VARCHAR(80) NOT NULL UNIQUE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS cuentas (
    id INT UNSIGNED PRIMARY KEY, usuario VARCHAR(40) NOT NULL UNIQUE, nombre VARCHAR(80) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS permisos (
    cuenta_id INT UNSIGNED NOT NULL, espacio_id INT UNSIGNED NOT NULL,
    rol ENUM('editor','revisor','auditoria') NOT NULL,
    PRIMARY KEY (cuenta_id, espacio_id, rol),
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    FOREIGN KEY (espacio_id) REFERENCES espacios(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS expedientes (
    id INT UNSIGNED PRIMARY KEY, codigo VARCHAR(16) NOT NULL UNIQUE, espacio_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(120) NOT NULL, revision_id INT UNSIGNED NULL, publicada_id INT UNSIGNED NULL,
    minimo TINYINT UNSIGNED NOT NULL DEFAULT 2 CHECK (minimo >= 2),
    FOREIGN KEY (espacio_id) REFERENCES espacios(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS versiones (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, expediente_id INT UNSIGNED NOT NULL,
    numero INT UNSIGNED NOT NULL, autor_id INT UNSIGNED NOT NULL,
    contenido MEDIUMBLOB NOT NULL, huella CHAR(64) NOT NULL,
    estado ENUM('En revisión','Publicada','Sustituida','Rechazada','Retirada') NOT NULL,
    creada_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (expediente_id, numero),
    FOREIGN KEY (expediente_id) REFERENCES expedientes(id),
    FOREIGN KEY (autor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS votos (
    version_id INT UNSIGNED NOT NULL, revisor_id INT UNSIGNED NOT NULL,
    decision ENUM('Aprobar','Rechazar') NOT NULL, motivo VARCHAR(500) NULL,
    registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (version_id, revisor_id),
    FOREIGN KEY (version_id) REFERENCES versiones(id),
    FOREIGN KEY (revisor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS movimientos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, version_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL, accion VARCHAR(80) NOT NULL, detalle VARCHAR(500) NULL,
    registrado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (version_id) REFERENCES versiones(id),
    FOREIGN KEY (actor_id) REFERENCES cuentas(id)
) ENGINE=InnoDB;

DROP PROCEDURE IF EXISTS resumen_portal;
DELIMITER //
CREATE PROCEDURE resumen_portal(IN cuenta INT UNSIGNED, IN ambito INT UNSIGNED, IN filtro VARCHAR(20))
SQL SECURITY INVOKER
READS SQL DATA
BEGIN
    SELECT s.id AS espacio_id, s.nombre AS espacio,
        COUNT(CASE WHEN v.estado = 'En revisión' THEN 1 END) AS en_revision,
        COUNT(CASE WHEN v.estado = 'Publicada' THEN 1 END) AS publicadas,
        COUNT(CASE WHEN v.estado = 'Sustituida' THEN 1 END) AS sustituidas,
        COUNT(CASE WHEN v.estado = 'Rechazada' THEN 1 END) AS rechazadas,
        COUNT(CASE WHEN v.estado = 'Retirada' THEN 1 END) AS retiradas,
        COUNT(CASE WHEN e.publicada_id = v.id AND v.estado = 'Publicada' THEN 1 END) AS visibles
    FROM espacios s
    JOIN permisos p ON p.espacio_id = s.id AND p.cuenta_id = cuenta AND p.rol = 'auditoria'
    LEFT JOIN expedientes e ON e.espacio_id = s.id
    LEFT JOIN versiones v ON v.expediente_id = e.id AND (filtro = '' OR v.estado = filtro)
    WHERE ambito = 0 OR s.id = ambito
    GROUP BY s.id, s.nombre
    ORDER BY s.nombre;
END//
DELIMITER ;
