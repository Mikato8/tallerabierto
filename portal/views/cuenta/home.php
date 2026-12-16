<?php /** @var array $cliente */ /** @var array $contactos */ /** @var array $errores */ ?>
<section class="pagina">
  <div class="wrap" style="max-width:760px">
    <p class="kicker">Cuenta de cliente</p>
    <h1>Mi cuenta</h1>
    <p class="sub">Hola, <?= e($cliente['nombre']) ?>. Tu correo está verificado y tus solicitudes quedan registradas.</p>

    <div class="cuenta-box" style="margin-bottom:20px">
      <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;justify-content:space-between">
        <div>
          <span class="badge-verif">Correo verificado</span>
          <p style="margin:8px 0 0;font-size:13px;color:var(--suave)"><b><?= e($cliente['correo']) ?></b> · miembro desde <?= e(fecha_mes($cliente['creado_en'])) ?></p>
        </div>
        <form method="post" action="/cuenta/salir">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <button class="btn" type="submit">Cerrar sesión</button>
        </form>
      </div>
    </div>

    <?php if ($errores !== []): ?>
      <div class="flash error" role="alert" style="margin:0 0 18px">
        <?php foreach ($errores as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <h2>Mis solicitudes</h2>
    <?php if ($contactos === []): ?>
      <p class="nota">Todavía no has pedido contacto. <a href="/buscar">Busca un oficio</a> y pide contacto desde la ficha del maestro.</p>
    <?php else: ?>
      <?php foreach ($contactos as $c): ?>
        <div class="solicitud">
          <div>
            <b><a href="/taller/<?= e($c['taller_slug']) ?>"><?= e($c['taller']) ?></a></b>
            <div class="fecha"><?= e($c['oficio']) ?> · <?= e(fecha_mes($c['creado_en'])) ?></div>
            <?php if (!empty($c['mensaje'])): ?><p style="margin:6px 0 0"><?= e($c['mensaje']) ?></p><?php endif; ?>
          </div>
          <span class="pill <?= $c['estado'] === 'nueva' ? 'publicado' : ($c['estado'] === 'cerrada' ? '' : 'pendiente') ?>"><?= e($c['estado']) ?></span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <h2 style="margin-top:34px">Mis datos</h2>
    <form class="form" method="post" action="/cuenta">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="campo">
        <label for="nombre">Tu nombre</label>
        <input id="nombre" name="nombre" required minlength="3" maxlength="120" autocomplete="name" value="<?= e($cliente['nombre']) ?>">
      </div>
      <div class="campo">
        <label for="telefono">Tu WhatsApp</label>
        <input id="telefono" name="telefono" required inputmode="tel" pattern="[0-9+\s-]{10,15}" maxlength="15" autocomplete="tel" value="<?= e($cliente['telefono'] ?? '') ?>">
        <span class="ayuda">Solo lo compartimos con el maestro cuando pides contacto.</span>
      </div>
      <div class="campo">
        <label>Correo</label>
        <input value="<?= e($cliente['correo']) ?>" disabled>
        <span class="ayuda">El correo es el de tu cuenta verificada. Si necesitas cambiarlo, escríbenos.</span>
      </div>
      <button class="btn solid" type="submit">Guardar cambios</button>
    </form>
  </div>
</section>
