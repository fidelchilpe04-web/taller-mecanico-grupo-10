# Auditoría de Seguridad — OWASP Top 10 (2021)
### Taller Mecánico — Grupo 10 · Rol: Seguridad y API REST

Checklist de las 10 categorías de OWASP aplicadas (o descartadas con motivo)
en este proyecto. Pensado para pegarse directamente en la sección de
seguridad del PDF de entrega.

| # | Categoría OWASP | Estado | Cómo se cubre en el proyecto |
|---|---|---|---|
| A01 | Broken Access Control | ✅ Cubierto | `Auth::requerirLogin()` protege todas las rutas salvo `auth/login` y `auth/registrar-cliente` (únicas públicas). Niveles de permiso en `index.php`: (1) **Solo Admin** — gestión de Mecánicos, alta de usuarios, editar/eliminar Vehículos y Órdenes, todo Repuestos, ver/exportar Clientes; (2) **Admin o Recepción** — crear Vehículos y abrir Órdenes nuevas; (3) **Cualquier usuario autenticado** (Admin/Mecanico/Recepcion) — listar y cambiar estado de sus órdenes; (4) **Cliente** — bloqueado de TODO lo anterior, solo puede ver su propio panel (`cliente/panel`) y cerrar sesión, aunque intente la URL directamente (403). Un Mecánico solo ve sus propias órdenes asignadas (`OrdenTrabajoRepository::listarPorMecanico()`). Las vistas ocultan botones según el rol real (`Auth::usuario()['rol']`), y la API REST de Repuestos aplica la misma regla en el servidor, no solo en la interfaz. |
| A02 | Cryptographic Failures | ✅ Cubierto | Contraseñas nunca en texto plano: `password_hash()` (Bcrypt, `PASSWORD_DEFAULT`) al registrar, `password_verify()` al iniciar sesión. Cookies de sesión con `httponly` y `samesite=Lax`. |
| A03 | Injection (SQL) | ✅ Cubierto | 100% de las consultas usan PDO con *prepared statements* (parámetros nombrados), nunca concatenación de strings. Patrón Repository centraliza todo el SQL. |
| A04 | Insecure Design | ✅ Cubierto | Arquitectura MVC con capas separadas; mensajes de error de login genéricos ("Correo o contraseña incorrectos") para no filtrar qué campo falló (evita enumeración de usuarios). |
| A05 | Security Misconfiguration | ✅ Cubierto | `Database.php` no expone detalles del error de conexión al usuario (`error_log` + mensaje genérico). Los Controllers atrapan `PDOException` en las operaciones que pueden violar una restricción de la BD (`ON DELETE RESTRICT`, `UNIQUE`) y devuelven un mensaje claro en vez de un stack trace de PHP. `config/.env` fuera de `public/` y excluido del repositorio. |
| A06 | Vulnerable and Outdated Components | ⚪ N/A | Proyecto sin dependencias de terceros (PHP puro, sin Composer/npm), por lo que no aplica gestión de versiones de librerías. |
| A07 | Identification and Authentication Failures | ✅ Cubierto | Autenticación real contra la BD (no simulada). `session_regenerate_id(true)` al iniciar sesión (evita *session fixation*). Contraseña mínima de 8 caracteres al registrar. |
| A08 | Software and Data Integrity Failures | ✅ Cubierto | Protección CSRF (token de 32 bytes, `hash_equals` para comparación en tiempo constante) en todos los formularios que modifican datos y en la API REST (header `X-CSRF-Token`). |
| A09 | Security Logging and Monitoring Failures | ⚪ Parcial | Errores de conexión a BD se registran con `error_log()`. No se implementó un log de intentos de login fallidos (fuera del alcance de 3 semanas). |
| A10 | Server-Side Request Forgery (SSRF) | ⚪ N/A | El sistema no realiza peticiones HTTP salientes a URLs provistas por el usuario. |

## Detalle de las medidas implementadas

**Autenticación (`app/core/Auth.php`, `AuthController.php`)**
- Login real contra `Usuarios` (tabla ya sembrada con el Admin).
- `password_verify()` compara el hash guardado, nunca la contraseña en claro.
- Alta de usuarios (`auth/registrar`, solo Admin) usa `password_hash()` con `PASSWORD_DEFAULT`.
- Cierre de sesión (`auth/logout`) destruye la sesión y limpia la cookie.

**CSRF (`app/core/Csrf.php`)**
- Token de 32 bytes aleatorios (`random_bytes`), uno por sesión.
- Se regenera tras el login (para no arrastrar el token de una sesión anónima).
- Validado con `hash_equals()` (evita *timing attacks*).
- Aplicado en los formularios HTML (`crear`, `editar`, `eliminar` de las 4 entidades) y en la API REST vía header `X-CSRF-Token`.

**XSS**
- Todas las vistas ya escapaban la salida con `htmlspecialchars()` (trabajo de Frontend/Vistas); se mantuvo ese estándar en las vistas nuevas (`auth/login.php`, `auth/registrar.php`).

**API REST (`public/api/repuestos.php`)**
- Requiere sesión iniciada (401 si no hay sesión).
- Exige CSRF válido en POST/PUT/DELETE (403 si falta o es inválido).
- Nunca contiene SQL: delega todo a `RepuestoRepository` (PDO).

**Minimización de datos en exportaciones (`clientes/exportar-powerbi`, `ordenes/exportar-powerbi`)**
- Las exportaciones pensadas para análisis externo (Power BI) NUNCA incluyen
  nombre, correo, teléfono ni la fecha de nacimiento exacta — solo Edad
  calculada, Ciudad, Género y un `IdCliente` numérico como clave de cruce
  entre tablas. El CSV con datos de contacto completos (`clientes/exportar`)
  queda aparte, solo-Admin, para uso interno del taller.

**Registro público de Clientes (`AuthController::registrarCliente`)**
- El rol se fija a `'Cliente'` en el servidor; el formulario nunca envía
  ni permite elegir un rol, así que nadie puede auto-registrarse como
  Admin/Mecanico/Recepcion por esta vía.
- Honeypot (`sitio_web`, campo oculto vía CSS) rechaza con 400 cualquier
  envío que lo llene — mitigación básica contra bots de registro masivo,
  no un *rate limiting* real.
- Alta transaccional (`Usuarios` + `Clientes` en una sola transacción con
  `rollBack()` si falla) para no dejar una cuenta de login sin su perfil.
- Mismas reglas que el resto: CSRF, `password_hash()`, verificación de
  correo duplicado, contraseña mínima de 8 caracteres.

## Actualización — límite de intentos, auditoría y exportaciones

- **A07 (fallos de autenticación):** el login se bloquea 15 min tras 5 fallos por correo (20 por IP) y el registro público se limita a 5 por IP/hora (`LimiteIntentos`). Un cliente desactivado no puede entrar y pierde su sesión abierta.
- **A09 (registro y monitoreo):** tabla `Auditoria` con inicios de sesión (ok/fallidos/bloqueados), cambios de contraseña/correo, ventas, inventario y clientes; solo el Admin la consulta. No se guardan contraseñas ni datos de pago.
- **A03 (inyección):** los CSV neutralizan celdas que empiezan con `= + - @` (inyección de fórmulas). Todas las consultas nuevas usan PDO con parámetros; los únicos fragmentos dinámicos de SQL pasan por listas blancas.
- **A01 (control de acceso):** la factura solo la ve el cliente dueño o el personal; Dashboard y Auditoría son solo Admin; Ventas, Clientes y Categorías, Admin y Recepción.
