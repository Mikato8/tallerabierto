# Portal TallerAbierto (MVP)

Directorio nacional de oficios de `tallerabierto.mx` (cobertura inicial en Guadalajara). PHP 8.3 sin framework, Postgres (Neon), Caddy y PHP-FPM.

## Estructura

```
portal/
├── app/Core/        Env, Db (PDO), Sesion, Vista, Texto
├── app/Portal/      Repositorio (consultas del directorio)
├── views/           home, buscar, taller, publicar, gracias, 404, layout
├── public/          index.php (front controller), assets/portal.css
├── database/        schema.sql, seed.sql
└── .env.example
```

## Rutas

| Ruta | Qué hace |
|---|---|
| `/` | Portada: buscador, mapa, oficios y maestros destacados |
| `/oficios` | Catálogo de 118 oficios en 5 familias (técnicos, servicios, campo, urbanos, artesanales) |
| `/publicar` | Alta de perfil; permite proponer un oficio nuevo (queda pendiente de revisión) |
| `/buscar` | Búsqueda por texto, oficio, colonia y verificación |
| `/taller/{slug}` | Ficha del taller + solicitud de contacto (requiere cuenta de cliente verificada) |
| `/publicar` | Alta de taller (queda en `pendiente` para revisión) |
| `/gracias` | Confirmación |
| `/salud` | Health check (incluye estado de la base) |
| `/admin/entrar` | Acceso al panel (contraseña en `ADMIN_PASSWORD_HASH`) |
| `/admin` | Panel: altas pendientes y últimas solicitudes |
| `/admin/talleres` | Revisión, publicación, pausa y sello de verificado |
| `/admin/contactos` | Solicitudes de contacto con teléfono, correo y cuenta verificada |
| `/admin/reportes` | Bandeja de reportes de usuarios (filtros por estado y motivo) |
| `/admin/reportes/{id}` | Detalle del reporte y acciones de moderación |
| `/reportar` | Formulario público para reportar un perfil, foto o servicio; también desde el panel del maestro para reportar un cliente |
| `/cuenta/registro` | Alta de cliente: nombre, correo y WhatsApp; envía enlace de confirmación |
| `/cuenta/entrar` | Acceso de cliente por enlace de un solo uso (sin contraseña) |
| `/cuenta/verificar/{token}` | Confirma el correo del cliente, activa la cuenta e inicia sesión |
| `/cuenta` | Datos del cliente y sus solicitudes de contacto |

## Administración

El panel vive en `/admin` y se protege con una contraseña cuyo hash está en `ADMIN_PASSWORD_HASH` (`.env`). La contraseña en claro no se versiona: en el workspace queda en `.secrets/admin-portal.txt`.

## Local

```bash
cp .env.example .env   # DATABASE_URL de la rama staging
php -S 127.0.0.1:8090 -t public public/index.php
```

## Base de datos

```bash
psql "$DATABASE_URL" -f database/schema.sql
psql "$DATABASE_URL" -f database/seed.sql
```

El esquema crea `nucleo`, `directorio` y `operacion`; las extensiones `pg_trgm`, `unaccent` y `vector` se habilitan en la misma migración.

## Despliegue

```bash
rsync -az --delete --exclude .env --exclude .git portal/ deploy@135.126.196.50:/srv/tallerabierto/app/
ssh deploy@135.126.196.50 'chmod -R u+rwX,go-rwx /srv/tallerabierto/app'
```

En el servidor, `/srv/tallerabierto/app/.env` es un enlace a `/srv/tallerabierto/shared/.env` (600). Caddy sirve `root * /srv/tallerabierto/app/public` con `php_fastcgi`.

## Notas

- Los 24 talleres del seed son de **demostración** (`es_demo = true`): sin teléfono ni WhatsApp real.
- El portal envía `X-Robots-Tag: noindex` mientras sea demo; se quita al publicar talleres reales.
- La solicitud de contacto se guarda en `directorio.contactos` con hash de IP (sin guardar la IP), `usuario_id` y `correo_cliente`.
- Pedir contacto exige una cuenta de cliente con correo verificado; el maestro ve nombre, correo y WhatsApp de una persona identificable. El maestro sigue teniendo verificación por niveles (correo, identidad, domicilio, referencias).

