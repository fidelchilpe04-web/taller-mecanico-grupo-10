# Taller Mecánico — Sistema Web de Gestión

Proyecto Integrador Final — Programación 4 (Aplicaciones Web)
Universidad Agraria del Ecuador · Ciencias de la Computación
**Grupo 10** · Período 2026-2027 CI

Sistema web para la gestión de un taller mecánico automotriz: control de
vehículos, órdenes de trabajo, inventario de repuestos y personal, con
autenticación real, control de acceso por roles, y una API REST consumida
con JavaScript (Fetch API).

---

## 1. Integrantes y roles

| Integrante | Rol | Responsabilidad principal |
|---|---|---|
| Fidel Gardel Chilpe Reyes | Líder de Base de Datos / Backend MVC | Esquema MySQL, clases Repository con PDO, estructura Model-Controller |
| Verónica Cecilia López Plúas | Líder de Frontend / Vistas | HTML5/CSS3, identidad visual, plantillas de vista |
| Tatiana Arleth Balladares Coello | Líder de Seguridad y API REST | Autenticación, CSRF, XSS, auditoría OWASP, endpoints REST |
| Adonis Jhiret Escobar Quiñonez | Líder de Despliegue y Documentación | Configuración de entorno, despliegue, PDF, video |
| Carlos Bryan Chávez Franco | Líder de Pruebas y Control de Calidad (QA) | Casos de prueba por rol, verificación del registro público de clientes y de las exportaciones CSV, evidencias de funcionamiento |

---

## 2. Tecnologías utilizadas

- **Frontend:** HTML5 semántico, CSS3 (Flexbox/Grid), JavaScript (Fetch API, DOM)
- **Backend:** PHP 8 orientado a objetos (namespaces, tipado estricto)
- **Base de datos:** MySQL, acceso vía PDO con *prepared statements*
- **Arquitectura:** MVC (Model-View-Controller) con patrón Repository
- **Servidor local:** XAMPP (Apache + MySQL + PHP)
- **Despliegue en la nube:** Docker (`Dockerfile`) + Railway, código en GitHub
- **Exportación de datos:** CSV anonimizados para análisis en Power BI

---

## 3. Estructura del proyecto

```
proyecto/
├── public/                    ← único punto de entrada accesible por navegador
│   ├── index.php              ← front controller (enruta todas las peticiones)
│   ├── css/estilos.css
│   ├── js/javascripapp.js     ← consume la API REST con Fetch
│   ├── js/mostrar-password.js ← botón "ojo" para ver/ocultar la contraseña
│   ├── api/repuestos.php      ← API REST (GET/POST/PUT/DELETE), JSON, protegida por sesión+CSRF
│   └── img/
├── app/
│   ├── controllers/           ← reciben la petición, llaman al Model, entregan la vista
│   │   ├── VehiculoController.php
│   │   ├── OrdenTrabajoController.php
│   │   ├── RepuestoController.php
│   │   ├── MecanicoController.php
│   │   ├── AuthController.php
│   │   ├── ClienteController.php      ← panel del Cliente + export CSV para Admin
│   │   ├── CatalogoController.php     ← catálogo, carrito y compra simulada (Cliente)
│   │   ├── PromocionController.php    ← CRUD de promociones (Admin / Recepción)
│   │   ├── ProveedorController.php    ← proveedores / distribuidores (Admin / Recepción)
│   │   ├── OrdenCompraController.php  ← pedidos a proveedores y recepción de mercadería (Admin / Recepción)
│   │   ├── CategoriaController.php    ← CRUD de categorías (repuestos y promociones)
│   │   ├── VentaController.php        ← módulo de ventas: filtros, total del día, cobrar, anular, CSV
│   │   ├── FacturaController.php      ← factura imprimible (IVA 15 %) y envío por correo
│   │   ├── DashboardController.php    ← panel del Admin
│   │   ├── AuditoriaController.php    ← registro de auditoría (Admin)
│   │   └── VerificacionController.php ← verificar correo y cambiar contraseña con código
│   ├── models/                ← entidades + clases Repository (todo el SQL vive aquí)
│   │   ├── Vehiculo.php, VehiculoRepository.php
│   │   ├── OrdenTrabajoRepository.php
│   │   ├── RepuestoRepository.php, InventarioRepository.php  ← inventario por movimientos
│   │   ├── ProveedorRepository.php, OrdenCompraRepository.php
│   │   ├── MecanicoRepository.php
│   │   ├── UsuarioRepository.php
│   │   ├── ClienteRepository.php
│   │   ├── PromocionRepository.php, PedidoRepository.php
│   │   ├── CodigoVerificacionRepository.php
│   │   └── VerificacionService.php   ← genera el código y lo envía por correo
│   ├── views/                 ← plantillas de presentación (sin lógica de negocio ni SQL)
│   │   ├── vehiculos/, ordenes/, repuestos/, mecanicos/, auth/, clientes/
│   │   ├── errores/403.php    ← pantalla "No tienes acceso a esta área"
│   │   └── partials/ (header, footer y sus versiones *_cliente para el rol Cliente)
│   └── core/
│       ├── Database.php       ← conexión PDO única (singleton); lee config/.env o variables de entorno reales
│       ├── Auth.php           ← sesión, login/logout, control de rol
│       ├── Csrf.php           ← generación y validación de token CSRF
│       ├── Config.php         ← lectura de config/.env y variables de entorno
│       ├── PagoSimulado.php   ← validación de formato del pago simulado (tarjeta / transferencia / taller)
│       ├── Auditoria.php, LimiteIntentos.php ← registro de auditoría y límite de intentos de login / registro
│       ├── Validador.php, Csv.php ← cédula ecuatoriana (módulo 10) y exportación CSV segura
│       └── Mailer.php         ← envío de correo (log / SMTP / Brevo)
├── config/
│   └── .env.example           ← plantilla de credenciales de BD (copiar como .env)
├── database/
│   ├── esquema.sql            ← creación completa de tablas + semilla del usuario Admin (instalaciones nuevas)
├── docs/
│   └── auditoria_owasp.md     ← checklist de seguridad OWASP Top 10
├── Dockerfile                 ← cómo construir y ejecutar el proyecto en Railway (PHP 8.2 + pdo_mysql)
├── .gitignore                 ← excluye config/.env (credenciales reales)
└── README.md
```

