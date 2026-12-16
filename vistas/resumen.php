<div class="tabla"><table>
<thead><tr><?php foreach ($columnas as $titulo): ?><th><?= h($titulo) ?></th><?php endforeach; ?></tr></thead>
<tbody><?php foreach ($filas as $fila): ?>
<tr><?php foreach ($columnas as $clave => $titulo): ?><td><?= h($fila[$clave]) ?></td><?php endforeach; ?></tr>
<?php endforeach; ?></tbody>
</table></div>