## Correo

Avisos por Resend: alta de taller pendiente, solicitud de contacto (al admin; copia al taller si tiene correo) y enlaces de cuenta de cliente (confirmación y acceso). Variables: `RESEND_API_KEY`, `MAIL_FROM`, `MAIL_REPLY_TO`, `MAIL_ADMIN`. El dominio `tallerabierto.mx` está verificado en Resend; el remitente y reply-to público es `TallerAbierto <informes@tallerabierto.mx>`.

## SEO

- `SEO_INDEXABLE=true` activa indexación (meta robots, `robots.txt`, sitemap). En demo está en `false`.
- Rutas: `/oficios` (catálogo), `/oficios/{slug}` (landing), `/sitemap.xml`, `/robots.txt`; `/buscar?oficio=X` redirige 301 al landing.
- Los oficios propuestos por usuarios se crean inactivos (`propuesto=true`) y se aprueban en `/admin/oficios`; al publicar un taller, su oficio se activa solo.
- JSON-LD: `WebSite`, `Organization`, `LocalBusiness`/tipos por oficio, `BreadcrumbList`, `CollectionPage`, `ItemList`.
- `GOOGLE_SITE_VERIFICATION` imprime la meta de Search Console si se define.
- Open Graph en `public/assets/og.png`.

## Reportes y moderación

- **Quién reporta:** visitantes (anónimo, con correo opcional), clientes con cuenta verificada y maestros. Los maestros reportan clientes desde `/panel/solicitudes`; en la ficha hay un enlace “Reportar…” para perfiles, fotos, servicios o reseñas.
- **Motivos:** pornografía, drogas, servicios prohibidos (damas de compañía, servicios sexuales, trata), delitos/violencia, fraude, suplantación, acoso, fotos sin autorización y otro. Se guardan en `operacion.reportes` con `objetivo_nombre`, `correo_reportante`, cuenta que reporta y hash de IP.
- **Alertas al admin:** cada reporte nuevo envía un correo a `informes@tallerabierto.mx` (`Correo::alertaReporte`), suma un badge rojo en la navegación de administración y aparece en `/admin` y `/admin/reportes`. El correo incluye el enlace directo al reporte.
- **Acciones:** marcar en revisión, resolver, descartar; para talleres: pausar, dar de baja (`rechazado`), reactivar/publicar, quitar portada y quitar logo (borra el archivo); para clientes: suspender cuenta (invalida enlaces de acceso) o reactivar. Las acciones de objetivo marcan el reporte como resuelto y guardan `accion`, `nota_admin` y fechas.
- **Aviso al reportero:** al resolver o descartar, si hay `correo_reportante`, se le envía un correo genérico sin revelar la identidad de nadie ni la nota interna (`Correo::avisarResolucionReporte`).
- **Límites:** `/reportar` y `/admin/reportes` son `noindex`; `/reportar` está en `Disallow` de `robots.txt`. El formulario avisa que no es un canal de emergencia y que los delitos se denuncian ante la Fiscalía.
- **Migración:** `database/migracion-reportes.sql`.
- **Pendiente:** no hay revisión automática de imágenes; la moderación es humana. No se notifica al reportado durante la investigación para no entorpecerla.

## Cuentas de cliente

- **Por qué:** ambas partes deben ser identificables. El cliente confirma su correo y registra su WhatsApp antes de pedir contacto; el maestro ve una cuenta verificada, no un formulario anónimo.
- **Alta:** `/cuenta/registro` crea `nucleo.usuarios` (`rol='usuario'`, `estado='pendiente'`) y envía un enlace de 48 h. Al abrirlo se marca `correo_verificado_en`, la cuenta pasa a `activo` y se inicia sesión (`cliente_id`).
- **Acceso:** `/cuenta/entrar` envía un enlace de 60 min; no hay contraseñas.
- **Solicitud:** solo con sesión de cliente verificada. Se guarda en `directorio.contactos` con `usuario_id` y `correo_cliente`; el panel del maestro muestra “Cuenta verificada” y el correo.
- **Tokens:** `operacion.accesos.tipo` distingue `maestro` y `cliente`; son de un solo uso y vencen.
- **Migración:** `database/migracion-cuentas-cliente.sql`.
- **Privacidad:** nombre, correo, WhatsApp y mensaje se comparten solo con el maestro al que se pide contacto (ver `/aviso-de-privacidad`).

