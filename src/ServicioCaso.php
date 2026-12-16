<?php
declare(strict_types=1);

final class ErrorCaso extends RuntimeException
{
}

final class ServicioCaso
{
    public function __construct(private RepositorioCaso $repo)
    {
    }

    public function cuenta(string $usuario): array
    {
        return $this->repo->filas('SELECT * FROM cuentas WHERE usuario = ?', [$usuario])[0] ?? [];
    }

    public function roles(int $cuenta, int $espacio): array
    {
        return array_column($this->repo->filas(
            'SELECT rol FROM permisos WHERE cuenta_id = ? AND espacio_id = ?', [$cuenta, $espacio]
        ), 'rol');
    }

    public function autorizar(int $cuenta, int $espacio, string $rol): void
    {
        if (!in_array($rol, $this->roles($cuenta, $espacio), true)) {
            throw new ErrorCaso('403 · Tu cuenta no tiene permiso en el ámbito del recurso.', 403);
        }
    }

    public function expedientes(int $cuenta): array
    {
        return $this->repo->filas(
            'SELECT e.*, s.nombre AS espacio FROM expedientes e JOIN espacios s ON s.id = e.espacio_id
             WHERE EXISTS (SELECT 1 FROM permisos p WHERE p.cuenta_id = ? AND p.espacio_id = s.id)
             ORDER BY e.codigo', [$cuenta]
        );
    }

    private function expediente(int $id, bool $bloquear = false): array
    {
        $fila = $this->repo->filas(
            'SELECT * FROM expedientes WHERE id = ?' . ($bloquear ? ' FOR UPDATE' : ''), [$id]
        )[0] ?? null;
        if (!$fila) {
            throw new ErrorCaso('Expediente no encontrado.', 404);
        }
        return $fila;
    }

    private function version(int $id): array
    {
        $fila = $this->repo->filas('SELECT * FROM versiones WHERE id = ?', [$id])[0] ?? null;
        if (!$fila) {
            throw new ErrorCaso('Versión no encontrada.', 404);
        }
        return $fila;
    }

    private function atomico(callable $operacion): void
    {
        $this->repo->iniciar();
        try {
            $operacion();
            $this->repo->confirmar();
        } catch (Throwable $error) {
            $this->repo->revertir();
            throw $error;
        }
    }

    private function movimiento(int $id, int $actor, string $accion, ?string $detalle = null): void
    {
        $this->repo->escribir(
            'INSERT INTO movimientos (version_id,actor_id,accion,detalle) VALUES (?,?,?,?)',
            [$id, $actor, $accion, $detalle]
        );
    }

    private function estado(int $id, int $actor, string $estado, ?string $detalle = null): void
    {
        $this->repo->escribir('UPDATE versiones SET estado = ? WHERE id = ?', [$estado, $id]);
        $this->movimiento($id, $actor, $estado, $detalle);
    }

    public function enviar(int $id, int $actor, string $contenido): void
    {
        $e = $this->expediente($id);
        $this->autorizar($actor, (int) $e['espacio_id'], 'editor');
        $this->atomico(function () use ($id, $actor, $contenido) {
            $e = $this->expediente($id, true);
            $this->autorizar($actor, (int) $e['espacio_id'], 'editor');
            $n = $this->repo->filas(
                'SELECT COALESCE(MAX(numero), 0) + 1 AS siguiente FROM versiones WHERE expediente_id = ?', [$id]
            )[0]['siguiente'];
            if ($e['revision_id'] !== null) {
                $this->estado((int) $e['revision_id'], $actor, 'Sustituida');
            }
            $this->repo->escribir(
                "INSERT INTO versiones (expediente_id,numero,autor_id,contenido,huella,estado)
                 VALUES (?,?,?,?,?,'En revisión')",
                [$id, $n, $actor, $contenido, hash('sha256', $contenido)]
            );
            $version = $this->repo->ultimoId();
            $this->movimiento($version, $actor, 'En revisión');
            $this->repo->escribir('UPDATE expedientes SET revision_id = ? WHERE id = ?', [$version, $id]);
        });
    }

