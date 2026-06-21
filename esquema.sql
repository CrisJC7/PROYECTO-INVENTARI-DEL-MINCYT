PRAGMA foreign_keys = ON;

-- 1. ESTRUCTURA Y SEGURIDAD
CREATE TABLE roles (
    id_rol INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre_rol TEXT NOT NULL UNIQUE
);

CREATE TABLE usuarios (
    id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,
    cedula TEXT UNIQUE NOT NULL,
    nombre TEXT NOT NULL,
    password_hash TEXT NOT NULL,
    id_rol INTEGER NOT NULL,
    FOREIGN KEY(id_rol) REFERENCES roles(id_rol)
);

CREATE TABLE departamentos (
    id_depto INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre_depto TEXT NOT NULL UNIQUE
);

-- 2. CATÁLOGO
CREATE TABLE categorias (
    id_cat INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre_cat TEXT NOT NULL
);

CREATE TABLE productos (
    id_producto INTEGER PRIMARY KEY AUTOINCREMENT,
    id_cat INTEGER NOT NULL,
    nombre_producto TEXT NOT NULL,
    es_unitario BOOLEAN NOT NULL,
    FOREIGN KEY(id_cat) REFERENCES categorias(id_cat)
);

-- 3. INVENTARIO
CREATE TABLE activos_unitarios (
    bien_nacional TEXT PRIMARY KEY,
    id_producto INTEGER NOT NULL,
    serial_fabrica TEXT,
    estado TEXT CHECK(estado IN ('Almacen', 'Asignado', 'Dañado', 'Desincorporado')),
    id_depto_actual INTEGER,
    FOREIGN KEY(id_producto) REFERENCES productos(id_producto),
    FOREIGN KEY(id_depto_actual) REFERENCES departamentos(id_depto)
);

CREATE TABLE stock_consumibles (
    id_producto INTEGER PRIMARY KEY,
    cantidad_actual INTEGER NOT NULL CHECK(cantidad_actual >= 0),
    FOREIGN KEY(id_producto) REFERENCES productos(id_producto)
);

-- 4. MOVIMIENTOS
CREATE TABLE movimientos_cabecera (
    id_movimiento INTEGER PRIMARY KEY AUTOINCREMENT,
    fecha_hora DATETIME DEFAULT CURRENT_TIMESTAMP,
    id_usuario INTEGER NOT NULL,
    tipo_movimiento TEXT CHECK(tipo_movimiento IN ('Entrada', 'Salida', 'Traslado', 'Baja')),
    observaciones TEXT,
    FOREIGN KEY(id_usuario) REFERENCES usuarios(id_usuario)
);

CREATE TABLE detalle_movimiento (
    id_movimiento INTEGER NOT NULL,
    id_producto INTEGER NOT NULL,
    bien_nacional TEXT,
    cantidad INTEGER NOT NULL,
    FOREIGN KEY(id_movimiento) REFERENCES movimientos_cabecera(id_movimiento),
    FOREIGN KEY(id_producto) REFERENCES productos(id_producto)
);