---

## 4. Instalación local (XAMPP)

1. Copiar la carpeta `proyecto/` completa dentro de `C:\xampp\htdocs\`.
   > Se copia la carpeta `proyecto/` completa (no solo `public/`) porque
   > `Database.php`, `Auth.php` y las vistas usan rutas relativas hacia
   > `app/` y `config/.env`. En la nube (ver sección 12) el `Dockerfile` también
   > copia el proyecto completo y solo expone `public/` al navegador.

2. Iniciar Apache y MySQL desde el Panel de Control de XAMPP.

3. Importar la base de datos: abrir phpMyAdmin → pestaña "Importar" →
   seleccionar `database/esquema.sql`.
   > **Si ya tenías la base creada, NO reimportes `esquema.sql`.** Ejecuta en su lugar, una sola vez y desde la
   > pestaña SQL de phpMyAdmin, las migraciones que te falten, **en orden**: `database/migracion_001_inventario.sql` y luego
   > `database/migracion_002_ventas_clientes_seguridad.sql` (crean las tablas nuevas y conservan los datos: el stock que ya
   > tenían los repuestos pasa a ser su movimiento «Inicial», y las ventas ya pagadas se consideran cobradas el día del pedido).
   > Antes de importar en un servidor público, generar una contraseña real para el usuario Admin
   > (ver sección 5) y reemplazar el valor de ejemplo en el `INSERT` del script.

4. Configurar la conexión: copiar `config/.env.example` como `config/.env`.
   Con la configuración por defecto de XAMPP (usuario `root`, sin contraseña),
   no hace falta cambiar nada.

   > Por defecto `MAIL_DRIVER=log`: los códigos de verificación **no se envían**, se guardan en
   > `storage/correos.log`. Para correos reales ver la sección 6.2.

5. Abrir en el navegador: `http://localhost/proyecto/public/index.php`
   Debe redirigir automáticamente a la pantalla de inicio de sesión.

---

## 5. Generar la contraseña del usuario Admin

El único usuario sembrado en la base de datos es el Admin (correo
`admin@taller.com`; la clave de ejemplo del script es `admin123`, **cámbiala**) — es necesario para poder iniciar sesión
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

El sistema diferencia 3 roles de personal del taller con permisos distintos
(más el rol público Cliente, descrito después de esta tabla). El control de
acceso se verifica en el servidor, en `public/index.php`, no solo ocultando botones:

| Acción | Admin | Recepción | Mecánico |
|---|:---:|:---:|:---:|
| Registrar vehículo | ✅ | ✅ | ❌ |
| Abrir orden de trabajo | ✅ | ✅ | ❌ |
| Editar / eliminar vehículo u orden | ✅ | ❌ | ❌ |
| Registrar y editar repuestos (nombre, precio, stock inicial) | ✅ | ✅ | ❌ |
| Eliminar repuestos | ✅ | ❌ | ❌ |
| Gestionar proveedores y pedidos de compra; **recibir** mercadería (suma stock) | ✅ | ✅ | ❌ |
| Ver el historial de movimientos de un repuesto | ✅ | ✅ | ❌ |
| Ajuste manual de stock (merma, conteo físico) con motivo | ✅ | ❌ | ❌ |
| Gestionar mecánicos / registrar usuarios | ✅ | ❌ | ❌ |
| Ver todas las órdenes activas | ✅ | ✅ | ❌ (solo las suyas) |
| Cambiar el estado de una orden | ✅ | ✅ | ✅ |
| Ver, buscar, registrar, editar y desactivar clientes | ✅ | ✅ | ❌ |
| Exportar CSV de clientes (completo y anónimo) | ✅ | ❌ | ❌ |
| Módulo de Ventas: ver, cobrar pedidos pendientes, anular con motivo, exportar CSV | ✅ | ✅ | ❌ |
| Ver / imprimir / reenviar la factura de una venta | ✅ | ✅ | ❌ |
| Categorías: crear, editar, activar/desactivar | ✅ | ✅ | ❌ |
| Categorías: eliminar | ✅ | ❌ | ❌ |
| Exportar CSV de repuestos | ✅ | ✅ | ❌ |
| Dashboard y registro de auditoría | ✅ | ❌ | ❌ |
| Ver / crear / editar / pausar promociones del catálogo | ✅ | ✅ | ❌ |
| Eliminar promociones | ✅ | ❌ | ❌ |
| Cambiar su contraseña olvidada con código por correo | ✅ | ✅ | ✅ |
| Cambiar su contraseña desde su cuenta (con la actual, sin salir de la sesión) | ✅ | ✅ | ✅ |
| Cambiar su correo (contraseña actual + código al correo nuevo) | ✅ | ✅ | ✅ |
| Confirmar su correo más tarde desde el menú de cuenta | ✅ | ✅ | ✅ |

Un Mecánico solo ve las órdenes que tiene asignadas (vía
`OrdenTrabajoRepository::listarPorMecanico()`), gracias al vínculo opcional
`Mecanicos.IdUsuario → Usuarios.IdUsuario`. Al registrar un mecánico, el Admin elige
«¿Tiene cuenta? Sí» y escribe el **correo** de la cuenta: el sistema comprueba que exista,
que sea de rol Mecánico y que no esté vinculada a otro mecánico (nadie necesita ver IDs ni abrir la base de datos).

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
| Confirmar su correo | `auth/verificar-correo` | Tras registrarse recibe un código de 6 dígitos; hasta ingresarlo no puede iniciar sesión. |
| Ver el catálogo de promociones | `cliente/catalogo` | Solo las promociones activas, vigentes hoy y con cupos. |
| Usar el carrito | `cliente/carrito` | Agregar / quitar promociones (una unidad por promoción). El carrito se **guarda en la base de datos** (`CarritoItems`): sobrevive al cerrar sesión. Solo guarda ids; los precios se leen siempre de la BD. |
| Ver / imprimir su factura | `factura` | De cada compra pagada: número, sus datos, IVA 15 % y total. También le llega por correo. |
| Comprar (simulado) | `cliente/checkout` | Elige uno de SUS vehículos y un método de pago. **No se cobra nada:** el pago es simulado (ver 6.6). Genera un pedido y una Orden de Trabajo por promoción, que el taller ve en «Órdenes Activas». |
| Ver sus compras | `cliente/pedidos` | Historial y detalle de cada pedido, con el estado del servicio. |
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
- Anti-abuso en el registro público: honeypot (campo oculto que un
  bot llena y un humano no ve) + token CSRF + contraseña mínima de 8
  caracteres + máximo 5 registros por IP cada hora (ver 6.9). Al registrarse se piden **apellidos y cédula**
  (validada con el algoritmo módulo 10 de la cédula ecuatoriana y única por cliente).

---

## 6.1 Catálogo de promociones, carrito y compra simulada

**Administración (Admin y Recepción)** — menú lateral «🏷️ Promociones» (`index.php?ruta=promociones`).
Cada promoción tiene título, descripción, lista «qué incluye» (un ítem por línea), ícono, precio regular y
promocional, rango de fechas (por defecto «solo hoy»), cupos opcionales y un interruptor publicada/pausada.
Recepción puede crear, editar y pausar (es quien arma las promos del día); **eliminar** es solo del Admin,
como el resto de borrados del sistema. Al eliminar, el historial de compras se conserva porque cada pedido
guarda una copia del título y el precio pagado.

Ejemplo del enunciado: *«Promo del día: Revisión ABC de tu vehículo — incluye cambio de aceite y líquido
de frenos»*. Se puede crear desde el menú «🏷️ Promociones» con esos datos.

**Reglas del flujo de compra**

- Una promoción es visible solo si está activa, hoy cae dentro de sus fechas y le quedan cupos.
- Al confirmar, en **una transacción**: se re-validan las promociones contra la BD (con `SELECT ... FOR UPDATE`,
  para que dos compras simultáneas no se lleven el mismo último cupo), se descuentan cupos, se crea el `Pedido`
  y se abre una `OrdenTrabajo` por promoción en estado `Ingresado` para el vehículo elegido.
- Método «Pago en el taller» deja el pedido como `Pendiente de pago` y abre la orden imprimible; tarjeta y transferencia quedan como `Pagado (simulado)` (detalle en 6.6).
- Un cliente solo puede comprar para sus propios vehículos y ver sus propios pedidos (verificado en el servidor).

---

## 6.2 Confirmación de correo y cambio de contraseña (código por correo)

