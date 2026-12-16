<?php
/** @var array<string,mixed> $reporte */
$esTaller = $reporte['tipo_objetivo'] === 'taller';
$tallerExiste = $esTaller && !empty($reporte['taller_id']);
$usuarioExiste = !$esTaller && !empty($reporte['usuario_id']);
$objetivoExiste = $tallerExiste || $usuarioExiste;
$reportante = 'Anónimo';
if (!empty($reporte['reportero_usuario'])) {
    $reportante = (string) $reporte['reportero_usuario'] . ' · ' . (string) ($reporte['reportero_usuario_correo'] ?? '');
} elseif (!empty($reporte['reportero_taller'])) {
    $reportante = 'Maestro: ' . (string) $reporte['reportero_taller'] . ' · ' . (string) ($reporte['reportero_taller_correo'] ?? '');
}
?>
<section style="padding:clamp(28px,4vw,48px) 0">
  <div class="wrap">
    <p style="margin:0 0 12px"><a class="mini" href="/admin/reportes">← Todos los reportes</a></p>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:16px">
      <div>
        <p class="kicker">Reporte #<?= (int) $reporte['id'] ?></p>
        <h1 style="font-size:clamp(28px,3.6vw,40px);margin:6px 0 8px"><?= e(etiqueta_motivo_reporte((string) $reporte['motivo'])) ?></h1>
        <p style="color:var(--suave);margin:0;font-size:14px">Recibido el <?= e(date('d/m/Y H:i', strtotime((string) $reporte['creado_en']))) ?> · <span class="pill <?= e($reporte['estado']) ?>"><?= e(etiqueta_estado_reporte((string) $reporte['estado'])) ?></span></p>
      </div>
      <a class="btn" href="/admin/reportes" style="padding:9px 14px;font-size:13px">Ver todos</a>
    </div>

    <div class="reporte-detalle">
      <div>
        <div class="cuenta-box" style="margin-bottom:18px">
          <h2 style="margin-top:0;font-size:20px">Detalle del reporte</h2>
          <table class="tabla" style="margin:0">
            <tbody>
              <tr><td style="width:34%"><b>Motivo</b></td><td><?= e(etiqueta_motivo_reporte((string) $reporte['motivo'])) ?></td></tr>
              <tr><td><b>Qué reporta</b></td><td><?= e(objetos_reporte()[(string) $reporte['objeto']] ?? (string) $reporte['objeto']) ?></td></tr>
              <tr><td><b>Reporta</b></td><td><?= e($reportante) ?><?php if (!empty($reporte['correo_reportante']) && !str_contains($reportante, (string) $reporte['correo_reportante'])): ?><br><span class="mini">Contacto: <?= e($reporte['correo_reportante']) ?></span><?php endif; ?></td></tr>
              <tr><td><b>Descripción</b></td><td><?= nl2br(e($reporte['detalle'] ?: '—')) ?></td></tr>
              <?php if (!empty($reporte['accion'])): ?><tr><td><b>Acción aplicada</b></td><td><code><?= e($reporte['accion']) ?></code> · <?= e($reporte['resuelto_en'] ? date('d/m/Y H:i', strtotime((string) $reporte['resuelto_en'])) : '') ?></td></tr><?php endif; ?>
              <?php if (!empty($reporte['nota_admin'])): ?><tr><td><b>Nota interna</b></td><td><?= nl2br(e($reporte['nota_admin'])) ?></td></tr><?php endif; ?>
            </tbody>
          </table>
        </div>

        <div class="cuenta-box">
          <h2 style="margin-top:0;font-size:20px">Acciones de moderación</h2>
          <?php if (!$objetivoExiste): ?>
            <p class="nota" style="margin-top:0">El objetivo de este reporte ya no existe en la base (pudo eliminarse). Solo puedes revisar, resolver o descartar.</p>
          <?php endif; ?>
          <form method="post" action="/admin/reportes/<?= (int) $reporte['id'] ?>/accion">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <div class="campo">
              <label for="nota">Nota interna (opcional)</label>
              <textarea id="nota" name="nota" maxlength="2000" placeholder="Qué revisaste, qué evidencia viste, con quién hablaste…"><?= e($reporte['nota_admin'] ?? '') ?></textarea>
            </div>
            <p class="mini" style="margin:6px 0 10px">La nota se guarda con el reporte y no se muestra al usuario reportado.</p>
            <div class="reporte-acciones">
              <?php if (!in_array($reporte['estado'], ['revisado', 'resuelto', 'descartado'], true)): ?>
                <button class="btn-chico" name="accion" value="revisar" type="submit">Marcar en revisión</button>
              <?php endif; ?>
              <?php if ($reporte['estado'] !== 'resuelto' && $reporte['estado'] !== 'descartado'): ?>
                <button class="btn-chico ok" name="accion" value="resolver" type="submit">Resolver sin acción</button>
                <button class="btn-chico" name="accion" value="descartar" type="submit" onclick="return confirm('¿Descartar este reporte?')">Descartar</button>
              <?php endif; ?>
            </div>

            <?php if ($tallerExiste): ?>
              <hr style="border:0;border-top:1px solid var(--linea);margin:18px 0 12px">
              <p class="mini" style="margin:0 0 8px"><b>SOBRE EL TALLER</b> · estado actual: <?= e($reporte['taller_estado'] ?? '—') ?></p>
              <div class="reporte-acciones">
                <?php if (in_array($reporte['taller_estado'] ?? '', ['publicado', 'pendiente'], true)): ?>
                  <button class="btn-chico" name="accion" value="pausar_taller" type="submit" onclick="return confirm('¿Pausar este perfil? Se ocultará del directorio.')">Pausar perfil</button>
                  <button class="btn-chico no" name="accion" value="baja_taller" type="submit" onclick="return confirm('¿Dar de baja este perfil? Se ocultará del directorio.')">Dar de baja</button>
                <?php endif; ?>
                <?php if (in_array($reporte['taller_estado'] ?? '', ['pausado', 'rechazado'], true)): ?>
                  <button class="btn-chico ok" name="accion" value="reactivar_taller" type="submit" onclick="return confirm('¿Reactivar y publicar este perfil?')">Reactivar perfil</button>
                <?php endif; ?>
                <?php if (!empty($reporte['taller_foto'])): ?>
                  <button class="btn-chico no" name="accion" value="quitar_foto" type="submit" onclick="return confirm('¿Quitar la foto de portada? Se borrará del servidor.')">Quitar portada</button>
                <?php endif; ?>
                <?php if (!empty($reporte['taller_logo'])): ?>
                  <button class="btn-chico no" name="accion" value="quitar_logo" type="submit" onclick="return confirm('¿Quitar el logo? Se borrará del servidor.')">Quitar logo</button>
                <?php endif; ?>
              </div>
            <?php elseif ($usuarioExiste): ?>
              <hr style="border:0;border-top:1px solid var(--linea);margin:18px 0 12px">
              <p class="mini" style="margin:0 0 8px"><b>SOBRE LA CUENTA</b> · estado actual: <?= e($reporte['usuario_estado'] ?? '—') ?></p>
              <div class="reporte-acciones">
                <?php if (($reporte['usuario_estado'] ?? '') !== 'suspendido'): ?>
                  <button class="btn-chico no" name="accion" value="suspender_usuario" type="submit" onclick="return confirm('¿Suspender y dar de baja esta cuenta? No podrá entrar ni pedir contacto.')">Suspender / dar de baja</button>
                <?php else: ?>
                  <button class="btn-chico ok" name="accion" value="reactivar_usuario" type="submit" onclick="return confirm('¿Reactivar esta cuenta?')">Reactivar cuenta</button>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </form>
        </div>
      </div>

      <aside>
        <div class="cuenta-box" style="margin-bottom:18px">
          <h2 style="margin-top:0;font-size:20px"><?= $esTaller ? 'Taller reportado' : 'Cuenta reportada' ?></h2>
          <?php if ($tallerExiste): ?>
            <p style="margin:0 0 6px"><b><a href="/taller/<?= e($reporte['taller_slug']) ?>" target="_blank" rel="noopener"><?= e($reporte['taller_nombre']) ?></a></b></p>
            <p class="mini" style="margin:0 0 10px"><?= e($reporte['taller_oficio'] ?? '') ?> · <?= e($reporte['taller_colonia'] ?? '') ?>, <?= e($reporte['taller_municipio'] ?? '') ?></p>
            <p style="margin:0 0 6px"><span class="pill <?= e($reporte['taller_estado'] ?? '') ?>"><?= e($reporte['taller_estado'] ?? '') ?></span><?php if (!empty($reporte['taller_demo'])): ?><span class="pill demo">ejemplo</span><?php endif; ?></p>
            <?php if (!empty($reporte['taller_foto'])): ?>
              <p class="mini" style="margin:12px 0 4px">Foto de portada:</p>
              <img class="reporte-foto" src="<?= e((string) foto_url($reporte['taller_foto'])) ?>" alt="Foto de portada de <?= e($reporte['taller_nombre']) ?>">
            <?php endif; ?>
            <?php if (!empty($reporte['taller_logo'])): ?>
              <p class="mini" style="margin:12px 0 4px">Logo:</p>
              <img class="reporte-foto" style="max-width:160px;background:#fff" src="<?= e((string) foto_url($reporte['taller_logo'])) ?>" alt="Logo de <?= e($reporte['taller_nombre']) ?>">
            <?php endif; ?>
            <p style="margin:12px 0 0;font-size:13px">WhatsApp: <?= e($reporte['taller_whatsapp'] ?: '—') ?><br>Correo: <?= e($reporte['taller_correo'] ?: '—') ?></p>
            <p style="margin:10px 0 0;font-size:13px;color:var(--suave)"><?= e(mb_substr((string) ($reporte['taller_descripcion'] ?? ''), 0, 220)) ?></p>
            <p style="margin:12px 0 0"><a class="btn-chico" href="/admin/talleres" target="_blank" rel="noopener">Ver en talleres</a></p>
          <?php elseif ($usuarioExiste): ?>
            <p style="margin:0 0 6px"><b><?= e($reporte['usuario_nombre']) ?></b></p>
            <p class="mini" style="margin:0 0 6px"><span class="pill <?= e($reporte['usuario_estado'] ?? '') ?>"><?= e($reporte['usuario_estado'] ?? '') ?></span><?php if (!empty($reporte['usuario_verificado_en'])): ?><span class="pill publicado">correo verificado</span><?php endif; ?></p>
            <p style="margin:10px 0 0;font-size:13px">Correo: <a href="mailto:<?= e($reporte['usuario_correo']) ?>"><?= e($reporte['usuario_correo']) ?></a><br>WhatsApp: <?= e($reporte['usuario_telefono'] ?? '—') ?><br>Miembro desde: <?= e($reporte['usuario_creado_en'] ? date('d/m/Y', strtotime((string) $reporte['usuario_creado_en'])) : '—') ?></p>
            <p class="mini" style="margin:12px 0 0">Las cuentas de cliente no tienen perfil público; se vinculan a solicitudes de contacto.</p>
          <?php else: ?>
            <p class="mini" style="margin:0">Objetivo eliminado o no disponible.</p>
          <?php endif; ?>
        </div>
        <div class="cuenta-box">
          <h2 style="margin-top:0;font-size:18px">Registro</h2>
          <p class="mini" style="margin:0 0 6px">Reporte #<?= (int) $reporte['id'] ?> · <?= e(etiqueta_estado_reporte((string) $reporte['estado'])) ?></p>
          <p class="mini" style="margin:0">Creado: <?= e(date('d/m/Y H:i', strtotime((string) $reporte['creado_en']))) ?><br>
          Revisado: <?= e($reporte['revisado_en'] ? date('d/m/Y H:i', strtotime((string) $reporte['revisado_en'])) : '—') ?><br>
          Resuelto: <?= e($reporte['resuelto_en'] ? date('d/m/Y H:i', strtotime((string) $reporte['resuelto_en'])) : '—') ?></p>
        </div>
      </aside>
    </div>
  </div>
</section>
