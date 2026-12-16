<?php /** @var string $next */ /** @var string $correo */ /** @var bool $enviado */ ?>
<section class="pagina">
  <div class="wrap" style="max-width:560px">
    <p class="kicker">Cuenta de cliente</p>
    <h1>Entra a tu cuenta</h1>
    <p class="sub">Para pedir contacto con un maestro necesitas una cuenta con correo verificado. Así ambos saben con quién hablan.</p>

    <?php if ($enviado): ?>
      <div class="flash" role="status">Si ese correo tiene cuenta, te enviamos un enlace de acceso. Revisa también la carpeta de spam.</div>
    <?php endif; ?>

    <form class="form" method="post" action="/cuenta/entrar">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="next" value="<?= e($next) ?>">
      <div class="campo">
        <label for="correo">Tu correo</label>
        <input id="correo" name="correo" type="email" required maxlength="190" autocomplete="email" value="<?= e($correo) ?>" placeholder="tu@correo.com">
      </div>
      <button class="btn solid" type="submit">Enviar enlace de acceso</button>
    </form>

    <p style="margin-top:18px">¿No tienes cuenta? <a href="/cuenta/registro?next=<?= e(rawurlencode($next)) ?>">Crea una gratis</a>.</p>
    <p class="nota">Sin contraseñas: te enviamos un enlace de un solo uso. Vence en 60 minutos.</p>
  </div>
</section>
