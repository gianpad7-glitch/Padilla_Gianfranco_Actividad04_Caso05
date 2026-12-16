<?php
declare(strict_types=1);

function campo(array $origen, string $nombre): string
{
    $valor = $origen[$nombre] ?? '';
    if (!is_string($valor)) {
        throw new ErrorCaso('400 · Formato de entrada incorrecto.', 400);
    }
    return $valor;
}

function idValido(string $valor): int
{
    $id = filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
    if ($id === false) {
        throw new ErrorCaso('400 · Escribe un ID entero positivo.', 400);
    }
    return $id;
}

function motivoValido(string $motivo): string
{
    $motivo = trim($motivo);
    if (!preg_match('/\A.{1,500}\z/us', $motivo)) {
        throw new ErrorCaso('400 · Escribe un motivo de 1 a 500 caracteres.', 400);
    }
    return $motivo;
}

function h(mixed $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirigir(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

final class Controlador
{
    public const ESTADOS = ['En revisión', 'Publicada', 'Sustituida', 'Rechazada', 'Retirada'];

    public function __construct(private ServicioCaso $servicio)
    {
    }

    public function procesarPost(?array $usuario, string $token): never
    {
        $accion = campo($_POST, 'accion');
        if (!$usuario && $accion !== 'entrar') {
            redirigir('index.php');
        }
        if (!hash_equals($token, campo($_POST, 'token'))) {
            throw new ErrorCaso('403 · El formulario caducó. Abre la página de nuevo.', 403);
        }
        if ($accion === 'entrar') {
            $cuenta = $this->servicio->cuenta(trim(campo($_POST, 'usuario')));
            if (!$cuenta || !password_verify(campo($_POST, 'clave'), $cuenta['clave_hash'])) {
                throw new ErrorCaso('401 · Usuario o contraseña incorrectos.', 401);
            }
            session_regenerate_id(true);
            $_SESSION = ['cuenta' => ['id' => (int) $cuenta['id'], 'nombre' => $cuenta['nombre']]];
            redirigir('index.php');
        }
        if ($accion === 'salir') {
            $_SESSION = [];
            session_regenerate_id(true);
            redirigir('index.php');
        }

        $id = idValido(campo($_POST, 'id'));
        $actor = $usuario['id'];
        switch ($accion) {
            case 'enviar':
                $contenido = campo($_POST, 'contenido');
                $archivo = $_FILES['archivo'] ?? null;
                if ($archivo && $archivo['error'] !== UPLOAD_ERR_NO_FILE) {
                    if ($archivo['error'] !== UPLOAD_ERR_OK || $archivo['size'] > 200000
                        || !is_uploaded_file($archivo['tmp_name'])) {
                        throw new ErrorCaso('400 · El archivo debe pesar hasta 200 000 bytes.', 400);
                    }
                    $contenido = file_get_contents($archivo['tmp_name']);
                }
                if (!is_string($contenido) || trim($contenido) === '' || strlen($contenido) > 200000
                    || !preg_match('//u', $contenido) || str_contains($contenido, "\0")) {
                    throw new ErrorCaso('400 · Ingresa texto UTF-8 de hasta 200 000 bytes.', 400);
                }
                $this->servicio->enviar($id, $actor, $contenido);
                $_SESSION['mensaje'] = 'Nueva versión enviada. Su contenido y su huella quedaron registrados.';
                break;
            case 'votar':
                $decision = campo($_POST, 'decision');
                if (!in_array($decision, ['Aprobar', 'Rechazar'], true)) {
                    throw new ErrorCaso('400 · Selecciona una decisión válida.', 400);
                }
                $motivo = $decision === 'Rechazar' ? motivoValido(campo($_POST, 'motivo')) : null;
                $this->servicio->resolverRevision($id, $actor, $decision, $motivo);
                $_SESSION['mensaje'] = 'Decisión confirmada. Consulta el estado y el historial.';
                break;
            case 'retirar':
                $this->servicio->retirar($id, $actor, motivoValido(campo($_POST, 'motivo')));
                $_SESSION['mensaje'] = 'Publicación retirada. Su historial queda disponible.';
                break;
            default:
                throw new ErrorCaso('400 · Operación desconocida.', 400);
        }
        // Solo se conserva el expediente para el regreso visual. No autoriza operaciones.
        $volver = campo($_POST, 'volver');
        $destino = ctype_digit($volver) ? '?exp=' . $volver : '';
        redirigir('index.php' . $destino);
    }

    public function mostrar(?array $usuario, string $token, string $error = '', string $mensaje = ''): void
    {
        $expedientes = $exp = $roles = $ambitos = $historial = $filas = $visibles = [];
        $espacio = 0;
        $estado = '';
        $vista = 'expediente';
        if ($usuario) {
            $vista = campo($_GET, 'vista') ?: 'expediente';
            $actor = $usuario['id'];
            $ambitos = $this->servicio->ambitosAuditoria($actor);
            $expedientes = $this->servicio->expedientes($actor);
            if ($vista === 'resumen' || $vista === 'csv') {
                $filtro = campo($_GET, 'espacio');
                $espacio = $filtro === '' || $filtro === '0' ? 0 : idValido($filtro);
                $estado = campo($_GET, 'estado');
                if ($estado !== '' && !in_array($estado, self::ESTADOS, true)) {
                    throw new ErrorCaso('400 · Estado de filtro inválido.', 400);
                }
                $filas = $this->servicio->resumen($actor, $espacio, $estado);
                if ($vista === 'csv') {
                    (new ReporteCsv())->render($filas);
                    return;
                }
            } elseif ($vista === 'publicadas') {
                $visibles = $this->servicio->visibles();
            } elseif ($vista === 'expediente') {
                $seleccion = campo($_GET, 'exp');
                $exp = $expedientes[0] ?? [];
                if ($seleccion !== '') {
                    $seleccion = idValido($seleccion);
                    $exp = array_column($expedientes, null, 'id')[$seleccion] ?? [];
                    if (!$exp) {
                        throw new ErrorCaso('403 · Expediente fuera de tu ámbito.', 403);
                    }
                }
                if ($exp) {
                    $roles = $this->servicio->roles($actor, (int) $exp['espacio_id']);
                    $historial = $this->servicio->historial((int) $exp['id']);
                }
            }
        }
        require __DIR__ . '/../vistas/panel.php';
    }
}
