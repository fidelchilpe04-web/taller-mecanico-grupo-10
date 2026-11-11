# Taller Mecánico — Sistema Web de Gestión

Proyecto Integrador Final — Programación 4 (Aplicaciones Web)
Universidad Agraria del Ecuador · Ciencias de la Computación
**Grupo 8** · Período 2026-2027 CI

Sistema web para la gestión de un taller mecánico automotriz: control de
vehículos, órdenes de trabajo, inventario de repuestos y personal, con
autenticación real, control de acceso por roles, y una API REST consumida
con JavaScript (Fetch API).

---

## 1. Integrantes y roles

| Integrante | Rol | Responsabilidad principal |
|---|---|---|
| [Fidel Gardel Chilpe Reyes] | Líder de Base de Datos / Backend MVC | Esquema MySQL, clases Repository con PDO, estructura Model-Controller |
| [Verónica Cecilia López Plúas] | Líder de Frontend / Vistas | HTML5/CSS3, identidad visual, plantillas de vista |
| [Tatiana Arleth Balladares Coello] | Líder de Seguridad y API REST | Autenticación, CSRF, XSS, auditoría OWASP, endpoints REST |
| [Adonis Jhiret Escobar Quiñonez] | Líder de Despliegue y Documentación | Configuración de entorno, despliegue, PDF, video |

---

## 2. Tecnologías utilizadas

- **Frontend:** HTML5 semántico, CSS3 (Flexbox/Grid), JavaScript (Fetch API, DOM)
- **Backend:** PHP 8 orientado a objetos (namespaces, tipado estricto)
- **Base de datos:** MySQL, acceso vía PDO con *prepared statements*
- **Arquitectura:** MVC (Model-View-Controller) con patrón Repository
- **Servidor local:** XAMPP (Apache + MySQL + PHP)

---

## 3. Estructura del proyecto

```
proyecto/
├── public/                    ← único punto de entrada accesible por navegador
│   ├── index.php              ← front controller (enruta todas las peticiones)
│   ├── css/estilos.css
│   ├── js/javascripapp.js     ← consume la API REST con Fetch
│   └── img/
├── app/
│   ├── controllers/           ← reciben la petición, llaman al Model, entregan la vista
│   │   ├── VehiculoController.php
│   │   ├── OrdenTrabajoController.php
│   │   ├── RepuestoController.php
│   │   ├── MecanicoController.php
│   │   ├── AuthController.php
│   │   └── ClienteController.php      ← panel del Cliente + export CSV para Admin
│   ├── models/                ← entidades + clases Repository (todo el SQL vive aquí)
│   │   ├── Vehiculo.php, VehiculoRepository.php
│   │   ├── OrdenTrabajoRepository.php
│   │   ├── RepuestoRepository.php
│   │   ├── MecanicoRepository.php
│   │   ├── UsuarioRepository.php
│   │   └── ClienteRepository.php
│   ├── views/                 ← plantillas de presentación (sin lógica de negocio ni SQL)
│   │   ├── vehiculos/, ordenes/, repuestos/, mecanicos/, auth/, clientes/
│   │   └── partials/ (header, footer)
│   └── core/
│       ├── Database.php       ← conexión PDO única (singleton); lee config/.env o variables de entorno reales
│       ├── Auth.php           ← sesión, login/logout, control de rol
│       └── Csrf.php           ← generación y validación de token CSRF
├── public/api/
│   └── repuestos.php          ← API REST (GET/POST/PUT/DELETE), JSON, protegida por sesión+CSRF
│                                 (vive dentro de public/ para que funcione en hosts que solo
│                                 publican esa carpeta, ej. Railway/Render)
├── config/
│   └── .env.example           ← plantilla de credenciales de BD (copiar como .env)
├── database/
│   └── esquema.sql            ← script de creación de tablas + semilla del usuario Admin
├── docs/
│   └── auditoria_owasp.md     ← checklist de seguridad OWASP Top 10
└── README.md
```

---

## 4. Instalación local (XAMPP)

