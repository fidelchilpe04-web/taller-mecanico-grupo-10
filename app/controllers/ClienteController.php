<?php

namespace App\Controllers;

use App\Core\Auditoria;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Csv;
use App\Core\Database;
use App\Core\Validador;
use App\Models\ClienteRepository;
use App\Models\UsuarioRepository;
use App\Models\OrdenTrabajoRepository;
use App\Models\Vehiculo;
use App\Models\VehiculoRepository;

/**
 * Controller del rol "Cliente" (registro público, sin relación con el
 * personal del taller). Un Cliente solo puede ver/crear SUS PROPIOS
 * vehículos y solicitudes de servicio; todo lo demás del sistema
 * (Vehículos de otros, Órdenes de otros, Repuestos, Mecánicos, Usuarios)
 * le está bloqueado desde el front controller (public/index.php).
 */
class ClienteController
{
    private ClienteRepository $clientes;
    private VehiculoRepository $vehiculos;
    private OrdenTrabajoRepository $ordenes;

    public function __construct()
    {
        $this->clientes  = new ClienteRepository();
        $this->vehiculos = new VehiculoRepository();
        $this->ordenes   = new OrdenTrabajoRepository();
    }

    /** Pantalla de bienvenida tras iniciar sesión como Cliente: resumen + accesos rápidos. */
    public function panel(): void
    {
        $usuario = Auth::usuario();
        $cliente = $this->clientes->buscarPorIdUsuario($usuario['id']);

        $misVehiculos = $cliente ? $this->vehiculos->listarPorCliente((int) $cliente['IdCliente']) : [];
        $misOrdenes   = $cliente ? $this->ordenes->listarPorCliente((int) $cliente['IdCliente']) : [];

        $this->renderizar('clientes/panel', [
            'usuario'      => $usuario,
            'cliente'      => $cliente,
            'totalVehiculos' => count($misVehiculos),
            'totalOrdenes'   => count($misOrdenes),
        ]);
    }

    /** Lista SOLO los vehículos que este Cliente registró él mismo. */
    public function misVehiculos(): void
    {
        $cliente = $this->clienteActual();
        $vehiculos = $this->vehiculos->listarPorCliente((int) $cliente['IdCliente']);
        $this->renderizar('clientes/vehiculos', ['vehiculos' => $vehiculos]);
    }

    /** Un Cliente registra un vehículo propio (sin elegir dueño: es siempre él mismo). */
    public function agregarVehiculo(): void
    {
        $cliente = $this->clienteActual();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                Auth::denegarAcceso();
            }

            $vehiculo = new Vehiculo(
                $_POST['placa'] ?? '',
                $_POST['marca'] ?? '',
                $_POST['modelo'] ?? '',
                isset($_POST['anio']) && $_POST['anio'] !== '' ? (int) $_POST['anio'] : null,
                trim($cliente['Nombre'] . ' ' . ($cliente['Apellido'] ?? '')), // el dueño es siempre el propio Cliente
                $cliente['Telefono'] ?? '',
                null,
                (int) $cliente['IdCliente']               // fuerza la propiedad: nunca viaja en el formulario
            );

            try {
                $this->vehiculos->crear($vehiculo);
            } catch (\PDOException $e) {
                error_log('Error registrando vehículo de cliente: ' . $e->getMessage());
                $this->renderizar('clientes/vehiculo_formulario', [
                    'error' => 'No se pudo registrar. Verifique que la placa no esté ya registrada.',
                ]);
                return;
            }

