<?php
/** @var array<string,mixed> $taller */
/** @var array<int,array<string,mixed>> $contactos */
?>
<div class="panel-cabecera">
  <div>
    <p class="kicker">Solicitudes</p>
    <h1>Quién te está buscando.</h1>
    <p>Estos son los datos que dejaron para ti. Todas las solicitudes vienen de clientes con cuenta y correo verificado. Márcalas como contactadas o cerradas para llevar tu control.</p>
  </div>
</div>

<?php if ($contactos === []): ?>
  <div class="p-card"><p class="p-vacio">Todavía no hay solicitudes. Cuando alguien pida contacto desde tu perfil, aparecerá aquí.</p></div>
<?php else: ?>
  <div class="p-solicitudes">
    <?php foreach ($contactos as $c): ?>
      <article class="p-solicitud">
        <div class="p-solicitud-cab">
          <div>
            <b><?= e($c['nombre']) ?></b>
            <span class="pill <?= e($c['estado']) ?>"><?= e($c['estado']) ?></span>
            <?php if (!empty($c['correo_verificado_en'])): ?><span class="pill publicado">Cuenta verificada</span><?php endif; ?>
          </div>
          <small><?= e(fecha_mes($c['creado_en'])) ?></small>
        </div>
        <?php $correoCliente = (string) ($c['cuenta_correo'] ?? $c['correo_cliente'] ?? ''); ?>
        <?php if ($correoCliente !== ''): ?><p class="p-email" style="margin:6px 0 0;font-size:12.5px"><a href="mailto:<?= e($correoCliente) ?>"><?= e($correoCliente) ?></a></p><?php endif; ?>
        <?php if (!empty($c['mensaje'])): ?><p class="p-mensaje"><?= nl2br(e($c['mensaje'])) ?></p><?php endif; ?>
        <div class="p-solicitud-pie">
          <a class="btn wa" href="https://wa.me/52<?= e(preg_replace('/\D+/', '', (string) $c['telefono'])) ?>" rel="noopener" target="_blank">WhatsApp <?= e($c['telefono']) ?></a>
          <?php if (!empty($c['usuario_id'])): ?><a class="mini" style="margin-left:4px" href="/reportar?usuario=<?= (int) $c['usuario_id'] ?>">Reportar cliente</a><?php endif; ?>
          <form method="post" action="/panel/solicitudes" class="p-estado">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="contacto_id" value="<?= (int) $c['id'] ?>">
            <button class="btn-chico" name="estado" value="contactada" type="submit">Contactada</button>
            <button class="btn-chico ok" name="estado" value="cerrada" type="submit">Cerrada</button>
          </form>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
