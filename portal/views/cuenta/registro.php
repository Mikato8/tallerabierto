<?php /** @var string $next */ /** @var string $correo */ /** @var bool $enviado */ /** @var array $datos */ /** @var array $errores */ ?>
<section class="pagina">
  <div class="wrap" style="max-width:620px">
    <p class="kicker">Cuenta de cliente</p>
    <h1>Crea tu cuenta gratis</h1>
    <p class="sub">Para pedir contacto con un maestro, ambos lados deben tener una cuenta verificada. Tú sabes a quién escribes y el maestro sabe quién lo contacta.</p>

    <?php if ($enviado): ?>
      <div class="cuenta-box">
        <span class="badge-verif">Revisa tu correo</span>
        <h2 style="margin-top:10px">Te enviamos un enlace de activación</h2>
        <p>Entra a <b><?= e($correo) ?></b> y abre el enlace para confirmar tu cuenta. Si no lo ves, revisa spam. El enlace vence en 48 horas.</p>
        <p style="margin-top:14px">
          <a class="btn solid" href="/cuenta/entrar?next=<?= e(rawurlencode($next)) ?>&correo=<?= e(rawurlencode($correo)) ?>">Ya confirmé, entrar</a>
          <a class="btn" href="/cuenta/registro?next=<?= e(rawurlencode($next)) ?>">Usar otro correo</a>
        </p>
      </div>
    <?php else: ?>
      <?php if ($errores !== []): ?>
        <div class="flash error" role="alert" style="margin:0 0 18px">
          <?php foreach ($errores as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="cuenta-box" style="margin-bottom:20px">
        <h2 style="margin-top:0">¿Por qué una cuenta?</h2>
        <ul class="lista-check">
          <li>El maestro sabe que la solicitud viene de una persona con correo confirmado.</li>
          <li>Tú ves que el perfil del maestro es real y tiene verificación por niveles.</li>
          <li>Puedes seguir tus solicitudes y tus datos desde tu cuenta.</li>
        </ul>
        <p class="nota" style="margin-bottom:0">No pedimos contraseña ni tarjeta. Solo tu nombre, correo y WhatsApp.</p>
      </div>

      <form class="form" method="post" action="/cuenta/registro">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="campo">
          <label for="nombre">Tu nombre</label>
          <input id="nombre" name="nombre" required minlength="3" maxlength="120" autocomplete="name" value="<?= e($datos['nombre'] ?? '') ?>">
        </div>
        <div class="campo">
          <label for="correo">Tu correo</label>
          <input id="correo" name="correo" type="email" required maxlength="190" autocomplete="email" value="<?= e($datos['correo'] ?? $correo) ?>" placeholder="tu@correo.com">
        </div>
        <div class="campo">
          <label for="telefono">Tu WhatsApp</label>
          <input id="telefono" name="telefono" required inputmode="tel" pattern="[0-9+\s-]{10,15}" maxlength="15" autocomplete="tel" value="<?= e($datos['telefono'] ?? '') ?>" placeholder="33 1234 5678">
          <span class="ayuda">Es el número por el que el maestro te responderá. Solo se lo compartimos cuando pides contacto.</span>
        </div>
        <button class="btn solid" type="submit">Crear mi cuenta</button>
        <p style="font-size:11.5px;color:var(--suave);margin-top:12px">Al crear tu cuenta aceptas el <a href="/aviso-de-privacidad">aviso de privacidad</a> y los <a href="/terminos">términos</a>.</p>
      </form>

      <p style="margin-top:18px">¿Ya tienes cuenta? <a href="/cuenta/entrar?next=<?= e(rawurlencode($next)) ?>">Entra aquí</a>.</p>
    <?php endif; ?>
  </div>
</section>
