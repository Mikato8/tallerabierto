<?php
declare(strict_types=1);

namespace TallerAbierto\Core;

final class Correo
{
    private static function plantilla(string $titulo, string $cuerpo, string $pie = ''): string
    {
        $e = static fn (?string $s): string => htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<div style="background:#EAF4FC;padding:32px 20px;font-family:Archivo,Arial,sans-serif;color:#0E2438">'
            . '<div style="max-width:560px;margin:0 auto;background:#FFFFFF;border:1.5px solid #0E2438;padding:28px">'
            . '<p style="font-family:ui-monospace,Menlo,monospace;font-size:10px;letter-spacing:.18em;text-transform:uppercase;color:#2F7FD1;margin:0 0 10px">TallerAbierto.mx</p>'
            . '<h1 style="font-family:Georgia,serif;font-weight:400;font-size:26px;line-height:1.15;margin:0 0 14px">' . $e($titulo) . '</h1>'
            . $cuerpo
            . ($pie !== '' ? '<p style="font-family:ui-monospace,Menlo,monospace;font-size:9px;color:#566E84;margin-top:24px;border-top:1px solid #C6DCEB;padding-top:12px">' . $e($pie) . '</p>' : '')
            . '</div></div>';
    }

    private static function enviarA(string $destino, string $asunto, string $html): bool
    {
        $llave = Env::get('RESEND_API_KEY');
        $remitente = Env::get('MAIL_FROM', 'TallerAbierto <onboarding@resend.dev>');
        if (!$llave || !filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $datos = [
            'from' => $remitente,
            'to' => [$destino],
            'subject' => $asunto,
            'html' => $html,
        ];
        $replyTo = Env::get('MAIL_REPLY_TO');
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $datos['reply_to'] = $replyTo;
        }
        $payload = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $ch = curl_init('https://api.resend.com/emails');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $llave,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => $payload,
        ]);
        $respuesta = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($codigo < 200 || $codigo >= 300) {
            error_log('[tallerabierto][correo] HTTP ' . $codigo . ' ' . mb_substr((string) $respuesta, 0, 300));
            return false;
        }
        return true;
    }

    public static function admin(): ?string
    {
        return Env::get('MAIL_ADMIN', 'informes@tallerabierto.mx');
    }

    /** Aviso al admin cuando entra una solicitud de alta. */
    public static function avisarAlta(array $taller): void
    {
        $admin = self::admin();
        if ($admin === null) {
            return;
        }
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">Entró un perfil nuevo. Se publicará automáticamente cuando la persona confirme su correo.</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px">'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84;width:34%">Taller</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><b>' . htmlspecialchars((string) $taller['nombre'], ENT_QUOTES, 'UTF-8') . '</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Oficio</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . htmlspecialchars((string) ($taller['oficio'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Zona</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . htmlspecialchars((string) $taller['colonia'] . ', ' . (string) $taller['municipio'], ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">WhatsApp</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . htmlspecialchars((string) ($taller['whatsapp'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Correo</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . htmlspecialchars((string) ($taller['correo'] ?? '—'), ENT_QUOTES, 'UTF-8') . '</td></tr>'
            . '</table>'
            . '<p style="margin:20px 0 0"><a href="https://tallerabierto.mx/admin/talleres?estado=pendiente" style="display:inline-block;background:#2F7FD1;color:#FFFFFF;text-decoration:none;padding:12px 18px;font-weight:bold">Revisar en el panel</a></p>';
        self::enviarA($admin, 'Nuevo perfil esperando activación: ' . (string) $taller['nombre'], self::plantilla('Nuevo taller por revisar', $cuerpo, 'Aviso automático del portal · TallerAbierto.mx'));
    }

    /** Aviso al admin cuando alguien pide contacto; copia al taller si tiene correo. */
    public static function avisarContacto(array $taller, array $contacto): void
    {
        $admin = self::admin();
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">Alguien dejó sus datos para el taller <b>' . htmlspecialchars((string) $taller['nombre'], ENT_QUOTES, 'UTF-8') . '</b>.</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px">'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84;width:30%">Cliente</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><b>' . htmlspecialchars((string) $contacto['nombre'], ENT_QUOTES, 'UTF-8') . '</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Teléfono</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><a href="tel:' . htmlspecialchars((string) $contacto['telefono'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars((string) $contacto['telefono'], ENT_QUOTES, 'UTF-8') . '</a></td></tr>'
            . (!empty($contacto['correo']) ? '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Correo</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><a href="mailto:' . htmlspecialchars((string) $contacto['correo'], ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars((string) $contacto['correo'], ENT_QUOTES, 'UTF-8') . '</a></td></tr>' : '')
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Cuenta</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><b>Cliente con cuenta verificada</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Mensaje</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . nl2br(htmlspecialchars((string) ($contacto['mensaje'] ?: '—'), ENT_QUOTES, 'UTF-8')) . '</td></tr>'
            . '</table>';
        if ($admin !== null) {
            self::enviarA($admin, 'Solicitud de contacto: ' . (string) $taller['nombre'], self::plantilla('Nueva solicitud de contacto', $cuerpo, 'Aviso automático del portal · TallerAbierto.mx'));
        }
        $correoTaller = trim((string) ($taller['correo'] ?? ''));
        if ($correoTaller !== '' && filter_var($correoTaller, FILTER_VALIDATE_EMAIL)) {
            self::enviarA($correoTaller, 'Tienes una solicitud de contacto en TallerAbierto', self::plantilla('Tienes un cliente esperando', $cuerpo, 'Respondiste a una solicitud hecha en tallerabierto.mx'));
        }
    }

    /** Enlace de acceso de un solo uso al panel del maestro. */
    public static function enviarAcceso(string $destino, string $enlace): bool
    {
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 16px">Entra a tu panel para ver solicitudes, reseñas y completar tu perfil. El enlace vence en 30 minutos y solo se puede usar una vez.</p>'
            . '<p style="margin:22px 0"><a href="' . htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#2F7FD1;color:#FFFFFF;text-decoration:none;padding:14px 22px;font-weight:bold;border-radius:2px">Entrar a mi panel</a></p>'
            . '<p style="color:#566E84;font-size:13px;line-height:1.6">Si no pediste este acceso, ignora el correo. Tu perfil no cambia.</p>';
        return self::enviarA($destino, 'Tu acceso al panel de TallerAbierto', self::plantilla('Tu acceso al panel', $cuerpo, 'Enlace de un solo uso · TallerAbierto.mx'));
    }

    /** Enlace de acceso de un solo uso para la cuenta de un cliente. */
    public static function enviarAccesoCliente(array $cliente, string $enlace): bool
    {
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 16px">Hola ' . htmlspecialchars((string) ($cliente['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') . ', entra a tu cuenta para pedir contacto con un maestro. El enlace vence en 60 minutos y solo se puede usar una vez.</p>'
            . '<p style="margin:22px 0"><a href="' . htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#1E66D0;color:#FFFFFF;text-decoration:none;padding:14px 22px;font-weight:bold;border-radius:2px">Entrar a mi cuenta</a></p>'
            . '<p style="color:#566E84;font-size:13px;line-height:1.6">Si no pediste este acceso, ignora el correo. Tu cuenta no cambia.</p>';
        return self::enviarA((string) $cliente['correo'], 'Tu acceso a TallerAbierto', self::plantilla('Tu acceso a TallerAbierto', $cuerpo, 'Enlace de un solo uso · TallerAbierto.mx'));
    }

    /** Enlace para confirmar la cuenta de un cliente. */
    public static function verificarCuentaCliente(array $cliente, string $enlace): bool
    {
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">Hola ' . htmlspecialchars((string) ($cliente['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') . ', confirma tu correo para activar tu cuenta de cliente en TallerAbierto.</p>'
            . '<p style="color:#566E84;line-height:1.6;margin:0 0 16px">Con tu cuenta verificada puedes pedir contacto a los maestros. El enlace vence en 48 horas.</p>'
            . '<p style="margin:22px 0"><a href="' . htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#1E66D0;color:#FFFFFF;text-decoration:none;padding:14px 22px;font-weight:bold;border-radius:2px">Confirmar mi cuenta</a></p>'
            . '<p style="color:#566E84;font-size:13px;line-height:1.6">Si no creaste esta cuenta, ignora el correo. No se activará sin tu confirmación.</p>';
        return self::enviarA((string) $cliente['correo'], 'Confirma tu cuenta en TallerAbierto', self::plantilla('Confirma tu cuenta', $cuerpo, 'Verificación de correo · TallerAbierto.mx'));
    }

    /** Alerta inmediata al admin cuando un usuario reporta un perfil, foto o cuenta. */
    public static function alertaReporte(array $reporte, ?array $taller, ?array $usuario, string $enlaceAdmin): bool
    {
        $admin = self::admin();
        if ($admin === null) {
            return false;
        }
        $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $objetivo = $taller !== null
            ? 'Taller: ' . (string) ($taller['nombre'] ?? '') . ' (' . (string) ($taller['slug'] ?? '') . ')'
            : ($usuario !== null ? 'Cuenta de cliente: ' . (string) ($usuario['nombre'] ?? '') . ' · ' . (string) ($usuario['correo'] ?? '') : 'Objetivo no disponible');
        $reportante = 'Anónimo';
        if (!empty($reporte['reportero_usuario'])) {
            $reportante = (string) $reporte['reportero_usuario'] . ' · ' . (string) ($reporte['reportero_usuario_correo'] ?? '');
        } elseif (!empty($reporte['reportero_taller'])) {
            $reportante = 'Maestro: ' . (string) $reporte['reportero_taller'] . ' · ' . (string) ($reporte['reportero_taller_correo'] ?? '');
        }
        if (!empty($reporte['correo_reportante']) && !str_contains($reportante, (string) $reporte['correo_reportante'])) {
            $reportante .= ' · contacto: ' . (string) $reporte['correo_reportante'];
        }
        $urgente = in_array((string) ($reporte['motivo'] ?? ''), ['pornografia', 'drogas', 'servicios_prohibidos', 'delitos'], true);
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">' . ($urgente ? '<b>Reporte de posible contenido ilegal o prohibido.</b> Revísalo lo antes posible.' : 'Entró un reporte nuevo de la comunidad.') . '</p>'
            . '<table style="width:100%;border-collapse:collapse;font-size:14px">'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84;width:32%">Reporte</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><b>#' . (int) $reporte['id'] . '</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Objetivo</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . $e($objetivo) . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Motivo</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB"><b>' . $e(etiqueta_motivo_reporte((string) $reporte['motivo'])) . '</b></td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Qué reporta</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . $e(objetos_reporte()[(string) $reporte['objeto']] ?? (string) $reporte['objeto']) . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Reporta</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . $e($reportante) . '</td></tr>'
            . '<tr><td style="padding:8px 0;border-bottom:1px solid #C6DCEB;color:#566E84">Detalle</td><td style="padding:8px 0;border-bottom:1px solid #C6DCEB">' . nl2br($e((string) ($reporte['detalle'] ?: '—'))) . '</td></tr>'
            . '</table>'
            . '<p style="margin:20px 0 0"><a href="' . $e($enlaceAdmin) . '" style="display:inline-block;background:#1E66D0;color:#FFFFFF;text-decoration:none;padding:12px 18px;font-weight:bold">Revisar reporte en el panel</a></p>'
            . '<p style="color:#566E84;font-size:12px;line-height:1.5;margin-top:14px">Puedes pausar o dar de baja el perfil, quitar fotos, suspender la cuenta o descartar el reporte. Si hay delito, conserva evidencia y canaliza a las autoridades.</p>';
        return self::enviarA(
            $admin,
            '[ALERTA] Reporte #' . (int) $reporte['id'] . ': ' . etiqueta_motivo_reporte((string) $reporte['motivo']),
            self::plantilla('Nuevo reporte de usuario', $cuerpo, 'Moderación · TallerAbierto.mx')
        );
    }

    /** Aviso a quien reportó cuando el reporte se resuelve o se descarta. */
    public static function avisarResolucionReporte(array $reporte, string $enlace): bool
    {
        $destino = trim((string) ($reporte['correo_reportante'] ?? ''));
        if (!filter_var($destino, FILTER_VALIDATE_EMAIL)) {
            return false;
        }
        $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $descartado = ($reporte['estado'] ?? '') === 'descartado';
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">Revisamos tu reporte <b>#' . (int) $reporte['id'] . '</b> sobre <b>' . $e(etiqueta_motivo_reporte((string) $reporte['motivo'])) . '</b> en TallerAbierto.</p>'
            . ($descartado
                ? '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">No encontramos fundamento suficiente para aplicar una acción. Si tienes más evidencia, puedes responder a este correo o hacer un nuevo reporte.</p>'
                : '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">Tomamos una acción sobre el contenido o la cuenta reportada, de acuerdo con nuestras reglas de moderación.</p>')
            . '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">No compartimos tu identidad con la persona reportada. Gracias por ayudar a cuidar la comunidad.</p>'
            . '<p style="margin:22px 0"><a href="' . $e($enlace) . '" style="display:inline-block;background:#1E66D0;color:#FFFFFF;text-decoration:none;padding:12px 18px;font-weight:bold;border-radius:2px">Ir a TallerAbierto</a></p>';
        return self::enviarA($destino, 'Revisamos tu reporte en TallerAbierto', self::plantilla('Tu reporte fue revisado', $cuerpo, 'Moderación · TallerAbierto.mx'));
    }

    /** Enlace para activar el perfil recién publicado. */
    public static function verificarCorreo(array $taller, string $enlace): bool
    {
        $nombre = trim((string) ($taller['responsable'] ?? '')) !== '' ? $taller['responsable'] : $taller['nombre'];
        $cuerpo = '<p style="color:#566E84;line-height:1.6;margin:0 0 14px">Hola ' . htmlspecialchars((string) $nombre, ENT_QUOTES, 'UTF-8') . ', ya recibimos tu perfil de <b>' . htmlspecialchars((string) $taller['oficio'], ENT_QUOTES, 'UTF-8') . '</b>.</p>'
            . '<p style="color:#566E84;line-height:1.6;margin:0 0 16px">Confirma tu correo para <b>activar tu perfil</b> y empezar a recibir solicitudes de clientes. El enlace vence en 48 horas.</p>'
            . '<p style="margin:22px 0"><a href="' . htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#1E66D0;color:#FFFFFF;text-decoration:none;padding:14px 22px;font-weight:bold;border-radius:2px">Activar mi perfil</a></p>'
            . '<p style="color:#566E84;font-size:13px;line-height:1.6">Si no creaste este perfil, ignora el correo. No publicaremos nada sin tu confirmación.</p>';
        return self::enviarA((string) $taller['correo'], 'Activa tu perfil en TallerAbierto', self::plantilla('Activa tu perfil', $cuerpo, 'Verificación de correo · TallerAbierto.mx'));
    }
}
