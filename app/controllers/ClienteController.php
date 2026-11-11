<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\ClienteRepository;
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
                $cliente['Nombre'],                      // el dueño es siempre el propio Cliente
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

    /** Admin: ver todos los registros de Clientes (para análisis externo, ej. Power BI). */
    public function listarAdmin(): void
    {
        Auth::requerirRol(['Admin']);
        $this->renderizar('clientes/listar_admin', ['clientes' => $this->clientes->listarTodos()]);
    }

    /** Admin: descarga en CSV de todos los registros de Clientes. */
    public function exportarCsv(): void
    {
        Auth::requerirRol(['Admin']);
        $clientes = $this->clientes->listarTodos();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="clientes_taller.csv"');

        $salida = fopen('php://output', 'w');
        fputcsv($salida, ['IdCliente', 'Nombre', 'Correo', 'Telefono', 'FechaNacimiento', 'Ciudad', 'Genero', 'FechaRegistro']);
        foreach ($clientes as $c) {
            fputcsv($salida, [
                $c['IdCliente'],
                $c['Nombre'],
                $c['Correo'],
                $c['Telefono'],
                $c['FechaNacimiento'],
                $c['Ciudad'],
                $c['Genero'],
                $c['CreatedAt'],
            ]);
        }
        fclose($salida);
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

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
