<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portal editorial</title><link rel="stylesheet" href="estilo.css">
</head>
<body>
<header><nav>
    <a class="marca" href="index.php">Portal editorial</a>
    <?php if ($usuario): ?>
        <a href="index.php">Expedientes</a>
        <a href="?vista=publicadas">Publicaciones internas</a>
        <?php if ($ambitos): ?><a href="?vista=resumen">Auditoría</a><?php endif; ?>
        <form method="post" class="sesion">
            <span><?= h($usuario['nombre']) ?></span><input type="hidden" name="token" value="<?= h($token) ?>">
            <button name="accion" value="salir">Salir</button>
        </form>
    <?php endif; ?>
</nav></header>
<main>
    <?php if ($error): ?><p class="alerta" role="alert"><?= h($error) ?></p><?php endif; ?>
    <?php if ($mensaje): ?><p class="exito" role="status"><?= h($mensaje) ?></p><?php endif; ?>
    <?php if (!$usuario): ?>
        <section class="acceso">
            <h1>Iniciar sesión</h1>
            <form method="post" class="campos">
                <input type="hidden" name="token" value="<?= h($token) ?>">
                <label>Usuario<input name="usuario" autocomplete="username" required></label>
                <label>Contraseña<input name="clave" type="password" autocomplete="current-password" required></label>
                <button name="accion" value="entrar">Entrar</button>
            </form>
        </section>
    <?php elseif ($vista === 'publicadas'): ?>
        <h1>Publicaciones internas</h1>
        <?php if (!$visibles): ?><p>Sin publicaciones visibles.</p><?php endif; ?>
        <?php foreach ($visibles as $pub): ?>
            <section><h2><?= h($pub['codigo'] . ' · ' . $pub['titulo']) ?></h2>
                <p>Versión <?= h($pub['numero']) ?></p><pre><?= h($pub['contenido']) ?></pre>
            </section>
        <?php endforeach; ?>
    <?php elseif ($vista === 'resumen'): ?>
        <h1>Resumen de auditoría</h1>
        <section>
            <form method="get" class="fila">
                <input type="hidden" name="vista" value="resumen">
                <label>Espacio<select name="espacio">
                    <option value="0">Mi ámbito</option>
                    <?php foreach ($ambitos as $s): ?>
                        <option value="<?= h($s['id']) ?>" <?= (int) $s['id'] === $espacio ? 'selected' : '' ?>><?= h($s['nombre']) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Estado<select name="estado"><option value="">Todos</option>
                    <?php foreach (Controlador::ESTADOS as $opcion): ?>
                        <option <?= $opcion === $estado ? 'selected' : '' ?>><?= h($opcion) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <button>Consultar</button>
                <a href="<?= h('?' . http_build_query(['vista' => 'csv', 'espacio' => $espacio, 'estado' => $estado])) ?>">Exportar CSV</a>
            </form>
            <?php (new ReporteVista())->render($filas); ?>
        </section>
    <?php elseif ($exp): ?>
        <div class="cabecera">
            <div><p class="subtitulo"><?= h($exp['espacio']) ?></p><h1><?= h($exp['codigo'] . ' · ' . $exp['titulo']) ?></h1></div>
            <p>Revisores requeridos <strong><?= h($exp['minimo']) ?></strong></p>
        </div>
        <div class="fila expedientes"><?php foreach ($expedientes as $item): ?>
            <a href="?exp=<?= h($item['id']) ?>"><?= h($item['codigo'] . ' · ' . $item['espacio']) ?></a>
        <?php endforeach; ?></div>
        <?php $porId = array_column($historial['versiones'], null, 'id'); ?>
        <div class="columnas">
            <section><h2>En revisión</h2><p><?= $exp['revision_id'] ? 'Versión ' . h($porId[$exp['revision_id']]['numero']) : 'Sin revisión abierta' ?></p></section>
            <section><h2>Publicación visible</h2><p><?= $exp['publicada_id'] ? 'Versión ' . h($porId[$exp['publicada_id']]['numero']) : 'Sin publicación visible' ?></p></section>
        </div>
        <?php if (in_array('editor', $roles, true)): ?>
            <section><h2>Enviar versión</h2>
                <form method="post" enctype="multipart/form-data" class="campos">
                    <input type="hidden" name="token" value="<?= h($token) ?>">
                    <input type="hidden" name="id" value="<?= h($exp['id']) ?>">
                    <input type="hidden" name="volver" value="<?= h($exp['id']) ?>">
                    <label>Contenido de la nueva versión<textarea name="contenido" rows="3"></textarea></label>
                    <label>Archivo .txt UTF-8 (opcional, sustituye el texto)<input type="file" name="archivo" accept=".txt,text/plain"></label>
                    <button name="accion" value="enviar">Enviar versión</button>
                </form>
            </section>
        <?php endif; ?>
        <?php if (in_array('revisor', $roles, true)): ?>
            <section><h2>Resolver revisión</h2>
                <form method="post" class="fila">
                    <input type="hidden" name="token" value="<?= h($token) ?>">
                    <input type="hidden" name="volver" value="<?= h($exp['id']) ?>">
                    <label>ID de versión<input name="id" inputmode="numeric" value="<?= h($exp['revision_id']) ?>" required></label>
                    <label>Decisión<select name="decision"><option>Aprobar</option><option>Rechazar</option></select></label>
                    <label>Motivo si rechazas<input name="motivo" maxlength="500"></label>
                    <button name="accion" value="votar">Registrar decisión</button>
                </form>
            </section>
            <?php if ($exp['publicada_id']): ?>
                <section><h2>Retirar publicación</h2>
                    <form method="post" class="fila">
                        <input type="hidden" name="token" value="<?= h($token) ?>">
                        <input type="hidden" name="id" value="<?= h($exp['publicada_id']) ?>">
                        <input type="hidden" name="volver" value="<?= h($exp['id']) ?>">
                        <label>Motivo de retiro<input name="motivo" maxlength="500" required></label>
                        <button name="accion" value="retirar">Retirar versión visible</button>
                    </form>
                </section>
            <?php endif; ?>
        <?php endif; ?>
        <section><h2>Versiones</h2>
            <?php foreach ($historial['versiones'] as $v): ?>
                <details><summary>Versión <?= h($v['numero']) ?> · ID <?= h($v['id']) ?> · <?= h($v['estado']) ?> · <?= h($v['autor']) ?></summary>
                    <p>SHA-256 <code><?= h($v['huella']) ?></code></p><pre><?= h($v['contenido']) ?></pre>
                </details>
            <?php endforeach; ?>
        </section>
        <section><h2>Decisiones (<?= count($historial['votos']) ?>)</h2>
            <?php foreach ($historial['votos'] as $v): ?>
                <p>V<?= h($v['numero']) ?> · <?= h($v['nombre']) ?> · <?= h($v['decision']) ?><?= $v['motivo'] ? ' · ' . h($v['motivo']) : '' ?> · <?= h($v['registrado_en']) ?></p>
            <?php endforeach; ?>
        </section>
        <section><h2>Movimientos (<?= count($historial['movimientos']) ?>)</h2>
            <?php foreach ($historial['movimientos'] as $m): ?>
                <p>V<?= h($m['numero']) ?> · <?= h($m['nombre']) ?> · <?= h($m['accion']) ?><?= $m['detalle'] ? ' · ' . h($m['detalle']) : '' ?> · <?= h($m['registrado_en']) ?></p>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