Mismo mecanismo para los 4 roles (`VerificacionController` + `CodigoVerificacionRepository`):

| Flujo | Ruta | Qué pasa |
|---|---|---|
| Registro de Cliente | `auth/registrar-cliente` → `auth/verificar-correo` | La cuenta nace **sin verificar** y no abre sesión. Se envía un código de 6 dígitos; al ingresarlo queda verificada e inicia sesión. |
| Login con correo sin verificar | `auth/login` | Si la contraseña es correcta pero el correo no está confirmado, se manda a ingresar el código (no se abre sesión). |
| Olvidé mi contraseña | `auth/olvide-password` → `auth/restablecer-password` | Se pide el correo, llega un código y, con el código, se elige una contraseña **nueva** (la actual no se puede «recuperar»: está hasheada). |
| Reenviar código | `auth/reenviar-codigo` | Para ambos flujos. |

Medidas de seguridad: el código se guarda **hasheado** (nunca en claro); vence a los **10 minutos**; se bloquea tras
**5 intentos** fallidos; solo el último código emitido sirve; máximo **1 envío por minuto y 5 por hora** por correo;
la pantalla de «olvidé mi contraseña» responde igual exista o no el correo (no revela qué correos están registrados);
al cambiar la contraseña con éxito el correo también queda verificado. Las cuentas de personal que crea el Admin
nacen verificadas (el Admin escribió el correo); aun así pueden cambiar su contraseña con código. Un registro de Cliente
que nunca se confirmó no bloquea el correo: su dueño real puede volver a registrarse.

**Configuración del correo** (`config/.env`, ver `config/.env.example`):

