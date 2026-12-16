<?php /** @var string $next */ ?>
<section class="pagina">
  <div class="wrap" style="max-width:560px">
    <p class="kicker">Enlace de acceso</p>
    <h1>El enlace ya no es válido</h1>
    <p class="sub">Puede que ya lo hayas usado o que haya vencido. Pide uno nuevo con tu correo; es inmediato.</p>
    <p style="margin-top:20px">
      <a class="btn solid" href="/cuenta/entrar?next=<?= e(rawurlencode($next)) ?>">Pedir otro enlace</a>
      <a class="btn" href="/cuenta/registro?next=<?= e(rawurlencode($next)) ?>">Crear cuenta</a>
    </p>
  </div>
</section>
