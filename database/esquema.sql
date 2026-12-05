-- =========================================================
-- Taller Mecánico - Esquema de Base de Datos
-- Grupo: 8
-- Rol: Líder de Base de Datos / Backend MVC
-- =========================================================

CREATE DATABASE IF NOT EXISTS TallerMecanico CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE TallerMecanico;

-- -------------------------------------------------------
-- 1. USUARIOS (login del sistema)
-- -------------------------------------------------------
CREATE TABLE Usuarios (
    IdUsuario INT AUTO_INCREMENT PRIMARY KEY,
    Nombre    VARCHAR(100) NOT NULL,
    Correo    VARCHAR(100) NOT NULL UNIQUE,
    Password  VARCHAR(255) NOT NULL,           -- se guarda con password_hash()
    Rol       VARCHAR(20)  NOT NULL,           -- 'Admin' | 'Mecanico' | 'Recepcion' | 'Cliente'
    CorreoVerificado TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = confirmó su correo con el código de 6 dígitos
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- -------------------------------------------------------
-- 2. MECÁNICOS
-- -------------------------------------------------------
CREATE TABLE Mecanicos (
    IdMecanico  INT AUTO_INCREMENT PRIMARY KEY,
    Nombre      VARCHAR(100) NOT NULL,
    Telefono    VARCHAR(10)  NOT NULL,
    Especialidad VARCHAR(50) NULL,
    IdUsuario   INT NULL UNIQUE,          -- liga este mecánico a su cuenta de login (si tiene una)
    FOREIGN KEY (IdUsuario) REFERENCES Usuarios(IdUsuario)
        ON DELETE SET NULL
);

-- -------------------------------------------------------
-- 3. VEHÍCULOS
-- -------------------------------------------------------
CREATE TABLE Vehiculos (
    IdVehiculo    INT AUTO_INCREMENT PRIMARY KEY,
    Placa         VARCHAR(7)  NOT NULL UNIQUE,
    Marca         VARCHAR(50) NOT NULL,
    Modelo        VARCHAR(50) NOT NULL,
    Anio          INT NULL,
    Dueno         VARCHAR(100) NOT NULL,
    TelefonoDueno VARCHAR(10) NOT NULL,
    IdCliente     INT NULL,              -- si el vehículo lo registró un Cliente (autoservicio); NULL = lo ingresó el taller
    CONSTRAINT chk_anio CHECK (Anio IS NULL OR Anio >= 1980)
);

-- -------------------------------------------------------
-- 4. REPUESTOS
-- -------------------------------------------------------
CREATE TABLE Repuestos (
    IdRepuesto     INT AUTO_INCREMENT PRIMARY KEY,
    NombreRepuesto VARCHAR(100) NOT NULL,
    PrecioUnitario DECIMAL(10,2) NOT NULL,
    Stock          INT NOT NULL DEFAULT 0
);

-- -------------------------------------------------------
-- 5. ÓRDENES DE TRABAJO
--    Estados válidos (documentar igual en frontend/JS):
--    'Ingresado' | 'En revision' | 'En reparacion' | 'Reparado' | 'Entregado'
-- -------------------------------------------------------
CREATE TABLE OrdenesTrabajo (
    IdOrden          INT AUTO_INCREMENT PRIMARY KEY,
    FechaIngreso     DATE NOT NULL,
    DescripcionFalla TEXT NOT NULL,
    CostoEstimado    DECIMAL(10,2) NULL,
    Estado           VARCHAR(30) NOT NULL DEFAULT 'Ingresado',
    IdVehiculo       INT NOT NULL,
    IdMecanico       INT NULL,
    CreatedAt        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (IdVehiculo) REFERENCES Vehiculos(IdVehiculo)
        ON DELETE RESTRICT,
    FOREIGN KEY (IdMecanico) REFERENCES Mecanicos(IdMecanico)
        ON DELETE SET NULL
);

-- -------------------------------------------------------
-- 6. DETALLE DE REPUESTOS POR ORDEN
-- -------------------------------------------------------
CREATE TABLE DetallesRepuestosOrden (
    IdDetalle      INT AUTO_INCREMENT PRIMARY KEY,
    IdOrden        INT NOT NULL,
    IdRepuesto     INT NOT NULL,
    Cantidad       INT NOT NULL,
    PrecioAplicado DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (IdOrden) REFERENCES OrdenesTrabajo(IdOrden)
        ON DELETE CASCADE,
    FOREIGN KEY (IdRepuesto) REFERENCES Repuestos(IdRepuesto)
        ON DELETE RESTRICT
);

-- -------------------------------------------------------
-- 7. CLIENTES (registro público, sin relación con el personal del taller)
--    Cada fila liga 1-a-1 con una cuenta de login en Usuarios (Rol='Cliente'),
--    creada desde el formulario público de registro. Guarda datos
--    adicionales usados luego para análisis externo (ej. Power BI).
-- -------------------------------------------------------
CREATE TABLE Clientes (
    IdCliente       INT AUTO_INCREMENT PRIMARY KEY,
    IdUsuario       INT NOT NULL UNIQUE,
    Telefono        VARCHAR(10)  NULL,
    FechaNacimiento DATE NULL,
    Ciudad          VARCHAR(100) NULL,
    Genero          VARCHAR(20)  NULL,
    CreatedAt       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (IdUsuario) REFERENCES Usuarios(IdUsuario)
        ON DELETE CASCADE
);

-- Se agrega después de crear Clientes porque Vehiculos.IdCliente la referencia
-- (en MySQL una FK no puede apuntar a una tabla que todavía no existe).
-- Si el Cliente se elimina, el vehículo NO se borra: solo queda sin dueño-cliente
-- (ON DELETE SET NULL), igual que Mecanicos.IdUsuario.
ALTER TABLE Vehiculos
    ADD CONSTRAINT fk_vehiculos_cliente
    FOREIGN KEY (IdCliente) REFERENCES Clientes(IdCliente)
        ON DELETE SET NULL;

-- -------------------------------------------------------
-- 8. CÓDIGOS DE VERIFICACIÓN (confirmar correo / cambiar contraseña)
--    El código NUNCA se guarda en claro: solo su hash (password_hash).
--    Caduca a los 10 min y se bloquea tras 5 intentos fallidos.
-- -------------------------------------------------------
CREATE TABLE CodigosVerificacion (
    IdCodigo   INT AUTO_INCREMENT PRIMARY KEY,
    Correo     VARCHAR(100) NOT NULL,
    Proposito  VARCHAR(30)  NOT NULL,          -- 'verificar_correo' | 'recuperar_password'
    CodigoHash VARCHAR(255) NOT NULL,
    ExpiraEn   DATETIME NOT NULL,
    Intentos   TINYINT NOT NULL DEFAULT 0,
    Usado      TINYINT(1) NOT NULL DEFAULT 0,
    CreatedAt  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_codigos_correo (Correo, Proposito)
);

-- -------------------------------------------------------
-- 9. PROMOCIONES (catálogo gestionado por Admin / Recepción)
--    Cupos NULL = ilimitado. Solo se muestran las activas y vigentes hoy.
-- -------------------------------------------------------
CREATE TABLE Promociones (
    IdPromocion   INT AUTO_INCREMENT PRIMARY KEY,
    Titulo        VARCHAR(120) NOT NULL,
    Descripcion   TEXT NULL,
    Incluye       TEXT NULL,                    -- un ítem por línea
    Icono         VARCHAR(16) NOT NULL DEFAULT '🔧',
    PrecioRegular DECIMAL(10,2) NOT NULL,
    PrecioPromo   DECIMAL(10,2) NOT NULL,
    FechaInicio   DATE NOT NULL,
    FechaFin      DATE NOT NULL,
    Cupos         INT NULL,
    Activa        TINYINT(1) NOT NULL DEFAULT 1,
    IdCreador     INT NULL,
    CreatedAt     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_promo_precio CHECK (PrecioPromo >= 0 AND PrecioPromo <= PrecioRegular),
    CONSTRAINT chk_promo_fechas CHECK (FechaFin >= FechaInicio),
    CONSTRAINT chk_promo_cupos  CHECK (Cupos IS NULL OR Cupos >= 0),
    FOREIGN KEY (IdCreador) REFERENCES Usuarios(IdUsuario) ON DELETE SET NULL
);

-- -------------------------------------------------------
-- 10. PEDIDOS y 11. DETALLE (compra SIMULADA: no se guarda ningún dato de tarjeta)
--    El detalle guarda una copia del título y precio pagado, así el historial
--    sobrevive aunque la promoción se edite o se elimine después.
-- -------------------------------------------------------
CREATE TABLE Pedidos (
    IdPedido         INT AUTO_INCREMENT PRIMARY KEY,
    IdCliente        INT NOT NULL,
    Total            DECIMAL(10,2) NOT NULL,
    MetodoPago       VARCHAR(40) NOT NULL,
    Estado           VARCHAR(30) NOT NULL,      -- 'Pagado (simulado)' | 'Pendiente de pago'
    CodigoReferencia VARCHAR(20) NOT NULL UNIQUE,
    FechaPedido      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (IdCliente) REFERENCES Clientes(IdCliente) ON DELETE CASCADE
);

CREATE TABLE PedidoDetalles (
    IdDetalle    INT AUTO_INCREMENT PRIMARY KEY,
    IdPedido     INT NOT NULL,
    IdPromocion  INT NULL,
    TituloPromo  VARCHAR(120) NOT NULL,
    PrecioPagado DECIMAL(10,2) NOT NULL,
    IdOrden      INT NULL,                      -- la orden de trabajo (promo comprada, o orden pagada)
    Concepto     VARCHAR(20) NOT NULL DEFAULT 'promocion',  -- 'promocion' | 'orden' (pago de una orden normal)
    UNIQUE KEY uq_pedidodet_orden (IdOrden),    -- una orden se paga una sola vez
    FOREIGN KEY (IdPedido)    REFERENCES Pedidos(IdPedido)             ON DELETE CASCADE,
    FOREIGN KEY (IdPromocion) REFERENCES Promociones(IdPromocion)      ON DELETE SET NULL,
    FOREIGN KEY (IdOrden)     REFERENCES OrdenesTrabajo(IdOrden)       ON DELETE SET NULL
);

-- =========================================================
-- SEMILLA MÍNIMA: solo el usuario Admin
-- =========================================================
-- El resto de tablas (Vehiculos, Mecanicos, Repuestos, OrdenesTrabajo)
-- se llenan exclusivamente a través del CRUD de la aplicación,
-- NO con INSERT manuales aquí.
--
-- El Admin es la única excepción: sin al menos un usuario ya creado
-- nadie podría iniciar sesión para crear a los demás usuarios desde la app.
--
-- PASO 1: genera un hash real:
--   Abrimos cmd y pegamos cd C:\xampp\php luego ejecutamos:
--   php -r "echo password_hash('TU_CLAVE_AQUI', PASSWORD_DEFAULT), PHP_EOL;"
-- PASO 2: pega el resultado exacto abajo debería quedar como el ejemplo (hash de 'admin123'):
-- admin123 -> $2y$10$R7SHJ3.up23kbelOnekb2ugMydJrR/xC1m4/yfY7v8QbjqvAD4X0y

INSERT INTO Usuarios (Nombre, Correo, Password, Rol, CorreoVerificado) VALUES
('Administrador', 'fidel.chilpe04@gmail.com', '$2y$10$wi7pNbrBEo/EO.r2ZuKkUekhj70zmL3u4ZAbKhmiljHWukK1t75ga', 'Admin', 1);
