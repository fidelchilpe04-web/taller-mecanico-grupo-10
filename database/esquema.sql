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

INSERT INTO Usuarios (Nombre, Correo, Password, Rol) VALUES
('Administrador', 'admin@taller.com', '$2y$10$XBjaejVDhZ3nGdUNH5A3bu/AjCwx2vZAcLzn3a7KlaOchmiKcyd6e', 'Admin');
