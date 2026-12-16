# TallerAbierto.mx

**Directorio nacional de oficios y servicios manuales de México.** Conecta a personas que buscan un oficio con maestros que lo ejercen: el maestro tiene verificación por niveles y quien busca tiene una cuenta con correo confirmado. Sin comisiones para quien busca.

- **Sitio en producción:** <https://tallerabierto.mx>
- **Repositorio:** <https://github.com/Mikato8/tallerabierto>
- **Campaña de apoyo:** <https://gofund.me/f1666dc84> · <https://tallerabierto.mx/apoya>
- **Contacto:** <informes@tallerabierto.mx>

![TallerAbierto.mx](portal/public/assets/og.png)

## Estado

MVP en producción, con cobertura inicial en Guadalajara y sumando ciudades de todo México.

- El directorio incluye **perfiles de ejemplo** marcados como tales (`es_demo`), sin teléfono real, para mostrar el formato de las fichas.
- El alta de maestros reales está activa: confirman su correo, se publican y después se revisan identidad, domicilio y referencias para subir de nivel.
- Los clientes crean una cuenta con correo confirmado y WhatsApp antes de pedir contacto.
- La moderación y los reportes ya están operando; no hay revisión automática de imágenes.

## Qué incluye

- **Directorio:** 118 oficios en 5 familias, búsqueda por texto/oficio/colonia y mapa con Leaflet + OpenStreetMap.
- **Maestros:** alta gratuita, verificación de correo, panel con enlace de un solo uso, foto de portada 16:10, logo PNG transparente, servicios, reseñas y solicitudes.
- **Clientes:** cuenta verificada con correo y WhatsApp, solicitudes de contacto, historial y edición de datos. Sin contraseñas: acceso por enlace de un solo uso.
- **Administración:** revisión y publicación de talleres, oficios propuestos por la comunidad, solicitudes de contacto, reportes y acciones de moderación (pausar o dar de baja perfiles, quitar portada/logo, suspender o reactivar cuentas).
- **Reportes y alertas:** reportes anónimos o desde cuenta verificada; cada reporte nuevo envía una alerta por correo a `informes@` y suma un aviso en el panel.
- **Confianza:** páginas de verificación, cómo funciona, términos, aviso de privacidad, créditos y reporte de contenido prohibido.
- **Campaña:** página `/apoya` y enlace de donación en todas las páginas públicas.
- **SEO:** `robots.txt` y `sitemap.xml` dinámicos, canonical, Open Graph, JSON-LD y `noindex` en paneles, cuentas, búsqueda y reportes.

## Stack

- **PHP 8.3** sin framework (front controller, PDO, vistas PHP).
- **PostgreSQL 18 en Neon** (esquemas `nucleo`, `directorio`, `operacion`).
- **Caddy 2.6.2 + PHP-FPM** en VPS Ubuntu 24.04.
- **Resend** para correo transaccional saliente; buzón `informes@tallerabierto.mx` en Hostinger Mail.
- **Cloudflare** para DNS, HTTPS y caché estática.
- **Leaflet 1.9 + OpenStreetMap** para el mapa; **HTML/CSS/JS sin build**.

## Estructura

```
portal/                 Aplicación activa de TallerAbierto.mx
├── app/Core/           Env, Db, Sesion, Vista, Texto, Correo, Foto
├── app/Portal/         Repositorio (consultas del directorio y moderación)
├── views/              Público, cuenta de cliente, panel del maestro y admin
├── public/             index.php, assets y uploads (no versionados)
├── database/           schema.sql, seeds y migraciones
└── README.md           Documentación detallada del portal
README.md
LICENSE                 MIT
NOTICE.md               Créditos y licencias de terceros
```

El **prototipo anterior de diseño y fabricación de muebles** se rescató en un repositorio aparte: <https://github.com/Mikato8/taller-de-carpinteria>, con su historial, documentación y pruebas originales. Este repositorio contiene únicamente el portal **TallerAbierto.mx** (`portal/`).

## Correr en local

Requisitos: PHP 8.3+ con `pdo_pgsql`, `gd`, `exif`, `mbstring` y `curl`; una base PostgreSQL (Neon o local).

```bash
cd portal
cp .env.example .env    # configurar DATABASE_URL y APP_URL
php -S 127.0.0.1:8090 -t public public/index.php
```

Abrir <http://127.0.0.1:8090>. Para una base nueva:

```bash
psql "$DATABASE_URL" -f portal/database/schema.sql
psql "$DATABASE_URL" -f portal/database/seed.sql
```

Los cambios de esquema posteriores están en `portal/database/migracion-*.sql` y se aplican en orden. En producción las migraciones ya están aplicadas sobre Neon.

Variables principales: `DATABASE_URL`, `APP_URL`, `APP_ENV`, `SEO_INDEXABLE`, `RESEND_API_KEY`, `MAIL_FROM`, `MAIL_REPLY_TO`, `MAIL_ADMIN`, `ADMIN_PASSWORD_HASH` y `GOOGLE_SITE_VERIFICATION`. No hay credenciales en el repositorio.

## Rutas principales

| Ruta | Qué hace |
|---|---|
| `/` | Portada: buscador, mapa, oficios y maestros destacados |
| `/oficios`, `/oficios/{slug}` | Catálogo y landings de oficios |
| `/buscar` | Búsqueda (`noindex`) |
| `/taller/{slug}` | Ficha del maestro, contacto y reporte |
| `/publicar` | Alta de maestro |
| `/cuenta/registro`, `/cuenta/entrar`, `/cuenta` | Cuenta verificada de cliente |
| `/panel/entrar`, `/panel` | Panel del maestro |
| `/admin/entrar`, `/admin` | Administración; incluye `/admin/reportes` y `/admin/reportes/{id}` |
| `/reportar` | Reporte de perfiles, fotos, servicios o cuentas |
| `/confianza`, `/terminos`, `/aviso-de-privacidad`, `/apoya` | Confianza, legal y campaña |
| `/salud`, `/robots.txt`, `/sitemap.xml` | Salud, robots y sitemap |

El detalle de cada flujo, migraciones, correo, despliegue y notas de operación está en [portal/README.md](portal/README.md).

## Despliegue

El sitio corre en un VPS con Caddy y PHP-FPM; se publica la carpeta `portal/` y se excluyen `.env`, `.git` y `public/uploads`. El procedimiento, permisos y verificación están documentados en [portal/README.md](portal/README.md). El DNS y la caché estática se administran en Cloudflare.

## Seguridad y privacidad

- Cuentas de cliente y panel del maestro sin contraseñas: enlaces de un solo uso con vencimiento.
- CSRF en formularios, límites de envío, hash de IP y validación de imágenes (JPG/PNG/WebP; se re-codifican y eliminan metadatos).
- Datos de contacto compartidos solo con el maestro elegido; identidad del reportante no se comparte con la persona reportada.
- Términos, aviso de privacidad y créditos publicados en el sitio.

## Créditos y licencia

Código bajo licencia **MIT** (`LICENSE`). Fotos de oficios, mapas, fuentes y demás terceros conservan sus licencias; ver [NOTICE.md](NOTICE.md), `/creditos` y `portal/public/assets/oficios/*/creditos.json`.

## Contacto

<informes@tallerabierto.mx> · <https://tallerabierto.mx/contacto>
