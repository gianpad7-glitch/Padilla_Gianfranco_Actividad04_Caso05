<?php
declare(strict_types=1);

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
header('Cache-Control: no-store');
header('Content-Type: text/html; charset=UTF-8');

foreach (['RepositorioPDO', 'ServicioCaso', 'ReporteCaso', 'Controlador'] as $clase) {
    require __DIR__ . '/../src/' . $clase . '.php';
}
$token = $_SESSION['token'] ??= bin2hex(random_bytes(32));
$usuario = $_SESSION['cuenta'] ?? null;
$mensaje = $_SESSION['mensaje'] ?? '';
unset($_SESSION['mensaje']);

try {
    $dir = __DIR__ . '/../config/';
    $cfg = require is_file($dir . 'local.php') ? $dir . 'local.php' : $dir . 'ejemplo.php';
    $pdo = new PDO(
        "mysql:host={$cfg['host']};port={$cfg['port']};dbname={$cfg['base']};charset=utf8mb4",
        $cfg['usuario'], $cfg['clave'],
        [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
    $controlador = new Controlador(new ServicioCaso(new RepositorioPDO($pdo)));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $controlador->procesarPost($usuario, $token);
    }
    $controlador->mostrar($usuario, $token, '', $mensaje);
} catch (ErrorCaso $error) {
    http_response_code($error->getCode());
    // Al fallar un POST, el panel GET vuelve a mostrar los datos confirmados.
    $_GET = [];
    $controlador->mostrar($usuario, $token, $error->getMessage());
} catch (PDOException $error) {
    error_log($error->getMessage());
    http_response_code(500);
    $error = '500 · No se pudo completar la operación. Si inició una transacción, sus escrituras se revirtieron.';
    require __DIR__ . '/../vistas/error.php';
}
