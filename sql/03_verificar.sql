USE portal_aprobaciones_gianfranco_pruebas;
SELECT codigo, revision_id, publicada_id, minimo FROM expedientes WHERE id=9;
SELECT v.id, v.numero, u.usuario AS autor, v.estado, v.huella,
       (SELECT COUNT(*) FROM votos w WHERE w.version_id=v.id) AS votos
FROM versiones v JOIN cuentas u ON u.id=v.autor_id
WHERE v.expediente_id=9 ORDER BY v.numero;
SELECT v.numero, c.usuario AS revisor, w.decision, w.motivo
FROM votos w JOIN versiones v ON v.id=w.version_id JOIN cuentas c ON c.id=w.revisor_id
WHERE v.expediente_id=9 ORDER BY v.numero,w.revisor_id;
SELECT v.numero, c.usuario AS actor, m.accion, m.detalle, m.registrado_en
FROM movimientos m JOIN versiones v ON v.id=m.version_id JOIN cuentas c ON c.id=m.actor_id
WHERE v.expediente_id=9 ORDER BY m.id;
