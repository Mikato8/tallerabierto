<?php
declare(strict_types=1);

namespace TallerAbierto\Portal;

use TallerAbierto\Core\Db;
use TallerAbierto\Core\Texto;

final class Repositorio
{
    /** @return array<int,array<string,mixed>> */
    public function oficios(?string $categoria = null): array
    {
        $sql = "SELECT o.id, o.slug, o.nombre, o.descripcion, o.categoria, o.propuesto,
                       COUNT(t.id) FILTER (WHERE t.estado = 'publicado') AS talleres
                FROM directorio.oficios o
                LEFT JOIN directorio.talleres t ON t.oficio_id = o.id
                WHERE o.activo";
        $params = [];
        if ($categoria !== null && $categoria !== '') {
            $sql .= ' AND o.categoria = :categoria';
            $params['categoria'] = $categoria;
        }
        $sql .= ' GROUP BY o.id ORDER BY o.orden, o.nombre';
        return Db::todos($sql, $params);
    }

    /** @return array<int,array<string,mixed>> */
    public function oficiosAdmin(): array
    {
        return Db::todos(
            "SELECT o.*, COUNT(t.id) FILTER (WHERE t.estado = 'publicado') AS talleres,
                    COUNT(t.id) AS total_talleres
             FROM directorio.oficios o
             LEFT JOIN directorio.talleres t ON t.oficio_id = o.id
             GROUP BY o.id
             ORDER BY o.propuesto DESC, o.activo DESC, o.categoria, o.nombre"
        );
    }

    public function contarOficiosPendientes(): int
    {
        $fila = Db::uno("SELECT COUNT(*) AS n FROM directorio.oficios WHERE NOT activo OR propuesto");
        return (int) ($fila['n'] ?? 0);
    }

    public function activarOficio(int $id, bool $activo): void
    {
        Db::ejecutar('UPDATE directorio.oficios SET activo = :activo, propuesto = false WHERE id = :id', ['activo' => $activo ? 'true' : 'false', 'id' => $id]);
    }

    /** @return array{id:int,slug:string,activo:bool} */
    public function crearOficio(string $nombre, string $categoria, string $descripcion = ''): array
    {
        $existente = Db::uno(
            'SELECT id, slug, activo FROM directorio.oficios WHERE lower(nombre) = lower(:nombre) LIMIT 1',
            ['nombre' => $nombre]
        );
        if ($existente !== null) {
            return ['id' => (int) $existente['id'], 'slug' => (string) $existente['slug'], 'activo' => (bool) $existente['activo']];
        }
        $base = Texto::slug($nombre);
        $slug = $base;
        $n = 2;
        while (Db::uno('SELECT 1 FROM directorio.oficios WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $n++;
        }
        $max = Db::uno('SELECT COALESCE(MAX(orden), 0) AS n FROM directorio.oficios');
        $orden = (int) ($max['n'] ?? 0) + 1;
        $id = Db::insertar(
            "INSERT INTO directorio.oficios (slug, nombre, descripcion, categoria, icono, orden, activo, propuesto)
             VALUES (:slug, :nombre, :descripcion, :categoria, '', :orden, false, true)",
            ['slug' => $slug, 'nombre' => $nombre, 'descripcion' => $descripcion, 'categoria' => $categoria, 'orden' => $orden]
        );
        return ['id' => $id, 'slug' => $slug, 'activo' => false];
    }

    /** @return array<int,array<string,mixed>> */
    public function destacados(int $limite = 6): array
    {
        return Db::todos(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.estado = 'publicado'
             ORDER BY t.destacado DESC, t.verificado DESC, t.rating DESC, t.resenas_count DESC
             LIMIT :limite",
            ['limite' => $limite]
        );
    }

    /** @return array{0:string,1:array<string,mixed>} */
    private function condicionesBusqueda(string $q, string $oficio, string $colonia, bool $soloVerificados): array
    {
        $condiciones = ["t.estado = 'publicado'"];
        $parametros = [];
        if ($q !== '') {
            $condiciones[] = "(unaccent(lower(t.nombre || ' ' || t.descripcion || ' ' || t.colonia)) LIKE unaccent(lower(:q))
                              OR unaccent(lower(o.nombre)) LIKE unaccent(lower(:q)))";
            $parametros['q'] = '%' . $q . '%';
        }
        if ($oficio !== '') {
            $condiciones[] = 'o.slug = :oficio';
            $parametros['oficio'] = $oficio;
        }
        if ($colonia !== '') {
            $condiciones[] = 'unaccent(lower(t.colonia)) LIKE unaccent(lower(:colonia))';
            $parametros['colonia'] = '%' . $colonia . '%';
        }
        if ($soloVerificados) {
            $condiciones[] = 't.verificado = true';
        }
        return [implode(' AND ', $condiciones), $parametros];
    }