## Panel del maestro

- `/panel/entrar`: acceso por correo; envía un enlace de un solo uso (30 min) con Resend.
- `/panel`: resumen, solicitudes, reseñas y perfil. Sesión con `maestro_id`; `noindex` y `no-store`.
- `/admin/taller/{id}/panel`: impersonación desde administración para revisar el panel.
- El alta (`/publicar`) ya pide el nombre de la persona (`responsable`).

## Mapa

- Home usa **Leaflet 1.9** con teselas de **OpenStreetMap** (sin clave ni costo).
- La alternativa auto-alojada/OpenFreeMap + MapLibre queda documentada en
  `propuesta-tallerabierto/SEO.md` y en el REA de mercado.
- Coordenadas aproximadas por colonia en `database/seed-geo.sql`; se sustituirán por domicilio exacto al verificar.

## Páginas de confianza

`/confianza`, `/como-funciona`, `/sobre`, `/contacto`, `/aviso-de-privacidad`, `/terminos`, `/creditos`.

## Buzón `informes@tallerabierto.mx`

- Buzón en Hostinger Mail; DNS en Cloudflare: MX `mx1/mx2.hostinger.com`, SPF `_spf.mail.hostinger.com`, DKIM CNAME `hostingermail-a/b/c._domainkey`, DMARC `p=quarantine`.
- Verificado: recepción de correo, envío por SMTP y `dkim=pass`, `spf=pass`, `dmarc=pass`.
- Credenciales SMTP/IMAP del buzón en `.secrets/hostinger-email-api.txt` (fuera de git).
- El portal envía avisos con Resend desde `informes@` y reply-to `informes@`; el admin recibe en ese mismo buzón.

## Inscripción automática y verificación

- `/publicar` exige correo. Al enviar, se crea el perfil en `pendiente` y se envía un enlace de activación (48 h).
- `/verificar/{token}` confirma el correo, **publica el perfil automáticamente** y abre sesión en el panel.
- El perfil queda con la etiqueta **“Correo verificado”**; la identidad/domicilio se revisan después por niveles (1–3).
- `/panel/reenviar-verificacion` reenvía el enlace desde el panel.
- Duplicados: se bloquea el mismo WhatsApp/correo en 24 h.

## Foto de portada en el alta

- `/publicar` incluye un campo `foto` con `accept="image/*"`: en celular abre cámara o galería.
- Validación: JPG/PNG/WebP, máximo 8 MB, mínimo 120×120, sin SVG.
- La portada se recorta al centro a **16:10** (1600×1000), se re-codifica a JPEG (calidad 84) y se guarda en `public/uploads/talleres/{id}.jpg`; no se guarda el original ni metadatos.
- Logo opcional: PNG/WebP/JPG, se ajusta a un lienzo transparente de 600×600 y se guarda en `public/uploads/logos/{id}.png`. Se muestra en la ficha.
- `public/uploads` está fuera de git y **debe excluirse del rsync**; en el VPS pertenece a `www-data` con permisos 775.
- El panel permite cambiar foto y logo en `/panel/perfil`.

## Campaña

- Enlace oficial: `https://gofund.me/f1666dc84` (helper `url_campana()` en `app/helpers.php`).
- `/apoya` explica en qué se usa el apoyo y enlaza a la campaña.
- El enlace aparece en **todas las páginas públicas**: barra superior de campaña, enlace “Apoyar” en la navegación de escritorio, botón “Donar” en la navegación inferior móvil y footer.
- También está en el CTA de la home, en el panel del maestro y en la navegación del panel de administración.
- Las imágenes de campaña y el QR usan el mismo enlace (ver `propuesta-tallerabierto/capturas/campana/`).