1. Copiar la carpeta `proyecto/` completa dentro de `C:\xampp\htdocs\`.
   > Se publica la carpeta `proyecto/` completa (no solo `public/`) porque
   > `Database.php`, `Auth.php` y las vistas usan rutas relativas hacia
   > `app/` y `config/.env`. En un host en la nube (ver sección 12) solo se
   > publica `public/`, y por eso la API REST vive en `public/api/`.

2. Iniciar Apache y MySQL desde el Panel de Control de XAMPP.

3. Importar la base de datos: abrir phpMyAdmin → pestaña "Importar" →
   seleccionar `database/esquema.sql`.
   > Antes de importar, generar una contraseña real para el usuario Admin
   > (ver sección 5) y reemplazar el valor de ejemplo en el `INSERT` del script.

4. Configurar la conexión: copiar `config/.env.example` como `config/.env`.
   Con la configuración por defecto de XAMPP (usuario `root`, sin contraseña),
   no hace falta cambiar nada.

5. Abrir en el navegador: `http://localhost/proyecto/public/index.php`
   Debe redirigir automáticamente a la pantalla de inicio de sesión.

---

## 5. Generar la contraseña del usuario Admin

El único usuario sembrado en la base de datos es el Admin (correo
`admin@taller.com` por defecto) — es necesario para poder iniciar sesión
por primera vez y crear al resto de usuarios desde la aplicación.

Generar un hash real de contraseña con PHP:

```
cd C:\xampp\php
php.exe -r "echo password_hash('TU_CLAVE_AQUI', PASSWORD_DEFAULT), PHP_EOL;"
```

Copiar el resultado (empieza con `$2y$10$...`) y pegarlo en
`database/esquema.sql`, reemplazando el valor del campo `Password` en el
`INSERT INTO Usuarios`, antes de importar el script.

---

## 6. Roles y permisos

El sistema diferencia 3 roles con permisos distintos (control de acceso
verificado en el servidor, en `public/index.php`, no solo ocultando botones):

| Acción | Admin | Recepción | Mecánico |
|---|:---:|:---:|:---:|
| Registrar vehículo | ✅ | ✅ | ❌ |
| Abrir orden de trabajo | ✅ | ✅ | ❌ |
| Editar / eliminar vehículo u orden | ✅ | ❌ | ❌ |
| Gestionar repuestos (crear/editar/eliminar) | ✅ | ❌ | ❌ |
| Ajustar stock de repuestos (+/−) | ✅ | ✅ | ✅ |
| Gestionar mecánicos / registrar usuarios | ✅ | ❌ | ❌ |
| Ver todas las órdenes activas | ✅ | ✅ | ❌ (solo las suyas) |
| Cambiar el estado de una orden | ✅ | ✅ | ✅ |

Un Mecánico solo ve las órdenes que tiene asignadas (vía
`OrdenTrabajoRepository::listarPorMecanico()`), gracias al vínculo opcional
`Mecanicos.IdUsuario → Usuarios.IdUsuario`.

### Rol adicional: Cliente (registro público)

Existe un cuarto rol, **Cliente**, pensado para visitantes externos (no es
personal del taller). Se diferencia de los otros tres en que:

- Se registra **sin iniciar sesión**, desde `index.php?ruta=auth/registrar-cliente`
  (enlazado también desde la pantalla de login). El rol `Cliente` se fija en
  el servidor — el formulario nunca permite elegir rol, así nadie puede
  auto-asignarse Admin.
- Tiene su **propia interfaz** (`partials/header_cliente.php`), separada del
  panel del taller: solo ve los 3 enlaces que puede usar, nunca botones que
  llevarían a una pantalla prohibida.

**Qué puede hacer un Cliente dentro de la página, además de registrarse e iniciar sesión:**

| Acción | Ruta | Detalle |
|---|---|---|
| Ver su panel / resumen | `cliente/panel` | Cuenta cuántos vehículos y solicitudes tiene, accesos rápidos. |
| Registrar un vehículo propio | `cliente/vehiculos/crear` | Placa, marca, modelo, año. Queda ligado a él (`Vehiculos.IdCliente`); el dueño/teléfono se completan automáticamente con sus propios datos. |
| Ver sus vehículos | `cliente/vehiculos` | Solo los que él mismo registró. |
| Solicitar un servicio | `cliente/ordenes/crear` | Elige uno de SUS vehículos (nunca de otro cliente — verificado en el servidor) y describe el motivo. Crea una `OrdenTrabajo` con `Estado = 'Ingresado'`, sin mecánico ni costo (eso lo define el taller al atenderla). |
| Ver sus solicitudes | `cliente/ordenes` | Estado, mecánico asignado y costo, cuando el taller los defina. |
| Cerrar sesión | `auth/logout` | — |