            header('Location: index.php?ruta=cliente/vehiculos');
            exit;
        }

        $this->renderizar('clientes/vehiculo_formulario', ['error' => null]);
    }

    /** Lista SOLO las solicitudes de servicio hechas sobre vehículos de este Cliente. */
    public function misOrdenes(): void
    {
        $cliente = $this->clienteActual();
        $ordenes = $this->ordenes->listarPorCliente((int) $cliente['IdCliente']);
        $this->renderizar('clientes/ordenes', ['ordenes' => $ordenes]);
    }

    /**
     * Un Cliente solicita un servicio sobre UNO DE SUS PROPIOS vehículos.
     * No puede elegir mecánico, costo ni estado (eso lo define el taller
     * al atender la solicitud) — solo describe la falla.
     */
    public function solicitarServicio(): void
    {
        $cliente = $this->clienteActual();
        $misVehiculos = $this->vehiculos->listarPorCliente((int) $cliente['IdCliente']);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                Auth::denegarAcceso();
            }

            $idVehiculo = (int) ($_POST['idVehiculo'] ?? 0);
            $esPropio = array_filter($misVehiculos, fn(Vehiculo $v) => $v->getIdVehiculo() === $idVehiculo);

            if (empty($esPropio)) {
                // Intentó solicitar un servicio sobre un vehículo que no es suyo.
                Auth::denegarAcceso();
            }

            $descripcion = trim($_POST['descripcionFalla'] ?? '');
            if ($descripcion === '') {
                $this->renderizar('clientes/orden_formulario', [
                    'vehiculos' => $misVehiculos,
                    'error'     => 'Describa brevemente el motivo de la visita.',
                ]);
                return;
            }

            $this->ordenes->crear([
                'FechaIngreso'     => date('Y-m-d'),
                'DescripcionFalla' => $descripcion,
                'CostoEstimado'    => null,
                'Estado'           => 'Ingresado',
                'IdVehiculo'       => $idVehiculo,
                'IdMecanico'       => null, // el taller lo asigna al revisar la solicitud
            ]);

            header('Location: index.php?ruta=cliente/ordenes');
            exit;
        }

        $this->renderizar('clientes/orden_formulario', ['vehiculos' => $misVehiculos, 'error' => null]);
    }

    // ------------------------------------------------------------------
    // Gestión de clientes por el personal (Admin y Recepción)
    // ------------------------------------------------------------------

    /** Lista con búsqueda (nombre, apellido, cédula, correo, teléfono) y filtro activos/inactivos. */
    public function listarAdmin(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $q = trim((string) ($_GET['q'] ?? ''));
        $estado = in_array($_GET['estado'] ?? '', ['activos', 'inactivos'], true) ? $_GET['estado'] : '';
        $this->renderizar('clientes/listar_admin', [
            'clientes'  => $this->clientes->listarTodos($q, $estado),
            'q'         => $q,
            'estado'    => $estado,
            'esAdmin'   => (Auth::usuario()['rol'] ?? '') === 'Admin',
            'csrfToken' => Csrf::token(),
        ]);
    }

    /** El personal registra a un cliente que llega al taller (queda con cuenta y contraseña temporal). */
    public function crearPersonal(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $error = null;
        $datos = ['Nombre' => '', 'Apellido' => '', 'Cedula' => '', 'Correo' => '', 'Telefono' => '',
                  'FechaNacimiento' => '', 'Ciudad' => '', 'Genero' => ''];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            [$datos, $error] = self::validarDatos($_POST, null);
            $datos['Correo'] = trim((string) ($_POST['correo'] ?? ''));
            $clave = (string) ($_POST['password'] ?? '');

            $usuarios = new UsuarioRepository();
            if ($error === null) {
                if (!filter_var($datos['Correo'], FILTER_VALIDATE_EMAIL)) {
                    $error = 'El correo no tiene un formato válido.';
                } elseif ($usuarios->buscarPorCorreo($datos['Correo'])) {
                    $error = 'Ya existe una cuenta con ese correo.';
                } elseif (strlen($clave) < 8) {
                    $error = 'La contraseña temporal debe tener al menos 8 caracteres.';
                }
            }

            if ($error === null) {
                $db = Database::getConnection();
                try {
                    $db->beginTransaction();
                    // El personal escribió el correo delante del cliente: la cuenta nace verificada.
                    $idUsuario = $usuarios->crear($datos['Nombre'], $datos['Correo'], password_hash($clave, PASSWORD_DEFAULT), 'Cliente', true);
                    $idCliente = $this->clientes->crear(
                        $idUsuario, $datos['Telefono'], $datos['FechaNacimiento'], $datos['Ciudad'], $datos['Genero'],
                        $datos['Apellido'], $datos['Cedula']
                    );
                    $db->commit();
                    Auditoria::registrar('cliente_creado', 'Cliente #' . $idCliente . ' (' . $datos['Cedula'] . ') registrado por el personal');
                    Auth::flash('ok', 'Cliente registrado. Entrégale su correo y la contraseña temporal; podrá cambiarla desde su cuenta.');
                    header('Location: index.php?ruta=clientes');
                    exit;
                } catch (\PDOException $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    error_log('Error registrando cliente (personal): ' . $e->getMessage());
                    $error = 'No se pudo registrar. Revisa que la cédula y el correo no estén repetidos.';
                }
            }
        }

        $this->renderizar('clientes/formulario', ['datos' => $datos, 'esEditar' => false, 'idCliente' => 0, 'error' => $error, 'csrfToken' => Csrf::token()]);
    }

    public function editarPersonal(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $id = (int) ($_GET['id'] ?? 0);
        $cliente = $this->clientes->buscarPorId($id);
        if (!$cliente) {
            Auth::flash('error', 'El cliente no existe.');
            header('Location: index.php?ruta=clientes');
            exit;
        }

        $error = null;
        $datos = [
            'Nombre' => $cliente['Nombre'], 'Apellido' => $cliente['Apellido'] ?? '', 'Cedula' => $cliente['Cedula'] ?? '',
            'Correo' => $cliente['Correo'], 'Telefono' => $cliente['Telefono'] ?? '',
            'FechaNacimiento' => $cliente['FechaNacimiento'] ?? '', 'Ciudad' => $cliente['Ciudad'] ?? '', 'Genero' => $cliente['Genero'] ?? '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            [$nuevos, $error] = self::validarDatos($_POST, $id);
            $nuevos['Correo'] = $cliente['Correo'];   // el correo no se edita aquí
            $datos = $nuevos;
            if ($error === null) {
                try {
                    $this->clientes->actualizar($id, [
                        'Nombre' => $nuevos['Nombre'], 'Apellido' => $nuevos['Apellido'], 'Cedula' => $nuevos['Cedula'],
                        'Telefono' => $nuevos['Telefono'], 'FechaNacimiento' => $nuevos['FechaNacimiento'],
                        'Ciudad' => $nuevos['Ciudad'], 'Genero' => $nuevos['Genero'],
                    ]);
                    Auditoria::registrar('cliente_editado', 'Cliente #' . $id . ' (' . $nuevos['Cedula'] . ')');
                    Auth::flash('ok', 'Datos del cliente actualizados.');
                    header('Location: index.php?ruta=clientes');
                    exit;
                } catch (\PDOException $e) {
                    error_log('Error editando cliente: ' . $e->getMessage());
                    $error = 'No se pudo guardar. Revisa que la cédula no esté repetida.';
                }
            }
        }

        $this->renderizar('clientes/formulario', ['datos' => $datos, 'esEditar' => true, 'idCliente' => $id, 'error' => $error, 'csrfToken' => Csrf::token()]);
    }

    /** Desactivar / reactivar (en vez de borrar: el historial de vehículos, compras y facturas se conserva). */
    public function cambiarEstado(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $cliente = $this->clientes->buscarPorId($id);
        if ($cliente) {
            $nuevo = (int) $cliente['Activo'] !== 1;
            $this->clientes->cambiarEstado($id, $nuevo);
            Auditoria::registrar($nuevo ? 'cliente_activado' : 'cliente_desactivado', 'Cliente #' . $id . ' ' . ($cliente['Cedula'] ?? ''));
            Auth::flash('ok', $nuevo ? 'Cliente reactivado: ya puede iniciar sesión.' : 'Cliente desactivado: no podrá iniciar sesión, pero su historial se conserva.');
        }
        header('Location: index.php?ruta=clientes' . (!empty($_POST['volver']) ? '&' . http_build_query(['q' => (string) $_POST['volver']]) : ''));
        exit;
    }

    /**
     * Valida los datos personales de un cliente (los usa el registro público y el formulario del personal).
     * @return array{0:array,1:?string} [datos normalizados, mensaje de error o null]
     */
    public static function validarDatos(array $in, ?int $exceptoIdCliente): array
    {
        $generos = ['', 'Femenino', 'Masculino', 'Otro', 'Prefiero no decir'];
        $texto = fn(string $k) => trim((string) ($in[$k] ?? ''));
        $d = [
            'Nombre'          => $texto('nombre'),
            'Apellido'        => $texto('apellido'),
            'Cedula'          => preg_replace('/\s+/', '', $texto('cedula')),
            'Telefono'        => $texto('telefono') !== '' ? $texto('telefono') : null,
            'FechaNacimiento' => $texto('fechaNacimiento') !== '' ? $texto('fechaNacimiento') : null,
            'Ciudad'          => $texto('ciudad') !== '' ? $texto('ciudad') : null,
            'Genero'          => $texto('genero') !== '' ? $texto('genero') : null,
        ];
        $error = null;

        if (mb_strlen($d['Nombre']) < 2 || mb_strlen($d['Nombre']) > 80) {
            $error = 'Escribe el nombre (2 a 80 caracteres).';
        } elseif (mb_strlen($d['Apellido']) < 2 || mb_strlen($d['Apellido']) > 80) {
            $error = 'Escribe el apellido (2 a 80 caracteres).';
        } elseif (!Validador::cedulaEcuador($d['Cedula'])) {
            $error = 'La cédula no es válida: deben ser 10 dígitos de una cédula ecuatoriana.';
        } elseif ((new ClienteRepository())->cedulaExiste($d['Cedula'], $exceptoIdCliente)) {
            $error = 'Ya hay un cliente registrado con esa cédula.';
        } elseif ($d['Telefono'] !== null && !Validador::telefono($d['Telefono'])) {
            $error = 'El teléfono debe tener entre 7 y 10 dígitos, sin espacios ni guiones.';
        } elseif (!in_array((string) $d['Genero'], $generos, true)) {
            $error = 'Valor de género inválido.';
        } elseif ($d['FechaNacimiento'] !== null) {
            $f = \DateTime::createFromFormat('Y-m-d', $d['FechaNacimiento']);
            if (!$f || $f->format('Y-m-d') !== $d['FechaNacimiento'] || $f > new \DateTime('today') || $f < new \DateTime('1900-01-01')) {
                $error = 'La fecha de nacimiento no es válida.';
            }
        }
        if ($d['Ciudad'] !== null && mb_strlen($d['Ciudad']) > 100) {
            $error = 'La ciudad es demasiado larga.';
        }
        return [$d, $error];
    }

    /** Admin: descarga en CSV de todos los registros de Clientes. */
    public function exportarCsv(): void
    {
        Auth::requerirRol(['Admin']);
        $clientes = $this->clientes->listarTodos();

        Csv::cabeceras('clientes_taller.csv');
        Csv::escribir(['IdCliente', 'Nombre', 'Apellido', 'Cedula', 'Correo', 'Telefono', 'FechaNacimiento', 'Ciudad', 'Genero', 'Activo', 'FechaRegistro']);
        foreach ($clientes as $c) {
            Csv::escribir([
                $c['IdCliente'], $c['Nombre'], $c['Apellido'], $c['Cedula'], $c['Correo'], $c['Telefono'],
                $c['FechaNacimiento'], $c['Ciudad'], $c['Genero'], (int) $c['Activo'] === 1 ? 'Sí' : 'No', $c['CreatedAt'],
            ]);
        }
        exit;
    }

    /**
     * Admin: descarga en CSV ANONIMIZADA de los Clientes, pensada para la
     * tarea de Power BI (Sistema de Información Avanzada). A diferencia
     * de exportarCsv(), esta NUNCA incluye nombre, correo ni teléfono —
     * solo Edad/Ciudad/Género/fecha de registro, por lo que puede
     * entregarse como anexo sin exponer datos personales de nadie.
     */
    public function exportarPowerBi(): void
    {
        Auth::requerirRol(['Admin']);
        $clientes = $this->clientes->listarParaPowerBi();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="clientes_powerbi_anonimo.csv"');

        $salida = fopen('php://output', 'w');
        fputcsv($salida, ['IdCliente', 'Edad', 'Ciudad', 'Genero', 'FechaRegistro']);
        foreach ($clientes as $c) {
            fputcsv($salida, [
                $c['IdCliente'],
                $c['Edad'],
                $c['Ciudad'],
                $c['Genero'],
                $c['FechaRegistro'],
            ]);
        }
        fclose($salida);
        exit;
    }

    /**
     * Resuelve el perfil de Cliente del usuario logueado, o corta la
     * ejecución con "acceso no disponible" si por algún motivo no existe
     * (no debería pasar: se crea junto con la cuenta en el registro público).
     */
    private function clienteActual(): array
    {
        $usuario = Auth::usuario();
        $cliente = $this->clientes->buscarPorIdUsuario($usuario['id']);
        if (!$cliente) {
            Auth::denegarAcceso();
        }
        return $cliente;
    }

    private function exigirCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
