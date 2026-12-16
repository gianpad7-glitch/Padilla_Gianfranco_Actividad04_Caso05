<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$dir = __DIR__ . '/../config/';
$cfg = require is_file($dir . 'local.php') ? $dir . 'local.php' : $dir . 'ejemplo.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = new mysqli($cfg['host'], $cfg['usuario'], $cfg['clave'], $cfg['base'], $cfg['port']);
    $db->set_charset('utf8mb4');
    $db->query('START TRANSACTION READ ONLY');
    $esquema = $db->query('SELECT DATABASE() AS nombre')->fetch_assoc();
    $consulta = $db->prepare(
        "SELECT e.codigo,e.revision_id,e.publicada_id,v.id,v.numero,v.estado,v.huella,
                (SELECT COUNT(*) FROM votos w WHERE w.version_id = v.id) AS votos,
                (SELECT COUNT(*) FROM movimientos m WHERE m.version_id = v.id) AS movimientos
         FROM expedientes e JOIN versiones v ON v.expediente_id = e.id
         WHERE e.codigo = ? ORDER BY v.numero"
    );
    $codigo = 'E-09';
    $consulta->bind_param('s', $codigo);
    $consulta->execute();
    $filas = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();

    $cuenta = (int) $db->query("SELECT id FROM cuentas WHERE usuario = 'auditoria'")->fetch_assoc()['id'];
    $resumen = $db->prepare('CALL resumen_portal(?,?,?)');
    $espacio = 0;
    $estado = '';
    $resumen->bind_param('iis', $cuenta, $espacio, $estado);
    $resumen->execute();
    $auditoria = $resumen->get_result()->fetch_all(MYSQLI_ASSOC);
    $resumen->close();
    $db->rollback();

    echo json_encode(
        ['esquema' => $esquema['nombre'], 'expediente' => $filas, 'resumen_auditoria' => $auditoria],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    ), PHP_EOL;
} catch (mysqli_sql_exception $error) {
    fwrite(STDERR, 'No se pudo consultar la base de pruebas. ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
