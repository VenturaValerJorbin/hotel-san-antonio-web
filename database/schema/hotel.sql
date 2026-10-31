CREATE TABLE tipo_habitacion (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(40)   NOT NULL UNIQUE,
    descripcion    VARCHAR(255)  NOT NULL,
    detalle        TEXT          NULL,
    capacidad      TINYINT UNSIGNED NOT NULL,
    precio_noche   DECIMAL(8,2)  NOT NULL CHECK (precio_noche > 0),
    activo         TINYINT(1)    NOT NULL DEFAULT 1,
    created_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE foto_tipo_habitacion (
    id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_id  INT UNSIGNED NOT NULL,
    ruta     VARCHAR(255) NOT NULL,
    orden    TINYINT UNSIGNED NOT NULL DEFAULT 1,
    CONSTRAINT fk_foto_tipo FOREIGN KEY (tipo_id) REFERENCES tipo_habitacion(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE habitacion (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    numero       VARCHAR(5)   NOT NULL UNIQUE,
    piso         TINYINT UNSIGNED NOT NULL,
    tipo_id      INT UNSIGNED NOT NULL,
    estado       ENUM('disponible','ocupada','limpieza','mantenimiento') NOT NULL DEFAULT 'disponible',
    descripcion  VARCHAR(255) NULL,
    activo       TINYINT(1)   NOT NULL DEFAULT 1,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_habitacion_tipo FOREIGN KEY (tipo_id) REFERENCES tipo_habitacion(id)
) ENGINE=InnoDB;

CREATE TABLE servicio (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(50) NOT NULL UNIQUE,
    icono   VARCHAR(30) NULL
) ENGINE=InnoDB;


CREATE TABLE tipo_servicio (
    tipo_id      INT UNSIGNED NOT NULL,
    servicio_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (tipo_id, servicio_id),
    CONSTRAINT fk_ts_tipo     FOREIGN KEY (tipo_id)     REFERENCES tipo_habitacion(id) ON DELETE CASCADE,
    CONSTRAINT fk_ts_servicio FOREIGN KEY (servicio_id) REFERENCES servicio(id)        ON DELETE CASCADE
) ENGINE=InnoDB;




CREATE TABLE rol (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE usuario (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rol_id      INT UNSIGNED NOT NULL,
    nombres     VARCHAR(80)  NOT NULL,
    correo      VARCHAR(100) NOT NULL UNIQUE,
    clave       VARCHAR(255) NOT NULL,
    activo      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuario_rol FOREIGN KEY (rol_id) REFERENCES rol(id)
) ENGINE=InnoDB;




CREATE TABLE huesped (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tipo_documento    ENUM('DNI','PASAPORTE','CE') NOT NULL DEFAULT 'DNI',
    numero_documento  VARCHAR(20)  NOT NULL,
    nombre_completo   VARCHAR(160) NOT NULL,
    correo            VARCHAR(100) NULL,
    telefono          VARCHAR(20)  NOT NULL,
    created_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_huesped_documento (tipo_documento, numero_documento)
) ENGINE=InnoDB;


CREATE TABLE parametro (
    clave        VARCHAR(50)  PRIMARY KEY,
    valor        VARCHAR(50)  NOT NULL,
    descripcion  VARCHAR(150) NOT NULL,
    updated_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;




CREATE TABLE categoria_producto (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre  VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;


CREATE TABLE producto (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    categoria_id  INT UNSIGNED NOT NULL,
    nombre        VARCHAR(80)  NOT NULL,
    descripcion   VARCHAR(200) NULL,
    precio        DECIMAL(7,2) NULL CHECK (precio IS NULL OR precio > 0),
    foto          VARCHAR(255) NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_producto_categoria FOREIGN KEY (categoria_id) REFERENCES categoria_producto(id)
) ENGINE=InnoDB;









CREATE TABLE plan_pension (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre            VARCHAR(40)  NOT NULL,
    descripcion       VARCHAR(200) NULL,
    precio_por_noche  DECIMAL(6,2) NOT NULL DEFAULT 0,   -- precios de ejemplo, por confirmar con el hotel
    orden             TINYINT UNSIGNED NOT NULL DEFAULT 0,
    activo            TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE reserva (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo               VARCHAR(12)  NOT NULL UNIQUE,
    huesped_id           INT UNSIGNED NOT NULL,
    habitacion_id        INT UNSIGNED NOT NULL,
    fecha_ingreso        DATE         NOT NULL,
    fecha_salida         DATE         NOT NULL,
    num_huespedes        TINYINT UNSIGNED NOT NULL DEFAULT 1,
    precio_noche         DECIMAL(8,2) NOT NULL,             -- foto del precio al reservar
    plan_pension_id      INT UNSIGNED NOT NULL DEFAULT 1,   -- 1 = Solo alojamiento
    precio_plan_pension  DECIMAL(6,2) NOT NULL DEFAULT 0,   -- foto del precio del plan al reservar
    monto_descuento      DECIMAL(9,2) NOT NULL DEFAULT 0,   -- descuento por canje de puntos
    monto_adelanto       DECIMAL(9,2) NOT NULL,             -- lo que se cobra online al reservar
    modalidad_pago       ENUM('completo','fraccionado') NOT NULL DEFAULT 'completo',
    estado               ENUM('pendiente','confirmada','checkin','checkout','cancelada','no_show') NOT NULL DEFAULT 'pendiente',
    observaciones        VARCHAR(255) NULL,
    usuario_id           INT UNSIGNED NULL,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_reserva_huesped     FOREIGN KEY (huesped_id)      REFERENCES huesped(id),
    CONSTRAINT fk_reserva_habitacion  FOREIGN KEY (habitacion_id)   REFERENCES habitacion(id),
    CONSTRAINT fk_reserva_usuario     FOREIGN KEY (usuario_id)      REFERENCES usuario(id),
    CONSTRAINT fk_reserva_plan_pension FOREIGN KEY (plan_pension_id) REFERENCES plan_pension(id),
    CONSTRAINT ck_reserva_fechas CHECK (fecha_salida > fecha_ingreso),
    INDEX idx_reserva_fechas (habitacion_id, fecha_ingreso, fecha_salida)
) ENGINE=InnoDB;


CREATE TABLE pago (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reserva_id           INT UNSIGNED NOT NULL,
    tipo                 ENUM('adelanto','saldo','total') NOT NULL,
    monto                DECIMAL(9,2) NOT NULL CHECK (monto > 0),
    metodo               ENUM('tarjeta','yape','transferencia','efectivo') NOT NULL,
    estado               ENUM('pendiente','aprobado','rechazado','reembolsado') NOT NULL DEFAULT 'pendiente',
    pasarela             VARCHAR(30)  NULL,
    codigo_transaccion   VARCHAR(80)  NULL,
    motivo_reembolso     VARCHAR(255) NULL,
    fecha_pago           DATETIME     NULL,
    fecha_reembolso      DATETIME     NULL,
    usuario_id           INT UNSIGNED NULL,
    created_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pago_reserva FOREIGN KEY (reserva_id) REFERENCES reserva(id),
    CONSTRAINT fk_pago_usuario FOREIGN KEY (usuario_id) REFERENCES usuario(id)
) ENGINE=InnoDB;









CREATE TABLE recompensa (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(80)  NOT NULL,
    descripcion        VARCHAR(200) NULL,
    puntos_requeridos  INT UNSIGNED NOT NULL,
    noches_minimas     TINYINT UNSIGNED NULL,  -- ej. "pension completa" solo si la estadia es de 2+ noches
    tipo               ENUM('pago_fraccionado','descuento','producto','noche_gratis','plan_pension') NOT NULL,
    valor              DECIMAL(5,2) NULL,
    producto_id        INT UNSIGNED NULL,
    plan_pension_id    INT UNSIGNED NULL,
    consume_puntos     TINYINT(1)   NOT NULL DEFAULT 1,
    activo             TINYINT(1)   NOT NULL DEFAULT 1,
    created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_recompensa_producto     FOREIGN KEY (producto_id)     REFERENCES producto(id),
    CONSTRAINT fk_recompensa_plan_pension FOREIGN KEY (plan_pension_id) REFERENCES plan_pension(id)
) ENGINE=InnoDB;

CREATE TABLE canje_recompensa (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    huesped_id    INT UNSIGNED NOT NULL,
    recompensa_id INT UNSIGNED NOT NULL,
    reserva_id    INT UNSIGNED NULL,
    estado        ENUM('pendiente','entregado','anulado') NOT NULL DEFAULT 'pendiente',
    created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_canje_huesped    FOREIGN KEY (huesped_id)    REFERENCES huesped(id),
    CONSTRAINT fk_canje_recompensa FOREIGN KEY (recompensa_id) REFERENCES recompensa(id),
    CONSTRAINT fk_canje_reserva    FOREIGN KEY (reserva_id)    REFERENCES reserva(id)
) ENGINE=InnoDB;


CREATE TABLE movimiento_puntos (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    huesped_id   INT UNSIGNED NOT NULL,
    reserva_id   INT UNSIGNED NULL,
    canje_id     INT UNSIGNED NULL,
    tipo         ENUM('ganado','canjeado','ajuste') NOT NULL,
    puntos       INT          NOT NULL,
    descripcion  VARCHAR(150) NULL,
    created_at   TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mp_huesped FOREIGN KEY (huesped_id) REFERENCES huesped(id),
    CONSTRAINT fk_mp_reserva FOREIGN KEY (reserva_id) REFERENCES reserva(id),
    CONSTRAINT fk_mp_canje   FOREIGN KEY (canje_id)   REFERENCES canje_recompensa(id)
) ENGINE=InnoDB;




CREATE TABLE pedido (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reserva_id     INT UNSIGNED NULL,
    tipo           ENUM('room_service','restaurante') NOT NULL,
    estado         ENUM('pendiente','preparando','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
    created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_pedido_reserva FOREIGN KEY (reserva_id) REFERENCES reserva(id)
) ENGINE=InnoDB;

CREATE TABLE detalle_pedido (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    pedido_id        INT UNSIGNED NOT NULL,
    producto_id      INT UNSIGNED NOT NULL,
    cantidad         SMALLINT UNSIGNED NOT NULL,
    precio_unitario  DECIMAL(7,2) NOT NULL,
    CONSTRAINT fk_dp_pedido   FOREIGN KEY (pedido_id)   REFERENCES pedido(id) ON DELETE CASCADE,
    CONSTRAINT fk_dp_producto FOREIGN KEY (producto_id) REFERENCES producto(id)
) ENGINE=InnoDB;

CREATE TABLE comprobante (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reserva_id  INT UNSIGNED NULL,
    pedido_id   INT UNSIGNED NULL,
    tipo        ENUM('boleta','factura') NOT NULL DEFAULT 'boleta',
    serie       VARCHAR(4)   NOT NULL,
    numero      INT UNSIGNED NOT NULL,
    monto       DECIMAL(9,2) NOT NULL,
    emitido_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_comprobante (serie, numero),
    CONSTRAINT fk_comp_reserva FOREIGN KEY (reserva_id) REFERENCES reserva(id),
    CONSTRAINT fk_comp_pedido  FOREIGN KEY (pedido_id)  REFERENCES pedido(id)
) ENGINE=InnoDB;




CREATE TABLE lugar_turistico (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(80)  NOT NULL,
    categoria    VARCHAR(30)  NOT NULL,
    descripcion  VARCHAR(255) NOT NULL,
    foto         VARCHAR(255) NULL,
    activo       TINYINT(1)   NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE mensaje_contacto (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    correo      VARCHAR(100) NOT NULL,
    telefono    VARCHAR(20)  NOT NULL,
    asunto      ENUM('reserva','consulta','sugerencia','reclamo') NOT NULL,
    mensaje     VARCHAR(500) NOT NULL,
    leido       TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;




CREATE TABLE limite_intento (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip         VARCHAR(45)  NOT NULL,
    accion     VARCHAR(40)  NOT NULL,
    creado_en  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_limite (ip, accion, creado_en)
) ENGINE=InnoDB;




CREATE VIEW vista_reserva AS
SELECT r.*,
       DATEDIFF(r.fecha_salida, r.fecha_ingreso)                                                     AS noches,
       DATEDIFF(r.fecha_salida, r.fecha_ingreso) * (r.precio_noche + r.precio_plan_pension) - r.monto_descuento AS monto_total,
       COALESCE(p.pagado, 0)                                                                         AS monto_pagado,
       DATEDIFF(r.fecha_salida, r.fecha_ingreso) * (r.precio_noche + r.precio_plan_pension) - r.monto_descuento
           - COALESCE(p.pagado, 0)                                                                   AS saldo_pendiente
FROM reserva r
LEFT JOIN (SELECT reserva_id, SUM(monto) AS pagado
           FROM pago WHERE estado = 'aprobado' GROUP BY reserva_id) p ON p.reserva_id = r.id;

CREATE VIEW vista_puntos_huesped AS
SELECT h.id AS huesped_id, COALESCE(SUM(m.puntos), 0) AS puntos
FROM huesped h
LEFT JOIN movimiento_puntos m ON m.huesped_id = h.id
GROUP BY h.id;

CREATE VIEW vista_pedido AS
SELECT p.*, COALESCE((SELECT SUM(d.cantidad * d.precio_unitario)
    FROM detalle_pedido d WHERE d.pedido_id = p.id), 0) AS total
FROM pedido p;
