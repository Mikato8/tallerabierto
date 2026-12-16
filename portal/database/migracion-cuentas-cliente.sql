-- TallerAbierto · cuentas verificadas para clientes
-- Ambos lados de una solicitud tienen cuenta: maestro verificado y cliente con correo confirmado.
ALTER TABLE operacion.accesos
    ADD COLUMN IF NOT EXISTS tipo VARCHAR(20) NOT NULL DEFAULT 'maestro';

ALTER TABLE nucleo.usuarios
    ADD COLUMN IF NOT EXISTS correo_verificado_en TIMESTAMPTZ;

ALTER TABLE directorio.contactos
    ADD COLUMN IF NOT EXISTS usuario_id BIGINT REFERENCES nucleo.usuarios(id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS correo_cliente VARCHAR(190);

CREATE INDEX IF NOT EXISTS idx_contactos_usuario ON directorio.contactos (usuario_id, creado_en DESC);
CREATE INDEX IF NOT EXISTS idx_usuarios_correo ON nucleo.usuarios (lower(correo));

COMMENT ON COLUMN operacion.accesos.tipo IS 'maestro | cliente';
COMMENT ON COLUMN nucleo.usuarios.correo_verificado_en IS 'Correo confirmado con enlace de un solo uso';
COMMENT ON COLUMN directorio.contactos.usuario_id IS 'Cuenta del cliente que pidió el contacto';