Todo lo demás del sistema (Vehículos/Órdenes de **otros**, Repuestos,
Mecánicos, alta de usuarios, exportaciones) le está bloqueado en
`public/index.php`, aunque intente la URL directamente: en vez de un 403 en
texto plano, ve una pantalla normal ("No tienes acceso a esta área",
`app/views/errores/403.php`) con un botón para volver a su panel.

- Los datos adicionales que deja al registrarse (teléfono, fecha de
  nacimiento, ciudad, género) se guardan en la tabla `Clientes`. El Admin
  tiene DOS exportaciones distintas desde `index.php?ruta=clientes`:
  - **CSV completo** (uso interno del taller: nombre, correo, teléfono).
  - **CSV anónimo para Power BI** (`clientes/exportar-powerbi`): sin
    nombre/correo/teléfono, solo Edad (calculada), Ciudad, Género e
    `IdCliente` como clave. Lo mismo para las solicitudes de servicio
    (`ordenes/exportar-powerbi`): tabla de "eventos" con fecha, vehículo,
    estado, costo y el mismo `IdCliente` para poder cruzarla con el export
    de Clientes en Power BI — pensado para cumplir, sin datos personales,
    lo que pide la actividad de Sistema de Información Avanzada (SIA).
- Anti-abuso básico en el registro público: honeypot (campo oculto que un
  bot llena y un humano no ve) + token CSRF + contraseña mínima de 8
  caracteres. No incluye *rate limiting* real (ver limitaciones, sección 13).

---

## 7. Base de datos

7 tablas relacionadas (script completo en `database/esquema.sql`):

- **Usuarios** — cuentas de acceso (correo, contraseña con `password_hash`, rol: Admin/Mecanico/Recepcion/Cliente).
- **Mecanicos** — personal del taller; `IdUsuario` (opcional) vincula un mecánico a su cuenta de login.
- **Vehiculos** — datos del auto y su dueño; `IdCliente` (opcional) indica si lo registró un Cliente desde su panel (autoservicio) o el taller (`NULL`).
- **Repuestos** — inventario (nombre, precio, stock).
- **OrdenesTrabajo** — entidad central: `FOREIGN KEY` hacia `Vehiculos` (`ON DELETE RESTRICT`) y `Mecanicos` (`ON DELETE SET NULL`).
- **DetallesRepuestosOrden** — repuestos usados en cada orden; `FOREIGN KEY` hacia `OrdenesTrabajo` (`ON DELETE CASCADE`) y `Repuestos` (`ON DELETE RESTRICT`).
- **Clientes** — perfil del registro público (teléfono, fecha de nacimiento, ciudad, género); `FOREIGN KEY IdUsuario → Usuarios` (`ON DELETE CASCADE`).

**JOIN principal** (pantalla de "Órdenes Activas"): une `OrdenesTrabajo` con
`Vehiculos` y `Mecanicos` para mostrar placa, marca y mecánico asignado en
una sola consulta.

**Transacción real** (`OrdenTrabajoRepository::crearConRepuestos()`): crea
una orden y descuenta stock de los repuestos usados en una sola operación
atómica — si el stock no alcanza, revierte todo con `rollBack()`.

---

## 8. API REST

Endpoints en `api/repuestos.php` (JSON, protegidos por sesión + token CSRF
en el header `X-CSRF-Token` para verbos que modifican datos):

| Método | Endpoint | Descripción | Acceso |
|---|---|---|---|
| `GET` | `api/repuestos.php` | Lista todos los repuestos | Cualquier usuario autenticado |
| `GET` | `api/repuestos.php?id=X` | Obtiene un repuesto puntual | Cualquier usuario autenticado |
| `POST` | `api/repuestos.php` | Crea un repuesto nuevo | Solo Admin |
| `PUT` | `api/repuestos.php?id=X` | Actualiza (usado para el ajuste rápido de stock +/−) | Cualquier usuario autenticado |
| `DELETE` | `api/repuestos.php?id=X` | Elimina un repuesto | Solo Admin |