    /** @return array<int,array<string,mixed>> */
    public function buscar(string $q = '', string $oficio = '', string $colonia = '', bool $soloVerificados = false, int $limite = 12, int $offset = 0): array
    {
        [$where, $parametros] = $this->condicionesBusqueda($q, $oficio, $colonia, $soloVerificados);
        $parametros['limite'] = $limite;
        $parametros['offset'] = $offset;
        $sql = "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
                FROM directorio.talleres t
                JOIN directorio.oficios o ON o.id = t.oficio_id
                WHERE " . $where . "
                ORDER BY t.destacado DESC, t.verificado DESC, t.rating DESC, t.resenas_count DESC
                LIMIT :limite OFFSET :offset";
        return Db::todos($sql, $parametros);
    }

    public function contarBusqueda(string $q = '', string $oficio = '', string $colonia = '', bool $soloVerificados = false): int
    {
        [$where, $parametros] = $this->condicionesBusqueda($q, $oficio, $colonia, $soloVerificados);
        $fila = Db::uno(
            "SELECT COUNT(*) AS n FROM directorio.talleres t JOIN directorio.oficios o ON o.id = t.oficio_id WHERE " . $where,
            $parametros
        );
        return (int) ($fila['n'] ?? 0);
    }

    /** @return array<string,mixed>|null */
    public function porSlug(string $slug): ?array
    {
        return Db::uno(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug, o.descripcion AS oficio_descripcion
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.slug = :slug AND t.estado IN ('publicado','pendiente')
             LIMIT 1",
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function servicios(int $tallerId): array
    {
        return Db::todos(
            'SELECT nombre, precio_desde_centavos, unidad FROM directorio.servicios WHERE taller_id = :id ORDER BY orden, id',
            ['id' => $tallerId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function resenas(int $tallerId): array
    {
        return Db::todos(
            'SELECT autor_nombre, calificacion, texto, creado_en FROM directorio.resenas WHERE taller_id = :id ORDER BY creado_en DESC LIMIT 12',
            ['id' => $tallerId]
        );
    }

    public function contarTalleresPublicados(): int
    {
        $fila = Db::uno("SELECT COUNT(*) AS n FROM directorio.talleres WHERE estado = 'publicado'");
        return (int) ($fila['n'] ?? 0);
    }

    /** @return array<int,array<string,mixed>> */
    public function colonias(): array
    {
        return Db::todos(
            "SELECT colonia, COUNT(*) AS n FROM directorio.talleres WHERE estado = 'publicado' GROUP BY colonia ORDER BY n DESC, colonia LIMIT 30"
        );
    }

    /**
     * @param array{nombre:string,slug:string,oficio_id:int,descripcion:string,colonia:string,municipio:string,whatsapp:string,correo:string} $datos
     */
    /** @return array{id:int,slug:string} */
    public function crearTaller(array $datos): array
    {
        $base = $datos['slug'];
        $slug = $base;
        $n = 2;
        while (Db::uno('SELECT 1 FROM directorio.talleres WHERE slug = :slug', ['slug' => $slug]) !== null) {
            $slug = $base . '-' . $n++;
        }
        $id = Db::insertar(
            "INSERT INTO directorio.talleres
                (slug, nombre, responsable, oficio_id, descripcion, colonia, municipio, whatsapp, correo, estado, es_demo)
             VALUES (:slug, :nombre, :responsable, :oficio_id, :descripcion, :colonia, :municipio, :whatsapp, :correo, 'pendiente', false)",
            [
                'slug' => $slug,
                'nombre' => $datos['nombre'],
                'responsable' => $datos['responsable'] ?? $datos['nombre'],
                'oficio_id' => $datos['oficio_id'],
                'descripcion' => $datos['descripcion'],
                'colonia' => $datos['colonia'],
                'municipio' => $datos['municipio'],
                'whatsapp' => $datos['whatsapp'],
                'correo' => $datos['correo'],
            ]
        );
        return ['id' => $id, 'slug' => $slug];
    }

    public function registrarContacto(int $tallerId, string $nombre, string $telefono, string $mensaje, string $origen, ?int $usuarioId = null, string $correoCliente = ''): void
    {
        $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|tallerabierto');
        Db::ejecutar(
            'INSERT INTO directorio.contactos (taller_id, nombre, telefono, mensaje, origen, ip_hash, usuario_id, correo_cliente)
             VALUES (:taller_id, :nombre, :telefono, :mensaje, :origen, :ip_hash, :usuario_id, :correo_cliente)',
            [
                'taller_id' => $tallerId,
                'nombre' => $nombre,
                'telefono' => $telefono,
                'mensaje' => $mensaje,
                'origen' => $origen,
                'ip_hash' => $ipHash,
                'usuario_id' => $usuarioId,
                'correo_cliente' => $correoCliente,
            ]
        );
    }

    /** @return array{pendientes:int,publicados:int,contactos:int,resenas:int} */
    public function stats(): array
    {
        $fila = Db::uno(
            "SELECT
                (SELECT COUNT(*) FROM directorio.talleres WHERE estado = 'pendiente') AS pendientes,
                (SELECT COUNT(*) FROM directorio.talleres WHERE estado = 'publicado') AS publicados,
                (SELECT COUNT(*) FROM directorio.contactos) AS contactos,
                (SELECT COUNT(*) FROM directorio.resenas) AS resenas"
        );
        return array_map('intval', $fila ?? ['pendientes'=>0,'publicados'=>0,'contactos'=>0,'resenas'=>0]);
    }

    /** @return array<int,array<string,mixed>> */
    public function talleresAdmin(string $estado = 'todos'): array
    {
        $condiciones = [];
        $parametros = [];
        if (in_array($estado, ['pendiente', 'publicado', 'pausado', 'rechazado'], true)) {
            $condiciones[] = 't.estado = :estado';
            $parametros['estado'] = $estado;
        }
        $where = $condiciones === [] ? '' : 'WHERE ' . implode(' AND ', $condiciones);
        return Db::todos(
            "SELECT t.*, o.nombre AS oficio
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             {$where}
             ORDER BY CASE WHEN t.estado = 'pendiente' THEN 0 ELSE 1 END, t.creado_en DESC
             LIMIT 200",
            $parametros
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function contactosAdmin(int $limite = 100): array
    {
        return Db::todos(
            "SELECT c.*, t.nombre AS taller, t.slug AS taller_slug, t.correo AS taller_correo
             FROM directorio.contactos c
             JOIN directorio.talleres t ON t.id = c.taller_id
             ORDER BY c.creado_en DESC
             LIMIT :limite",
            ['limite' => $limite]
        );
    }

    public function cambiarEstado(int $id, string $estado): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET estado = :estado WHERE id = :id', ['estado' => $estado, 'id' => $id]);
    }

    public function alternarVerificado(int $id): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET verificado = NOT verificado WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string,mixed>|null */
    public function oficioPorSlug(string $slug): ?array
    {
        return Db::uno(
            "SELECT o.*,
                    (SELECT COUNT(*) FROM directorio.talleres t WHERE t.oficio_id = o.id AND t.estado = 'publicado') AS talleres
             FROM directorio.oficios o
             WHERE o.slug = :slug AND o.activo
             LIMIT 1",
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function talleresPorOficio(string $slug): array
    {
        return Db::todos(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE o.slug = :slug AND t.estado = 'publicado'
             ORDER BY t.destacado DESC, t.verificado DESC, t.rating DESC
             LIMIT 60",
            ['slug' => $slug]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function talleresSitemap(): array
    {
        return Db::todos(
            "SELECT slug, creado_en FROM directorio.talleres WHERE estado = 'publicado' AND es_demo = false ORDER BY creado_en DESC LIMIT 5000"
        );
    }

    /** @return array<int,string> */
    public function oficiosSitemap(): array
    {
        return array_column(Db::todos(
            "SELECT o.slug FROM directorio.oficios o
             WHERE o.activo
               AND EXISTS (SELECT 1 FROM directorio.talleres t WHERE t.oficio_id = o.id AND t.estado = 'publicado')
             ORDER BY o.orden"
        ), 'slug');
    }

    /** @return array<int,array<string,mixed>> */
    public function mapaTalleres(): array
    {
        return Db::todos(
            "SELECT t.slug, t.nombre, t.colonia, t.municipio, t.lat, t.lng, t.rating, t.resenas_count, o.nombre AS oficio
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.estado = 'publicado' AND t.lat IS NOT NULL AND t.lng IS NOT NULL
             ORDER BY t.destacado DESC, t.rating DESC
             LIMIT 80"
        );
    }

    public function incrementarVista(int $id): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET vistas = vistas + 1 WHERE id = :id', ['id' => $id]);
    }

    /** @return array<string,mixed>|null */
    public function porCorreo(string $correo): ?array
    {
        return Db::uno(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE lower(t.correo) = lower(:correo) AND t.estado IN ('publicado','pendiente')
             ORDER BY t.creado_en DESC LIMIT 1",
            ['correo' => $correo]
        );
    }

    public function crearAcceso(string $correo, string $tipo = 'maestro', int $minutos = 30): string
    {
        $token = bin2hex(random_bytes(32));
        Db::insertar(
            "INSERT INTO operacion.accesos (correo, token_hash, expira_en, tipo)
             VALUES (:correo, :hash, now() + (:minutos * interval '1 minute'), :tipo)",
            ['correo' => mb_strtolower(trim($correo)), 'hash' => hash('sha256', $token), 'minutos' => $minutos, 'tipo' => $tipo]
        );
        return $token;
    }

    /** @return array<string,mixed>|null */
    public function consumirAcceso(string $token, string $tipo = 'maestro'): ?array
    {
        $hash = hash('sha256', $token);
        $fila = Db::uno(
            "SELECT a.id, a.correo FROM operacion.accesos a
             WHERE a.token_hash = :hash AND a.usado_en IS NULL AND a.expira_en > now() AND a.tipo = :tipo
             LIMIT 1",
            ['hash' => $hash, 'tipo' => $tipo]
        );
        if ($fila === null) {
            return null;
        }
        Db::ejecutar('UPDATE operacion.accesos SET usado_en = now() WHERE id = :id', ['id' => $fila['id']]);
        return $this->porCorreo((string) $fila['correo']);
    }

    /** @return array<string,mixed>|null */
    public function clientePorCorreo(string $correo): ?array
    {
        return Db::uno(
            "SELECT * FROM nucleo.usuarios WHERE lower(correo) = lower(:correo) AND rol = 'usuario' LIMIT 1",
            ['correo' => $correo]
        );
    }

    /** @return array<string,mixed>|null */
    public function clientePorId(int $id): ?array
    {
        return Db::uno("SELECT * FROM nucleo.usuarios WHERE id = :id AND rol = 'usuario' LIMIT 1", ['id' => $id]);
    }

    /** @return array<string,mixed> */
    public function registrarCliente(string $nombre, string $correo, string $telefono): array
    {
        $correo = mb_strtolower(trim($correo));
        $existente = $this->clientePorCorreo($correo);
        if ($existente !== null) {
            if ($existente['estado'] === 'pendiente') {
                Db::ejecutar(
                    "UPDATE nucleo.usuarios SET nombre = :nombre, telefono = :telefono WHERE id = :id",
                    ['nombre' => $nombre, 'telefono' => $telefono, 'id' => $existente['id']]
                );
                $existente = $this->clientePorId((int) $existente['id']);
            }
            return $existente;
        }
        $id = Db::insertar(
            "INSERT INTO nucleo.usuarios (nombre, correo, telefono, rol, estado) VALUES (:nombre, :correo, :telefono, 'usuario', 'pendiente')",
            ['nombre' => $nombre, 'correo' => $correo, 'telefono' => $telefono]
        );
        return $this->clientePorId($id) ?? ['id' => $id, 'nombre' => $nombre, 'correo' => $correo, 'telefono' => $telefono, 'estado' => 'pendiente'];
    }

    /** @return array<string,mixed>|null */
    public function consumirAccesoCliente(string $token): ?array
    {
        $hash = hash('sha256', $token);
        $fila = Db::uno(
            "SELECT id, correo FROM operacion.accesos
             WHERE token_hash = :hash AND usado_en IS NULL AND expira_en > now() AND tipo = 'cliente'
             LIMIT 1",
            ['hash' => $hash]
        );
        if ($fila === null) {
            return null;
        }
        Db::ejecutar('UPDATE operacion.accesos SET usado_en = now() WHERE id = :id', ['id' => $fila['id']]);
        $cliente = $this->clientePorCorreo((string) $fila['correo']);
        if ($cliente === null) {
            return null;
        }
        Db::ejecutar(
            "UPDATE nucleo.usuarios
             SET correo_verificado_en = COALESCE(correo_verificado_en, now()),
                 estado = CASE WHEN estado = 'pendiente' THEN 'activo' ELSE estado END
             WHERE id = :id",
            ['id' => $cliente['id']]
        );
        return $this->clientePorId((int) $cliente['id']);
    }

    public function actualizarCliente(int $id, string $nombre, string $telefono): void
    {
        Db::ejecutar(
            "UPDATE nucleo.usuarios SET nombre = :nombre, telefono = :telefono WHERE id = :id AND rol = 'usuario'",
            ['nombre' => $nombre, 'telefono' => $telefono, 'id' => $id]
        );
    }

    /** @return array<string,mixed> */
    public function resumenPanel(int $tallerId): array
    {
        $contactos = Db::uno(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado = 'nueva') AS nuevas,
                    COUNT(*) FILTER (WHERE estado = 'cerrada') AS cerradas
             FROM directorio.contactos WHERE taller_id = :id",
            ['id' => $tallerId]
        ) ?? [];
        $resenas = Db::uno(
            'SELECT COUNT(*) AS total, COALESCE(AVG(calificacion), 0) AS promedio FROM directorio.resenas WHERE taller_id = :id',
            ['id' => $tallerId]
        ) ?? [];
        $vistas = Db::uno('SELECT vistas FROM directorio.talleres WHERE id = :id', ['id' => $tallerId]);
        return [
            'contactos' => (int) ($contactos['total'] ?? 0),
            'nuevas' => (int) ($contactos['nuevas'] ?? 0),
            'cerradas' => (int) ($contactos['cerradas'] ?? 0),
            'resenas' => (int) ($resenas['total'] ?? 0),
            'promedio' => round((float) ($resenas['promedio'] ?? 0), 1),
            'vistas' => (int) ($vistas['vistas'] ?? 0),
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public function contactosTaller(int $tallerId): array
    {
        return Db::todos(
            "SELECT c.id, c.nombre, c.telefono, c.mensaje, c.estado, c.creado_en,
                    c.correo_cliente, u.correo AS cuenta_correo, u.correo_verificado_en
             FROM directorio.contactos c
             LEFT JOIN nucleo.usuarios u ON u.id = c.usuario_id
             WHERE c.taller_id = :id ORDER BY c.creado_en DESC LIMIT 100",
            ['id' => $tallerId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function contactosCliente(int $usuarioId): array
    {
        return Db::todos(
            "SELECT c.id, c.estado, c.mensaje, c.creado_en,
                    t.nombre AS taller, t.slug AS taller_slug, o.nombre AS oficio
             FROM directorio.contactos c
             JOIN directorio.talleres t ON t.id = c.taller_id
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE c.usuario_id = :id ORDER BY c.creado_en DESC LIMIT 50",
            ['id' => $usuarioId]
        );
    }

    public function cambiarEstadoContacto(int $contactoId, int $tallerId, string $estado): void
    {
        if (!in_array($estado, ['nueva', 'contactada', 'cerrada'], true)) {
            return;
        }
        Db::ejecutar(
            'UPDATE directorio.contactos SET estado = :estado WHERE id = :id AND taller_id = :taller',
            ['estado' => $estado, 'id' => $contactoId, 'taller' => $tallerId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public function resenasTaller(int $tallerId): array
    {
        return Db::todos(
            'SELECT id, autor_nombre, calificacion, texto, trabajo, respuesta, verificada, creado_en FROM directorio.resenas WHERE taller_id = :id ORDER BY creado_en DESC LIMIT 50',
            ['id' => $tallerId]
        );
    }

    public function responderResena(int $resenaId, int $tallerId, string $respuesta): void
    {
        Db::ejecutar(
            'UPDATE directorio.resenas SET respuesta = :respuesta WHERE id = :id AND taller_id = :taller',
            ['respuesta' => $respuesta, 'id' => $resenaId, 'taller' => $tallerId]
        );
    }

    /** @param array<string,mixed> $datos */
    public function actualizarPerfil(int $tallerId, array $datos): void
    {
        Db::ejecutar(
            "UPDATE directorio.talleres SET
                responsable = :responsable,
                descripcion = :descripcion,
                whatsapp = :whatsapp,
                colonia = :colonia,
                municipio = :municipio,
                horario = :horario,
                precio_desde_centavos = :precio
             WHERE id = :id",
            [
                'responsable' => $datos['responsable'],
                'descripcion' => $datos['descripcion'],
                'whatsapp' => $datos['whatsapp'],
                'colonia' => $datos['colonia'],
                'municipio' => $datos['municipio'],
                'horario' => $datos['horario'],
                'precio' => $datos['precio'],
                'id' => $tallerId,
            ]
        );
    }

    /** @return array<string,mixed>|null */
    public function porId(int $id): ?array
    {
        return Db::uno(
            "SELECT t.*, o.nombre AS oficio, o.slug AS oficio_slug
             FROM directorio.talleres t
             JOIN directorio.oficios o ON o.id = t.oficio_id
             WHERE t.id = :id LIMIT 1",
            ['id' => $id]
        );
    }

    public function activarOficioDeTaller(int $tallerId): void
    {
        Db::ejecutar(
            "UPDATE directorio.oficios SET activo = true, propuesto = false
             WHERE id = (SELECT oficio_id FROM directorio.talleres WHERE id = :id)",
            ['id' => $tallerId]
        );
    }

    public function crearTokenVerificacion(int $tallerId): string
    {
        $token = bin2hex(random_bytes(32));
        Db::ejecutar(
            "UPDATE directorio.talleres
             SET token_verificacion_hash = :hash,
                 token_verificacion_expira = now() + interval '48 hours'
             WHERE id = :id",
            ['hash' => hash('sha256', $token), 'id' => $tallerId]
        );
        return $token;
    }

    /** @return array<string,mixed>|null */
    public function verificarCorreo(string $token): ?array
    {
        $fila = Db::uno(
            "SELECT id, estado FROM directorio.talleres
             WHERE token_verificacion_hash = :hash
               AND token_verificacion_expira > now()
               AND correo_verificado_en IS NULL
             LIMIT 1",
            ['hash' => hash('sha256', $token)]
        );
        if ($fila === null) {
            return null;
        }
        $estado = $fila['estado'] === 'pendiente' ? 'publicado' : $fila['estado'];
        Db::ejecutar(
            "UPDATE directorio.talleres
             SET correo_verificado_en = now(),
                 token_verificacion_hash = NULL,
                 token_verificacion_expira = NULL,
                 estado = :estado
             WHERE id = :id",
            ['estado' => $estado, 'id' => $fila['id']]
        );
        return $this->porId((int) $fila['id']);
    }

    public function reenviarVerificacion(int $tallerId): ?string
    {
        $taller = $this->porId($tallerId);
        if ($taller === null || empty($taller['correo'])) {
            return null;
        }
        return $this->crearTokenVerificacion($tallerId);
    }

    public function perfilReciente(string $whatsapp, string $correo): bool
    {
        $fila = Db::uno(
            "SELECT 1 AS existe FROM directorio.talleres
             WHERE (whatsapp = :whatsapp OR lower(correo) = lower(:correo))
               AND creado_en > now() - interval '24 hours'
             LIMIT 1",
            ['whatsapp' => $whatsapp, 'correo' => $correo]
        );
        return $fila !== null;
    }

    public function actualizarFoto(int $tallerId, string $ruta): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET foto = :foto WHERE id = :id', ['foto' => $ruta, 'id' => $tallerId]);
    }

    public function actualizarLogo(int $tallerId, string $ruta): void
    {
        Db::ejecutar('UPDATE directorio.talleres SET logo = :logo WHERE id = :id', ['logo' => $ruta, 'id' => $tallerId]);
    }


    // ---------- Reportes y moderación ----------

    public function registrarReporte(array $datos): int
    {
        $ipHash = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|reportes|tallerabierto');
        return Db::insertar(
            "INSERT INTO operacion.reportes
                (tipo_objetivo, taller_id, usuario_id, objetivo_nombre, motivo, objeto, detalle, correo_reportante,
                 reportado_por_usuario_id, reportado_por_taller_id, ip_hash)
             VALUES
                (:tipo_objetivo, :taller_id, :usuario_id, :objetivo_nombre, :motivo, :objeto, :detalle, :correo_reportante,
                 :reportado_por_usuario_id, :reportado_por_taller_id, :ip_hash)",
            [
                'tipo_objetivo' => $datos['tipo_objetivo'],
                'taller_id' => $datos['taller_id'] ?? null,
                'usuario_id' => $datos['usuario_id'] ?? null,
                'objetivo_nombre' => $datos['objetivo_nombre'] ?? '',
                'motivo' => $datos['motivo'],
                'objeto' => $datos['objeto'] ?? 'perfil',
                'detalle' => $datos['detalle'] ?? '',
                'correo_reportante' => $datos['correo_reportante'] ?? null,
                'reportado_por_usuario_id' => $datos['reportado_por_usuario_id'] ?? null,
                'reportado_por_taller_id' => $datos['reportado_por_taller_id'] ?? null,
                'ip_hash' => $ipHash,
            ]
        );
    }

    private const SELECT_REPORTE = "SELECT r.*,
                t.nombre AS taller_nombre, t.slug AS taller_slug, t.estado AS taller_estado,
                t.foto AS taller_foto, t.logo AS taller_logo, t.correo AS taller_correo,
                t.whatsapp AS taller_whatsapp, t.descripcion AS taller_descripcion,
                t.colonia AS taller_colonia, t.municipio AS taller_municipio,
                t.es_demo AS taller_demo, o.nombre AS taller_oficio,
                u.nombre AS usuario_nombre, u.correo AS usuario_correo,
                u.telefono AS usuario_telefono, u.estado AS usuario_estado,
                u.correo_verificado_en AS usuario_verificado_en, u.creado_en AS usuario_creado_en,
                ru.nombre AS reportero_usuario, ru.correo AS reportero_usuario_correo,
                rt.nombre AS reportero_taller, rt.correo AS reportero_taller_correo
         FROM operacion.reportes r
         LEFT JOIN directorio.talleres t ON t.id = r.taller_id
         LEFT JOIN directorio.oficios o ON o.id = t.oficio_id
         LEFT JOIN nucleo.usuarios u ON u.id = r.usuario_id
         LEFT JOIN nucleo.usuarios ru ON ru.id = r.reportado_por_usuario_id
         LEFT JOIN directorio.talleres rt ON rt.id = r.reportado_por_taller_id";

    /** @return array<string,mixed>|null */
    public function reportePorId(int $id): ?array
    {
        return Db::uno(self::SELECT_REPORTE . ' WHERE r.id = :id LIMIT 1', ['id' => $id]);
    }

    /** @return array<int,array<string,mixed>> */
    public function reportesAdmin(string $estado = 'todos', string $motivo = 'todos'): array
    {
        $where = [];
        $params = [];
        if (in_array($estado, ['nuevo', 'revisado', 'resuelto', 'descartado'], true)) {
            $where[] = 'r.estado = :estado';
            $params['estado'] = $estado;
        }
        if (array_key_exists($motivo, motivos_reporte())) {
            $where[] = 'r.motivo = :motivo';
            $params['motivo'] = $motivo;
        }
        $sql = self::SELECT_REPORTE;
        if ($where !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= " ORDER BY CASE r.estado WHEN 'nuevo' THEN 0 WHEN 'revisado' THEN 1 ELSE 2 END, r.creado_en DESC LIMIT 200";
        return Db::todos($sql, $params);
    }

    /** @return array{total:int,nuevos:int,revisados:int,resueltos:int,descartados:int} */
    public function contarReportes(): array
    {
        $fila = Db::uno(
            "SELECT COUNT(*) AS total,
                    COUNT(*) FILTER (WHERE estado = 'nuevo') AS nuevos,
                    COUNT(*) FILTER (WHERE estado = 'revisado') AS revisados,
                    COUNT(*) FILTER (WHERE estado = 'resuelto') AS resueltos,
                    COUNT(*) FILTER (WHERE estado = 'descartado') AS descartados
             FROM operacion.reportes"
        ) ?? [];
        return [
            'total' => (int) ($fila['total'] ?? 0),
            'nuevos' => (int) ($fila['nuevos'] ?? 0),
            'revisados' => (int) ($fila['revisados'] ?? 0),
            'resueltos' => (int) ($fila['resueltos'] ?? 0),
            'descartados' => (int) ($fila['descartados'] ?? 0),
        ];
    }

    public function contarReportesNuevos(): int
    {
        $fila = Db::uno("SELECT COUNT(*) AS c FROM operacion.reportes WHERE estado = 'nuevo'");
        return (int) ($fila['c'] ?? 0);
    }

    private function borrarUpload(?string $ruta): void
    {
        $ruta = ltrim((string) $ruta, '/');
        if ($ruta === '' || !str_starts_with($ruta, 'uploads/')) {
            return;
        }
        $public = realpath(dirname(__DIR__, 2) . '/public');
        $abs = realpath(dirname(__DIR__, 2) . '/public/' . $ruta);
        if ($public !== false && $abs !== false && str_starts_with($abs, $public . DIRECTORY_SEPARATOR) && is_file($abs)) {
            @unlink($abs);
        }
    }

    /**
     * Aplica una acción de moderación y actualiza el reporte.
     * Devuelve un mensaje para el admin, o null si el reporte/acción no es válido.
     */
    public function procesarReporte(int $reporteId, string $accion, string $nota = ''): ?string
    {
        $r = $this->reportePorId($reporteId);
        if ($r === null) {
            return null;
        }
        $nota = mb_substr(trim($nota), 0, 2000);
        $validas = ['revisar', 'resolver', 'descartar', 'pausar_taller', 'baja_taller', 'reactivar_taller', 'quitar_foto', 'quitar_logo', 'suspender_usuario', 'reactivar_usuario'];
        if (!in_array($accion, $validas, true)) {
            return null;
        }

        if ($accion === 'revisar') {
            if (in_array($r['estado'], ['resuelto', 'descartado'], true)) {
                return null;
            }
            Db::ejecutar(
                "UPDATE operacion.reportes SET estado = 'revisado', revisado_en = COALESCE(revisado_en, now()),
                        nota_admin = COALESCE(NULLIF(:nota, ''), nota_admin) WHERE id = :id",
                ['nota' => $nota, 'id' => $reporteId]
            );
            return 'Reporte marcado en revisión.';
        }

        if ($accion === 'resolver' || $accion === 'descartar') {
            $estado = $accion === 'resolver' ? 'resuelto' : 'descartado';
            Db::ejecutar(
                "UPDATE operacion.reportes SET estado = :estado, accion = :accion,
                        revisado_en = COALESCE(revisado_en, now()), resuelto_en = now(),
                        nota_admin = COALESCE(NULLIF(:nota, ''), nota_admin) WHERE id = :id",
                ['estado' => $estado, 'accion' => $accion, 'nota' => $nota, 'id' => $reporteId]
            );
            return $accion === 'resolver' ? 'Reporte marcado como resuelto.' : 'Reporte descartado.';
        }

        $mensaje = '';
        if (in_array($accion, ['pausar_taller', 'baja_taller', 'reactivar_taller', 'quitar_foto', 'quitar_logo'], true)) {
            if ($r['tipo_objetivo'] !== 'taller' || empty($r['taller_id'])) {
                return 'Este reporte no apunta a un taller.';
            }
            $tallerId = (int) $r['taller_id'];
            if ($accion === 'pausar_taller') {
                Db::ejecutar("UPDATE directorio.talleres SET estado = 'pausado' WHERE id = :id", ['id' => $tallerId]);
                $mensaje = 'Perfil pausado y oculto del directorio.';
            } elseif ($accion === 'baja_taller') {
                Db::ejecutar("UPDATE directorio.talleres SET estado = 'rechazado' WHERE id = :id", ['id' => $tallerId]);
                $mensaje = 'Perfil dado de baja y oculto del directorio.';
            } elseif ($accion === 'reactivar_taller') {
                Db::ejecutar("UPDATE directorio.talleres SET estado = 'publicado' WHERE id = :id", ['id' => $tallerId]);
                $this->activarOficioDeTaller($tallerId);
                $mensaje = 'Perfil reactivado y publicado.';
            } elseif ($accion === 'quitar_foto') {
                $this->borrarUpload($r['taller_foto'] ?? null);
                Db::ejecutar('UPDATE directorio.talleres SET foto = NULL WHERE id = :id', ['id' => $tallerId]);
                $mensaje = 'Foto de portada retirada.';
            } else {
                $this->borrarUpload($r['taller_logo'] ?? null);
                Db::ejecutar('UPDATE directorio.talleres SET logo = NULL WHERE id = :id', ['id' => $tallerId]);
                $mensaje = 'Logo retirado.';
            }
        } elseif (in_array($accion, ['suspender_usuario', 'reactivar_usuario'], true)) {
            if ($r['tipo_objetivo'] !== 'usuario' || empty($r['usuario_id'])) {
                return 'Este reporte no apunta a una cuenta de cliente.';
            }
            $usuarioId = (int) $r['usuario_id'];
            if ($accion === 'suspender_usuario') {
                Db::ejecutar("UPDATE nucleo.usuarios SET estado = 'suspendido' WHERE id = :id AND rol = 'usuario'", ['id' => $usuarioId]);
                $correo = (string) ($r['usuario_correo'] ?? '');
                if ($correo !== '') {
                    Db::ejecutar(
                        "UPDATE operacion.accesos SET usado_en = now()
                         WHERE lower(correo) = lower(:correo) AND tipo = 'cliente' AND usado_en IS NULL",
                        ['correo' => $correo]
                    );
                }
                $mensaje = 'Cuenta de cliente suspendida y dada de baja; ya no puede entrar ni pedir contacto.';
            } else {
                Db::ejecutar("UPDATE nucleo.usuarios SET estado = 'activo' WHERE id = :id AND rol = 'usuario'", ['id' => $usuarioId]);
                $mensaje = 'Cuenta de cliente reactivada.';
            }
        } else {
            return null;
        }

        Db::ejecutar(
            "UPDATE operacion.reportes SET estado = 'resuelto', accion = :accion,
                    revisado_en = COALESCE(revisado_en, now()), resuelto_en = now(),
                    nota_admin = COALESCE(NULLIF(:nota, ''), nota_admin) WHERE id = :id",
            ['accion' => $accion, 'nota' => $nota, 'id' => $reporteId]
        );
        return $mensaje;
    }
}
