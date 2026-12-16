<?php
/** @var array<string,mixed>|null $taller */
/** @var array<string,mixed>|null $usuario */
/** @var array<string,string> $objetos */
/** @var bool $enviado */
/** @var array<string,mixed> $datos */
/** @var array<int,string> $errores */
/** @var array<string,mixed>|null $cliente */
/** @var array<string,mixed>|null $maestro */
$esTaller = $taller !== null;
$volver = $esTaller ? '/taller/' . $taller['slug'] : '/panel/solicitudes';
?>
<section class="pagina">
  <div class="wrap" style="max-width:700px">
    <p class="kicker">Moderación y seguridad</p>
    <h1><?= $enviado ? 'Recibimos tu reporte.' : 'Reportar contenido' ?></h1>

    <?php if ($enviado): ?>
      <div class="cuenta-box">
        <span class="badge-verif">Reporte recibido</span>
        <h2 style="margin-top:10px">Lo vamos a revisar a mano</h2>
        <p>Si el reporte es sobre contenido ilegal, lo revisamos con prioridad. Podemos pausar o dar de baja el perfil, quitar fotos, suspender la cuenta o descartar el reporte si no hay fundamento.</p>
        <p class="nota">Si dejaste un correo de contacto, te avisamos cuando haya una decisión. No compartimos tu identidad con la persona reportada.</p>
        <p style="margin-top:16px">
          <a class="btn solid" href="<?= e($volver) ?>">Volver</a>
          <a class="btn" href="/reportar?<?= $esTaller ? 'taller=' . e(rawurlencode((string) $taller['slug'])) : 'usuario=' . (int) $usuario['id'] ?>">Hacer otro reporte</a>
        </p>
      </div>
    <?php else: ?>
      <p class="lead">Ayúdanos a mantener el directorio seguro. Reporta perfiles, fotos, servicios o mensajes que puedan ser ilegales o prohibidos.</p>

      <div class="destacado" style="background:#FBF0D8;border-color:#B8862B">
        <p style="margin:0;font-size:13.5px"><b>Si hay riesgo inmediato, llama al 911.</b> Este formulario no es un canal de emergencia ni una denuncia formal. Si se trata de trata de personas, abuso sexual o un delito en curso, denuncia también ante la Fiscalía o la policía de tu estado.</p>
      </div>

      <div class="cuenta-box" style="margin:18px 0">
        <h2 style="margin-top:0">Estás reportando</h2>
        <?php if ($esTaller): ?>
          <p style="margin:0"><b><?= e($taller['nombre']) ?></b> · <?= e($taller['oficio']) ?> · <?= e($taller['colonia']) ?>, <?= e($taller['municipio']) ?></p>
          <p class="nota" style="margin:6px 0 0"><a href="/taller/<?= e($taller['slug']) ?>" target="_blank" rel="noopener">Ver perfil público ↗</a></p>
        <?php else: ?>
          <p style="margin:0"><b><?= e($usuario['nombre']) ?></b> · cuenta de cliente</p>
          <p class="nota" style="margin:6px 0 0"><?= e($usuario['correo']) ?> · <?= e($usuario['telefono'] ?? '') ?></p>
        <?php endif; ?>
      </div>

      <?php if ($errores !== []): ?>
        <div class="flash error" role="alert" style="margin:0 0 18px">
          <?php foreach ($errores as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>

      <form class="form" method="post" action="/reportar">
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <?php if ($esTaller): ?>
          <input type="hidden" name="taller_id" value="<?= (int) $taller['id'] ?>">
        <?php else: ?>
          <input type="hidden" name="usuario_id" value="<?= (int) $usuario['id'] ?>">
        <?php endif; ?>

        <?php if ($cliente !== null): ?>
          <p class="sub" style="margin-bottom:14px"><span class="badge-verif">Cuenta verificada</span> Reportas como <b><?= e($cliente['nombre']) ?></b> · <?= e($cliente['correo']) ?>. Tu identidad no se comparte con la persona reportada.</p>
        <?php elseif ($maestro !== null): ?>
          <p class="sub" style="margin-bottom:14px">Reportas como maestro: <b><?= e($maestro['responsable'] ?: $maestro['nombre']) ?></b> · <?= e($maestro['correo']) ?>.</p>
        <?php else: ?>
          <p class="sub" style="margin-bottom:14px">Puedes reportar de forma anónima. Si quieres que te avisemos de la decisión, deja un correo (opcional).</p>
        <?php endif; ?>

        <div class="campo">
          <label for="motivo">¿Qué está pasando?</label>
          <select id="motivo" name="motivo" required>
            <option value="">Elige un motivo…</option>
            <?php foreach (motivos_reporte() as $clave => $etiqueta): ?>
              <option value="<?= e($clave) ?>"<?= ($datos['motivo'] ?? '') === $clave ? ' selected' : '' ?>><?= e($etiqueta) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="campo">
          <label for="objeto">¿Qué estás reportando?</label>
          <select id="objeto" name="objeto" required>
            <?php foreach ($objetos as $clave => $etiqueta): ?>
              <option value="<?= e($clave) ?>"<?= ($datos['objeto'] ?? 'perfil') === $clave ? ' selected' : '' ?>><?= e($etiqueta) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="campo">
          <label for="detalle">Cuéntanos qué viste (opcional, pero ayuda mucho)</label>
          <textarea id="detalle" name="detalle" maxlength="2000" placeholder="Describe la foto, el servicio, el mensaje o el perfil. Si puedes, indica dónde aparece."><?= e($datos['detalle'] ?? '') ?></textarea>
          <span class="ayuda">No incluyas datos personales de terceros que no sean necesarios. Si es un delito, guarda capturas y denuncia.</span>
        </div>

        <?php if ($cliente === null && $maestro === null): ?>
          <div class="campo">
            <label for="correo_contacto">Tu correo (opcional)</label>
            <input id="correo_contacto" name="correo_contacto" type="email" maxlength="190" autocomplete="email" value="<?= e($datos['correo_contacto'] ?? '') ?>" placeholder="tu@correo.com">
            <span class="ayuda">Solo para avisarte de la decisión. No se publica.</span>
          </div>
        <?php endif; ?>

        <div class="oculto" aria-hidden="true"><label>Sitio web<input type="text" name="sitio_web" tabindex="-1" autocomplete="off"></label></div>

        <button class="btn solid" type="submit">Enviar reporte</button>
        <p style="font-size:11.5px;color:var(--suave);margin-top:12px">Al enviar aceptas nuestro <a href="/aviso-de-privacidad">aviso de privacidad</a>. El reporte se revisa a mano; no garantizamos una respuesta inmediata ni una acción específica.</p>
      </form>
    <?php endif; ?>
  </div>
</section>
