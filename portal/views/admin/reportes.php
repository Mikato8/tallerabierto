<?php
/** @var array<int,array<string,mixed>> $reportes */
/** @var array{total:int,nuevos:int,revisados:int,resueltos:int,descartados:int} $conteos */
/** @var string $estado */
/** @var string $motivo */
$urlFiltro = static function (string $estado, string $motivo): string {
    $q = [];
    if ($estado !== 'todos') $q['estado'] = $estado;
    if ($motivo !== 'todos') $q['motivo'] = $motivo;
    return '/admin/reportes' . ($q !== [] ? '?' . http_build_query($q) : '');
};
$estados = ['todos' => 'Todos', 'nuevo' => 'Nuevos', 'revisado' => 'En revisión', 'resuelto' => 'Resueltos', 'descartado' => 'Descartados'];
$conteoPorEstado = ['todos' => $conteos['total'], 'nuevo' => $conteos['nuevos'], 'revisado' => $conteos['revisados'], 'resuelto' => $conteos['resueltos'], 'descartado' => $conteos['descartados']];
?>
<section style="padding:clamp(28px,4vw,48px) 0">
  <div class="wrap">
    <p class="kicker">Moderación</p>
    <h1 style="font-size:clamp(30px,4vw,42px);margin:8px 0 6px">Reportes de usuarios</h1>
    <p style="color:var(--suave);margin-bottom:18px;font-size:14.5px">Alertas enviadas por clientes, maestros y visitantes sobre perfiles, fotos, servicios o cuentas. Cada reporte nuevo llega también a <b>informes@tallerabierto.mx</b>.</p>

    <div class="stats">
      <div class="stat"><span class="n"><?= (int) $conteos['nuevos'] ?></span><span class="l">Nuevos</span></div>
      <div class="stat"><span class="n"><?= (int) $conteos['revisados'] ?></span><span class="l">En revisión</span></div>
      <div class="stat"><span class="n"><?= (int) $conteos['resueltos'] ?></span><span class="l">Resueltos</span></div>
      <div class="stat"><span class="n"><?= (int) $conteos['descartados'] ?></span><span class="l">Descartados</span></div>
    </div>

    <div class="filtros" style="margin-top:16px">
      <?php foreach ($estados as $clave => $etiqueta): ?>
        <a class="btn<?= $estado === $clave ? ' solid' : '' ?>" style="padding:7px 11px;font-size:12.5px" href="<?= e($urlFiltro($clave, $motivo)) ?>"><?= e($etiqueta) ?> (<?= (int) $conteoPorEstado[$clave] ?>)</a>
      <?php endforeach; ?>
    </div>

    <form method="get" action="/admin/reportes" class="filtros" style="margin-top:10px">
      <input type="hidden" name="estado" value="<?= e($estado) ?>">
      <div class="campo">
        <label for="motivo">Motivo</label>
        <select id="motivo" name="motivo" onchange="this.form.submit()">
          <option value="todos">Todos los motivos</option>
          <?php foreach (motivos_reporte() as $clave => $etiqueta): ?>
            <option value="<?= e($clave) ?>"<?= $motivo === $clave ? ' selected' : '' ?>><?= e($etiqueta) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <noscript><button class="btn" type="submit" style="padding:9px 14px;font-size:13px">Filtrar</button></noscript>
    </form>

    <?php if ($reportes === []): ?>
      <div class="vacio" style="margin-top:20px;padding:26px"><p>No hay reportes con esos filtros. Cuando un usuario reporte algo, aparecerá aquí y te llegará un correo.</p></div>
    <?php else: ?>
      <div style="overflow-x:auto;margin-top:18px">
        <table class="tabla">
          <thead><tr><th>Reporte</th><th>Objetivo</th><th>Motivo</th><th>Reporta</th><th>Estado</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($reportes as $r): ?>
            <?php
              $esTaller = $r['tipo_objetivo'] === 'taller';
              $objetivo = $esTaller ? (string) ($r['taller_nombre'] ?? $r['objetivo_nombre']) : (string) ($r['usuario_nombre'] ?? $r['objetivo_nombre']);
              $reportante = $r['reportero_usuario'] ?: ($r['reportero_taller'] ? 'Maestro: ' . $r['reportero_taller'] : ($r['correo_reportante'] ?: 'Anónimo'));
            ?>
            <tr>
              <td><b>#<?= (int) $r['id'] ?></b><br><span class="mini"><?= e(date('d/m/Y H:i', strtotime((string) $r['creado_en']))) ?></span></td>
              <td>
                <?php if ($esTaller && !empty($r['taller_slug'])): ?>
                  <a href="/taller/<?= e($r['taller_slug']) ?>" target="_blank" rel="noopener"><?= e($objetivo) ?></a><br><span class="mini">Taller · <?= e($r['taller_estado'] ?? '') ?></span>
                <?php else: ?>
                  <b><?= e($objetivo) ?></b><br><span class="mini"><?= $esTaller ? 'Taller' : 'Cuenta de cliente' ?><?= !empty($r['usuario_estado']) ? ' · ' . e($r['usuario_estado']) : '' ?></span>
                <?php endif; ?>
              </td>
              <td><b><?= e(etiqueta_motivo_reporte((string) $r['motivo'])) ?></b><br><span class="mini"><?= e(objetos_reporte()[(string) $r['objeto']] ?? $r['objeto']) ?></span></td>
              <td class="mini"><?= e($reportante) ?></td>
              <td><span class="pill <?= e($r['estado']) ?>"><?= e(etiqueta_estado_reporte((string) $r['estado'])) ?></span></td>
              <td><a class="btn-chico" href="/admin/reportes/<?= (int) $r['id'] ?>">Revisar →</a></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</section>