| `MAIL_DRIVER` | Uso |
|---|---|
| `log` (por defecto) | No envía nada: escribe el correo en `storage/correos.log`. Para desarrollo en XAMPP — el código se copia de ahí. |
| `smtp` | SMTP real (`MAIL_HOST`, `MAIL_PORT`, `MAIL_SECURE`, `MAIL_USER`, `MAIL_PASS`, `MAIL_FROM`). Con Gmail hay que usar una «contraseña de aplicación». |
| `brevo` | API HTTPS de [Brevo](https://www.brevo.com) (`BREVO_API_KEY`, `MAIL_FROM` = remitente verificado). **Es el modo para Railway**: sus planes Free/Trial/Hobby bloquean el SMTP saliente (solo Pro lo permite). |

El envío SMTP está implementado en `app/core/Mailer.php` sin dependencias (no hace falta Composer).

---

## 6.3 Modo mantenimiento

Para cerrar el sitio al público mientras se agregan y prueban funciones nuevas: variable de entorno
`MAINTENANCE_MODE=true` (Railway → servicio de la app → *Variables*; en XAMPP, `config/.env`). Opcional:
`MAINTENANCE_MESSAGE` con el texto que verán los usuarios. Para reabrir: `false` o borrar la variable.

- **Solo el Admin** puede iniciar sesión y usar el sistema. Cliente, Recepción y Mecánico (incluso con la sesión
  ya abierta) ven la pantalla «Sitio en mantenimiento» (HTTP 503), y la API REST también responde 503.
- **Bloquea todo por defecto:** la compuerta (`Mantenimiento::bloqueaA()` en `public/index.php`) cierra cualquier
  ruta que no esté en `Mantenimiento::RUTAS_ABIERTAS` (login, logout y cambio de contraseña con código). Por eso
  el catálogo público / pantalla de inicio y cualquier ruta nueva quedan protegidos automáticamente. Solo si una
  ruta nueva debe seguir abierta durante un mantenimiento hay que agregarla a esa lista.
- El Admin ve un aviso fijo «Modo mantenimiento activo» en el panel. En un layout nuevo (p. ej. el catálogo
  público) se muestra con `<?php \App\Core\Mantenimiento::mostrarAvisoAdmin(); ?>`.
- Se usa una variable de entorno (y no la BD) a propósito: sobrevive a los despliegues y funciona aunque la
  base esté en plena migración. En Railway, cambiar una variable redespliega la app (~1 minuto).

---

## 6.4 Repuestos por orden y pago de órdenes (fuera de promociones)

**Repuestos usados en una orden** (tabla `DetallesRepuestosOrden`, pantalla `ordenes/repuestos`, botón «Repuestos»
en la lista de órdenes):

- **Admin y Recepción** agregan y quitan repuestos (ellos reciben los paquetes de los distribuidores y llevan el
  inventario). El **Mecánico** solo los ve, y solo en las órdenes que tiene asignadas. El Cliente no entra aquí.
- Cada alta/baja es una **transacción**: agregar guarda la línea con el precio de ese momento y registra un movimiento
  de **Consumo** (resta stock); quitar borra la línea y registra una **Devolución** (suma). El repuesto se bloquea
  (`FOR UPDATE`) para que dos personas no se lleven el mismo último repuesto.
- No se pueden cambiar los repuestos de una orden **Entregada** ni de una que el cliente **ya pagó**.
- En una orden que nació de una **promoción** los repuestos se registran (el inventario baja) pero no se cobran aparte.

**Pago simulado de una orden normal** (`cliente/orden`, desde «Mis solicitudes» → «Ver detalle»):

- Total = **mano de obra** (el campo «Mano de obra / costo estimado» de la orden) + **repuestos usados**. El monto se
  calcula en el servidor con datos de la BD.
- El pago se habilita cuando la orden está **Reparado** (ya no cambian los repuestos) o Entregado. Antes de eso el
  cliente ve el desglose y un aviso. Si la orden no tiene mano de obra definida, aparece «Por cotizar».
- Métodos: Tarjeta (simulado) y Transferencia (simulado), con el mismo formulario de la sección 6.6 (datos de prueba, solo se valida el formato).
- Reutiliza `Pedidos` / `PedidoDetalles` (`Concepto = 'orden'`), así el pago aparece en «Mis compras». Una orden se
  paga una sola vez (índice único `uq_pedidodet_orden`).

---

## 6.5 Inventario por movimientos, proveedores y compras

El stock **ya no es un número que se edita**: es la suma de los movimientos del repuesto (tabla `MovimientosInventario`).
Así siempre se sabe quién, cuándo y por qué cambió. Se eliminaron los botones +/−.

| Tipo de movimiento | Cuándo se crea | Signo |
|---|---|---|
| `Inicial` | Al registrar un repuesto con stock inicial (o al migrar el stock que ya existía) | + |
| `Compra` | Al **recibir** una orden de compra a un proveedor | + |
| `Consumo` | Al agregar el repuesto a una orden de trabajo | − |
| `Devolucion` | Al quitarlo de la orden | + |
| `Ajuste` | Solo Admin, con motivo obligatorio (pantalla «Movimientos»); nunca deja el stock negativo | ± |

**Flujo de compra a un distribuidor** (menú «🚚 Compras», Admin **y Recepción**, para que si el Admin no está,
Recepción pueda recibir el pedido):

1. Registrar el **proveedor** (`proveedores`).
2. Crear la **orden de compra** (`compras/crear`): proveedor, repuestos y cantidades pedidas. Queda `Pendiente`; el stock no cambia todavía.
3. Cuando llega la mercadería, **Recibir** (`compras/ver`): se escribe la cantidad realmente recibida de cada línea
   (puede ser menos; se puede recibir en partes). Cada recepción crea movimientos `Compra` dentro de una transacción.
   Al completarse todo la orden pasa a `Recibida`; también se puede `Cancelar` mientras esté pendiente.

Tablas nuevas: `Proveedores`, `OrdenesCompra`, `OrdenCompraDetalle`, `MovimientosInventario` (y la columna `Pedidos.Comprobante`). Para una base existente están en `database/migracion_001_inventario.sql`.

## 6.6 Pago simulado y orden para pagar en el taller

El cliente puede escribir **datos de prueba** (inventados) para que el pago se parezca a uno real; **no hay cobro ni verificación
bancaria y los datos no se guardan**. `PagoSimulado::validar()` solo revisa el formato:

- **Tarjeta:** titular, número (13–19 dígitos), vencimiento `MM/AA` no vencido y CVV de 3–4 dígitos. Solo se conserva que se pagó con tarjeta.
- **Transferencia:** banco, titular de la cuenta y número de comprobante (6–12 dígitos). El comprobante sí se guarda (`Pedidos.Comprobante`) como referencia; la cuenta destino mostrada es ficticia.
- **Pago en el taller:** no pide datos; al confirmar se abre una **ventana con la orden de pago** (referencia, cliente, servicios y total)
  con botón **Imprimir** (la impresión muestra solo el ticket). El pedido queda `Pendiente de pago` y el cliente va al taller a pagar.
  Se puede reabrir desde «Mis compras».
- **Cancelar un pedido:** mientras esté `Pendiente de pago` el cliente puede cancelarlo (se devuelven los cupos de la promoción y se retira la
  orden si el taller aún no empezó; si ya trabajó en ella, no se permite).

---

## 6.7 Clientes: cédula, búsqueda y desactivación

Menú «👥 Clientes» (Admin y Recepción). Cada cliente tiene nombres, **apellidos** y **cédula** (10 dígitos, validada y única).

- **Búsqueda** por nombre, apellido, cédula, correo o teléfono, y filtro de activos / inactivos.
- **Registrar** (`clientes/crear`): para el cliente que llega al taller; se le asigna una contraseña temporal y la cuenta nace con el correo verificado.
- **Editar** (`clientes/editar`): datos personales. El correo lo cambia el propio cliente desde su cuenta.
- **Desactivar / reactivar** (`clientes/estado`) en vez de borrar: un cliente desactivado no puede iniciar sesión (y si ya tenía una sesión abierta, se le cierra en su siguiente clic), pero sus vehículos, compras y facturas se conservan.
- Los clientes que ya existían antes de esta versión quedan con la cédula vacía («sin registrar»): se completa con «Editar».
- CSV completo (Admin) con apellido, cédula y estado; el CSV anónimo para Power BI sigue sin datos personales.

## 6.8 Categorías

Menú «🗂️ Categorías» (Admin y Recepción; eliminar solo Admin). Una categoría se puede usar en **repuestos**, en **promociones** o en ambos
(«Ámbito»). Los repuestos se pueden buscar y filtrar por categoría; en el catálogo cada promoción muestra la suya.
Una categoría desactivada deja de ofrecerse en los formularios; si se elimina, lo que la usaba queda «sin categoría».
Vienen sembradas: General, Mantenimiento, Frenos, Motor, Lubricantes, Suspensión y Eléctrico.

## 6.9 Ventas, factura y dashboard

**Ventas** (menú «💵 Ventas», Admin y Recepción). Una venta es un pedido del catálogo o el pago de una orden.
- Arriba: **cobrado hoy** (por fecha de pago), **pendiente de cobro** y anuladas hoy. Filtros por fechas, estado y texto (referencia, cliente, cédula, correo).
- **Detalle** de cada venta (cliente, método, comprobante, líneas, estado del servicio).
- **Cambio de estado:** los pedidos «Pendiente de pago» (pago en el taller) se cobran con «Registrar pago recibido», que además emite la factura.
- **Anulación** con motivo obligatorio: devuelve los cupos, retira las órdenes que el taller aún no empezó (las que ya tenían trabajo se conservan y se avisa) y deja constancia de quién anuló y cuándo. El dinero ya cobrado se devuelve aparte, en el mostrador.
- Estados: `Pagado (simulado)`, `Pendiente de pago`, `Cancelado` (lo cancela el cliente antes de pagar) y `Anulado` (lo anula el taller).
- **CSV de ventas** con los mismos filtros.

**Factura.** Se emite sola cuando un pedido queda pagado (`FacturaService`): número `001-001-000000001`, datos del cliente (copia de ese momento),
líneas y total. **Los precios del taller ya incluyen el IVA del 15 %**, así que la factura desglosa `Subtotal = Total / 1,15` e `IVA = Total − Subtotal`
(ej.: $59,90 → subtotal $52,09 + IVA $7,81). Se puede imprimir (el menú se oculta al imprimir) y se envía por correo al cliente
(el cliente o el personal pueden reenviarla; máximo una vez por minuto). Si la venta se anula, la factura se marca «ANULADA».
Es un documento de práctica académica, no un comprobante electrónico autorizado por el SRI.

**Dashboard** (solo Admin): ventas del día y del mes, ventas de los últimos 7 días, órdenes de trabajo por estado, pedidos por estado y repuestos con stock bajo (5 unidades o menos).

**CSV disponibles:** clientes (completo y anónimo), solicitudes de servicio (Power BI), **ventas** y **repuestos**. Todos salen con UTF-8 (tildes bien en Excel)
y las celdas que empiezan con `= + - @` se neutralizan para evitar fórmulas maliciosas al abrirlos.

## 6.10 Seguridad: límite de intentos y auditoría

- **Login:** 5 contraseñas incorrectas seguidas con el mismo correo bloquean ese correo durante 15 minutos (aunque después escriba la clave correcta); además, una misma IP no puede acumular más de 20 fallos en 15 minutos. Un ingreso correcto reinicia el contador. Se avisa «te quedan N intentos» cuando faltan 2 o menos.
- **Registro de clientes:** máximo 5 registros por IP por hora.
- Los intentos se guardan en `IntentosAcceso` (se limpian solos pasado un día). Detrás de Railway la IP se toma de `X-Forwarded-For`; sirve para limitar abusos, no como prueba fuerte de identidad.
- **Auditoría** (menú «🛡️ Auditoría», solo Admin, tabla `Auditoria`): inicios de sesión correctos, fallidos y bloqueados, cierres de sesión, registros, cambios de contraseña y de correo, altas/ediciones/desactivaciones de clientes, cobros, anulaciones y facturas, recepciones de compras, ajustes de inventario, categorías y altas de usuarios. Con filtros por acción, texto y fechas. Nunca se guardan contraseñas ni datos de pago.
- La hora de la sesión de MySQL se ajusta a la zona de la app (`APP_TIMEZONE`, Ecuador por defecto) para que «las ventas de hoy» no cambien de día a las 19:00 en un servidor en UTC.

---

## 7. Base de datos

20 tablas relacionadas (script completo en `database/esquema.sql`):

- **Usuarios** — cuentas de acceso (correo, contraseña con `password_hash`, rol: Admin/Mecanico/Recepcion/Cliente).
- **Mecanicos** — personal del taller; `IdUsuario` (opcional) vincula un mecánico a su cuenta de login.
- **Vehiculos** — datos del auto y su dueño; `IdCliente` (opcional) indica si lo registró un Cliente desde su panel (autoservicio) o el taller (`NULL`).
- **Repuestos** — catálogo de repuestos (nombre, precio). El stock se calcula con `MovimientosInventario`.
- **MovimientosInventario** — cada entrada/salida de stock con tipo, cantidad, motivo, usuario y (si aplica) la orden de trabajo o de compra.
- **Proveedores**, **OrdenesCompra** y **OrdenCompraDetalle** — distribuidores y pedidos de reposición (sección 6.5).
- **OrdenesTrabajo** — entidad central: `FOREIGN KEY` hacia `Vehiculos` (`ON DELETE RESTRICT`) y `Mecanicos` (`ON DELETE SET NULL`).
- **DetallesRepuestosOrden** — repuestos usados en cada orden (ahora se llena desde la pantalla «Repuestos» de cada orden); `FOREIGN KEY` hacia `OrdenesTrabajo` (`ON DELETE CASCADE`) y `Repuestos` (`ON DELETE RESTRICT`).
- **Clientes** — perfil del registro público (apellido, cédula única, teléfono, fecha de nacimiento, ciudad, género, `Activo`); `FOREIGN KEY IdUsuario → Usuarios` (`ON DELETE CASCADE`).
- **Categorias** — compartidas por `Repuestos.IdCategoria` y `Promociones.IdCategoria` (`ON DELETE SET NULL`).
- **Facturas** — una por pedido pagado (`IdPedido` único), con copia de los datos del cliente y el desglose de IVA.
- **CarritoItems** — carrito guardado en la base de datos (`IdCliente`, `IdPromocion`).
- **IntentosAcceso** y **Auditoria** — límite de intentos de login/registro y registro de auditoría (sección 6.10).
- **CodigosVerificacion** — códigos de 6 dígitos hasheados, con vencimiento, intentos y estado (confirmar correo / cambiar contraseña).
- **Promociones** — catálogo: precios, fechas, cupos, activa/pausada, quién la creó.
- **Pedidos** y **PedidoDetalles** — compra simulada y venta; el detalle guarda copia del título y precio y enlaza con la `OrdenTrabajo` generada (`ON DELETE SET NULL`). `Pedidos` guarda `FechaPago` y los datos de anulación.

`Usuarios` suma la columna `CorreoVerificado`.

**JOIN principal** (pantalla de "Órdenes Activas"): une `OrdenesTrabajo` con
`Vehiculos` y `Mecanicos` para mostrar placa, marca y mecánico asignado en
una sola consulta.

**Transacción real** (`OrdenTrabajoRepository::crearConRepuestos()`): crea
una orden y registra los movimientos de consumo de los repuestos usados en una sola operación
atómica — si el stock no alcanza, revierte todo con `rollBack()`. Lo mismo ocurre al recibir una orden de compra.

---

## 8. API REST

Endpoints en `api/repuestos.php` (JSON, protegidos por sesión + token CSRF
en el header `X-CSRF-Token` para verbos que modifican datos):

| Método | Endpoint | Descripción | Acceso |
|---|---|---|---|
| `GET` | `api/repuestos.php` | Lista los repuestos (con el `Stock` calculado) | Personal del taller (no Cliente) |
| `GET` | `api/repuestos.php?id=X` | Obtiene un repuesto puntual | Personal del taller |
| `POST` | `api/repuestos.php` | Crea un repuesto (con stock inicial opcional) | Admin y Recepción |
| `PUT` | `api/repuestos.php?id=X` | Actualiza nombre y precio. El stock **no** se edita aquí (responde 400); cambia por movimientos | Admin y Recepción |
| `DELETE` | `api/repuestos.php?id=X` | Elimina un repuesto | Solo Admin |

El stock solo cambia mediante compras recibidas, consumo en órdenes o ajustes del Admin (sección 6.5).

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
- Pago simulado: no se guardan números de tarjeta ni CVV; las compras y recepciones de inventario usan transacciones con bloqueo de filas.
- Registro público de Clientes con honeypot anti-bots y rol fijado en servidor (no viaja en el formulario).

---

## 10. Video demostrativo

📺 [Ver video en YouTube](https://youtu.be/x_Q6fJpTgv4?si=IM2fATV5MwY_WsIG) — máx. 5 minutos, sistema funcionando en vivo:
login seguro, CRUD completo contra MySQL, JOIN, transacción, roles
diferenciados y al menos una llamada a la API REST vía Fetch.

---

## 11. Repositorio público en GitHub

El código se sube a GitHub (con GitHub Desktop o con `git`):

- `.gitignore` excluye `config/.env` (credenciales reales) — solo se sube
  `config/.env.example` como plantilla.
- No hay credenciales, tokens ni datos reales de clientes en el código ni
  en `database/esquema.sql` (la fila sembrada del Admin trae un **hash**
  de contraseña, no la contraseña en texto plano).
- **Antes de importar el esquema en un servidor público**: reemplazar el
  hash de ejemplo del Admin por uno propio (sección 5). Si se dejara el
  de ejemplo, quedaría una cuenta de administrador con clave conocida.

---

## 12. Despliegue público (Railway)

🌐 **Aplicación en línea:** [taller-mecanico-grupo-10-production.up.railway.app](https://taller-mecanico-grupo-10-production.up.railway.app)
(cualquier persona puede registrarse como Cliente desde la pantalla de inicio de sesión).

Para conseguir un link público real (necesario para que personas externas
se registren como clientes), el proyecto puede desplegarse en
[Railway](https://railway.com), que ofrece MySQL de un clic.

El repositorio incluye un `Dockerfile` en la raíz con instrucciones
explícitas de cómo construir el servidor PHP (en vez de depender de la
detección automática de Railway, que en este proyecto llegó a confundir
la carpeta `public/` con un sitio estático y no instalaba la extensión
`pdo_mysql` por defecto). Railway detecta el `Dockerfile` solo y lo usa
automáticamente — no hace falta configurar "Root Directory" ni variables
de extensiones de PHP.

1. Subir el repo a GitHub (sección 11), con el `Dockerfile` incluido.
2. En Railway: *New Project* → *Deploy from GitHub repo*.
3. Agregar una base de datos: *Create* → *Database* → *Add MySQL*.
4. En el servicio de la app → *Variables*, enlazar las credenciales del
   servicio MySQL: `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`
   (ej. `DB_HOST = ${{MySQL.MYSQLHOST}}`). **`DB_NAME` debe escribirse
   fijo como `TallerMecanico`**, no como `${{MySQL.MYSQLDATABASE}}`: esa
   referencia apunta a la base por defecto de Railway (`railway`), que
   está vacía, y la app fallaría con "tabla no encontrada".
5. Importar `database/esquema.sql` — como Railway no trae phpMyAdmin
   instalado, se agrega como *Template* aparte (buscar "phpMyAdmin" en
   *+ Add* → *Template*, enlazándolo al servicio MySQL con
   `PMA_HOST`/`PMA_PORT`), o desde el servidor/usuario/contraseña del
   servicio MySQL en un cliente de BD. Generar antes un hash de
   contraseña real para el Admin (no dejar `admin123`).
   **Correo en Railway:** agregar también `MAIL_DRIVER=brevo`, `BREVO_API_KEY`, `MAIL_FROM` y `MAIL_FROM_NAME`
   (sección 6.2). No uses `smtp` en planes Free/Trial/Hobby: Railway bloquea el SMTP saliente.
   Si la base de Railway ya existía, ejecutar en orden `database/migracion_001_inventario.sql` y `database/migracion_002_ventas_clientes_seguridad.sql`, una vez cada una (pestaña SQL de phpMyAdmin).
6. En el servicio de la app → *Settings* → *Networking* → *Generate
   Domain* → obtiene la URL pública (ej.
   `tuproyecto-production.up.railway.app`), lista para compartir.

---

## 13. Limitaciones conocidas / fuera de alcance

- El límite de intentos de login es por correo e IP; un atacante podría bloquear temporalmente el correo de otra persona fallando a propósito (compromiso habitual frente a la fuerza bruta). La IP detrás de un proxy proviene de `X-Forwarded-For` y puede falsificarse.
- Los límites de la verificación por correo son por correo+propósito (1/min, 5/h, 5 intentos por código); no hay límite por IP.
- La compra es una **simulación**: no se integra ninguna pasarela de pago, no se verifica que la tarjeta sea real y no se almacenan sus datos.
- La factura es de práctica académica: no está autorizada por el SRI (sin clave de acceso ni firma electrónica).
- Cambiar la contraseña no cierra las sesiones que ya estuvieran abiertas en otros dispositivos.

## Navegación, inicio público y correo sin confirmar

- **Inicio público:** quien entra sin sesión ve primero el catálogo de promociones (`?ruta=tienda`) con las pestañas
  *Todas*, *Nuevas* (últimos 14 días) y *Próximas a vencer* (≤ 7 días). «Comprar» lleva al login/registro y, al entrar,
  devuelve al catálogo con esa promoción ya en el carrito.
- **Barra superior + menú de cuenta** (avatar): arriba queda lo más usado; en el panel del avatar van Carrito, Mis compras,
  Cambiar correo, Confirmar correo (si falta), Cambiar contraseña y Cerrar sesión. El personal usa el mismo menú sobre su barra lateral.
- **Cambiar correo:** pide la contraseña actual y envía un código de 6 dígitos al correo *nuevo*; el correo solo cambia al ingresarlo.
- **Correo sin confirmar:** ya no impide iniciar sesión. Se muestra un aviso permanente (no un error) explicando que, sin confirmar,
  no se podrá recuperar la contraseña; se confirma cuando se quiera desde el menú de cuenta. «Olvidé mi contraseña» sigue
  exigiendo correo confirmado (si no lo está, el código no se envía). Registrarse de nuevo con el correo de una cuenta sin
  confirmar solo la reemplaza si todavía no tiene vehículos ni compras.