Consumido desde `app/views/repuestos/listar.php` con `fetch()` en
`public/js/javascripapp.js` — los botones `+`/`−` de stock actualizan la
base de datos y la interfaz sin recargar la página.

Códigos HTTP: `200` éxito, `400` datos incompletos, `401` sin sesión, `403`
sin permiso o CSRF inválido, `404` repuesto no encontrado, `409` conflicto
de integridad referencial (repuesto en uso).

---

## 9. Seguridad implementada

Checklist completo en `docs/auditoria_owasp.md`. Resumen:

- Contraseñas con `password_hash()` / `password_verify()` (Bcrypt), nunca texto plano.
- Protección CSRF con token de sesión (`hash_equals`, a prueba de timing attacks) en todos los formularios que modifican datos.
- Prevención XSS: toda salida de datos del usuario pasa por `htmlspecialchars()`.
- 100% de las consultas SQL usan PDO con *prepared statements*.
- Cookies de sesión `httpOnly` + `SameSite=Lax`, regeneración de ID de sesión al iniciar sesión (previene fixation).
- Mensajes de error genéricos en login (no revelan si falló el correo o la contraseña).
- Errores de base de datos (violación de `FOREIGN KEY`/`UNIQUE`) atrapados y mostrados como mensaje claro, nunca como stack trace de PHP.
- `config/.env` fuera de `public/`, **nunca subido a GitHub** (ver `.gitignore`); en la nube las credenciales llegan por variables de entorno.
- Registro público de Clientes con honeypot anti-bots y rol fijado en servidor (no viaja en el formulario).

---

## 10. Video demostrativo

📺 [https://youtu.be/x_Q6fJpTgv4?si=IM2fATV5MwY_WsIG] — máx. 5 minutos, sistema funcionando en vivo:
login seguro, CRUD completo contra MySQL, JOIN, transacción, roles
diferenciados y al menos una llamada a la API REST vía Fetch.

---

## 11. Repositorio público en GitHub

El proyecto está preparado para subirse a un repositorio público:

- `.gitignore` excluye `config/.env` (credenciales reales) — solo se sube
  `config/.env.example` como plantilla.
- No hay credenciales, tokens ni datos reales de clientes en el código ni
  en `database/esquema.sql` (la fila sembrada del Admin trae un **hash**
  de contraseña, no la contraseña en texto plano).
- **Antes de hacer público el link de la app** (no solo el repo): cambiar
  la contraseña del Admin a una distinta de `admin123` — el hash de ese
  valor es público en este repositorio, así que mantenerla sería una
  cuenta de administrador con clave conocida.

```
git init
git add .
git commit -m "Proyecto final Taller Mecanico"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/TU-REPO.git
git push -u origin main
```

---

## 12. Despliegue público (Railway)

Para conseguir un link público real (necesario para que personas externas
se registren como clientes), el proyecto puede desplegarse en
[Railway](https://railway.com), que ofrece MySQL de un clic:

1. Subir el repo a GitHub (sección 11).
2. En Railway: *New Project* → *Deploy from GitHub repo*.
3. Agregar una base de datos: *Create* → *Database* → *Add MySQL*.
4. En el servicio PHP → *Variables*, enlazar las credenciales del servicio
   MySQL: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
   (ej. `DB_HOST = ${{MySQL.MYSQLHOST}}`).
5. En el servicio PHP → *Settings* → *Root Directory* = `public`.
6. Importar `database/esquema.sql` (pestaña *Data* del servicio MySQL, o
   la plantilla de phpMyAdmin de Railway) — generando antes un hash de
   contraseña real para el Admin.
7. *Settings* → *Networking* → *Generate Domain* → obtiene la URL pública
   (ej. `tuproyecto-production.up.railway.app`), lista para compartir.

---

## 13. Limitaciones conocidas / fuera de alcance

- Rate limiting o bloqueo tras múltiples intentos fallidos de login/registro: no implementado (solo el honeypot básico en el registro de Clientes).
- Log de auditoría de accesos: no implementado.
- El registro público de Clientes no envía correo de verificación; cualquier correo con formato válido es aceptado.