    public function resolverRevision(int $id, int $actor, string $decision, ?string $motivo): void
    {
        $v = $this->version($id);
        $expediente = (int) $v['expediente_id'];
        $e = $this->expediente($expediente);
        $this->autorizar($actor, (int) $e['espacio_id'], 'revisor');
        $this->atomico(function () use ($id, $actor, $decision, $motivo, $expediente) {
            // Las operaciones de un expediente adquieren primero el mismo bloqueo.
            $e = $this->expediente($expediente, true);
            $v = $this->version($id);
            $this->autorizar($actor, (int) $e['espacio_id'], 'revisor');
            if ((int) $e['revision_id'] !== $id || $v['estado'] !== 'En revisión') {
                throw new ErrorCaso('409 · La versión solicitada ya no está vigente en revisión.', 409);
            }
            if ((int) $v['autor_id'] === $actor) {
                throw new ErrorCaso('409 · El autor no puede votar su propia versión.', 409);
            }
            if ($this->repo->filas(
                'SELECT 1 FROM votos WHERE version_id = ? AND revisor_id = ?', [$id, $actor]
            )) {
                throw new ErrorCaso('409 · Esta cuenta ya votó esta versión.', 409);
            }

            $this->repo->escribir(
                'INSERT INTO votos (version_id,revisor_id,decision,motivo) VALUES (?,?,?,?)',
                [$id, $actor, $decision, $motivo]
            );
            $this->movimiento($id, $actor, 'Voto registrado', $decision);
            if ($decision === 'Rechazar') {
                $this->estado($id, $actor, 'Rechazada', $motivo);
                $this->repo->escribir('UPDATE expedientes SET revision_id = NULL WHERE id = ?', [$expediente]);
                return;
            }
            $total = $this->repo->filas(
                "SELECT COUNT(*) AS total FROM votos WHERE version_id = ? AND decision = 'Aprobar'", [$id]
            )[0]['total'];
            if ((int) $total < (int) $e['minimo']) {
                return;
            }
            if ($e['publicada_id'] !== null) {
                $this->estado((int) $e['publicada_id'], $actor, 'Sustituida');
            }
            $this->estado($id, $actor, 'Publicada');
            $this->repo->escribir(
                'UPDATE expedientes SET revision_id = NULL, publicada_id = ? WHERE id = ?', [$id, $expediente]
            );
        });
    }

    public function retirar(int $id, int $actor, string $motivo): void
    {
        $v = $this->version($id);
        $expediente = (int) $v['expediente_id'];
        $e = $this->expediente($expediente);
        $this->autorizar($actor, (int) $e['espacio_id'], 'revisor');
        $this->atomico(function () use ($id, $actor, $motivo, $expediente) {
            $e = $this->expediente($expediente, true);
            $this->autorizar($actor, (int) $e['espacio_id'], 'revisor');
            if ((int) $e['publicada_id'] !== $id || $this->version($id)['estado'] !== 'Publicada') {
                throw new ErrorCaso('409 · La versión solicitada no es la publicación visible.', 409);
            }
            $this->estado($id, $actor, 'Retirada', $motivo);
            $this->repo->escribir('UPDATE expedientes SET publicada_id = NULL WHERE id = ?', [$expediente]);
        });
    }

    public function historial(int $id): array
    {
        $versiones = $this->repo->filas(
            'SELECT v.*, c.nombre AS autor FROM versiones v JOIN cuentas c ON c.id = v.autor_id
             WHERE v.expediente_id = ? ORDER BY v.numero DESC', [$id]
        );
        $votos = $this->repo->filas(
            'SELECT v.numero, w.*, c.nombre FROM votos w JOIN versiones v ON v.id = w.version_id
             JOIN cuentas c ON c.id = w.revisor_id WHERE v.expediente_id = ? ORDER BY w.registrado_en, w.revisor_id', [$id]
        );
        $movimientos = $this->repo->filas(
            'SELECT v.numero, m.*, c.nombre FROM movimientos m JOIN versiones v ON v.id = m.version_id
             JOIN cuentas c ON c.id = m.actor_id WHERE v.expediente_id = ? ORDER BY m.id DESC', [$id]
        );
        return compact('versiones', 'votos', 'movimientos');
    }

    public function visibles(): array
    {
        return $this->repo->filas(
            "SELECT e.codigo,e.titulo,v.numero,v.contenido FROM expedientes e JOIN versiones v
             ON v.id = e.publicada_id AND v.expediente_id = e.id AND v.estado = 'Publicada' ORDER BY e.codigo"
        );
    }

    public function ambitosAuditoria(int $actor): array
    {
        return $this->repo->filas(
            "SELECT s.id,s.nombre FROM permisos p JOIN espacios s ON s.id = p.espacio_id
             WHERE p.cuenta_id = ? AND p.rol = 'auditoria' ORDER BY s.nombre", [$actor]
        );
    }

    public function resumen(int $actor, int $ambito, string $estado): array
    {
        if (!$this->ambitosAuditoria($actor)) {
            throw new ErrorCaso('403 · Esta cuenta no tiene ámbito de auditoría.', 403);
        }
        if ($ambito !== 0) {
            $this->autorizar($actor, $ambito, 'auditoria');
        }
        return $this->repo->filas('CALL resumen_portal(?,?,?)', [$actor, $ambito, $estado]);
    }
}
