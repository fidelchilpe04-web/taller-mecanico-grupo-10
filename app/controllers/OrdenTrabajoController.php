<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\OrdenTrabajoRepository;
use App\Models\VehiculoRepository;
use App\Models\MecanicoRepository;

class OrdenTrabajoController
{
    private OrdenTrabajoRepository $repositorio;

    public function __construct()
    {
        $this->repositorio = new OrdenTrabajoRepository();
    }

    /**
     * Pantalla principal: Admin ve TODAS las órdenes activas (con JOIN de
     * vehículo y mecánico). Un usuario con rol Mecánico ve solo las que
     * tiene asignadas a él.
     */
    public function listar(): void
    {
        $usuario = Auth::usuario();

        if ($usuario && $usuario['rol'] === 'Mecanico') {
            $mecanicoRepo = new MecanicoRepository();
            $mecanico = $mecanicoRepo->buscarPorIdUsuario($usuario['id']);

            // Si el Admin todavía no vinculó este login a un perfil de
            // Mecanico (Mecanicos.IdUsuario), no tiene órdenes que mostrar.
            $ordenes = $mecanico
                ? $this->repositorio->listarPorMecanico((int) $mecanico['IdMecanico'])
                : [];

            $this->renderizar('ordenes/listar', ['ordenes' => $ordenes, 'soloMisOrdenes' => true]);
            return;
        }

        $ordenes = $this->repositorio->listarActivasConVehiculo();
        $this->renderizar('ordenes/listar', ['ordenes' => $ordenes, 'soloMisOrdenes' => false]);
    }

    public function crear(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            $this->repositorio->crear([
                'FechaIngreso'     => $_POST['fechaIngreso'] ?? date('Y-m-d'),
                'DescripcionFalla' => $_POST['descripcionFalla'] ?? '',
                'CostoEstimado'    => $_POST['costoEstimado'] ?? null,
                'Estado'           => 'Ingresado',
                'IdVehiculo'       => (int) ($_POST['idVehiculo'] ?? 0),
                'IdMecanico'       => !empty($_POST['idMecanico']) ? (int) $_POST['idMecanico'] : null,
            ]);
            header('Location: index.php?ruta=ordenes');
            exit;
        }

        // Datos que necesita el formulario: dropdowns de vehículos y mecánicos
        $vehiculoRepo = new VehiculoRepository();
        $mecanicoRepo = new MecanicoRepository();
        $this->renderizar('ordenes/formulario', [
            'vehiculos' => $vehiculoRepo->listarTodos(),
            'mecanicos' => $mecanicoRepo->listarConCarga(),
        ]);
    }

    /**
     * Admin y Recepción: asignar (o reasignar) el mecánico de una orden YA creada,
     * por ejemplo una que llegó desde la cuenta de un cliente. Solo cambia el mecánico:
     * no se puede tocar fecha, vehículo, costo ni descripción (eso sigue siendo del Admin
     * en 'ordenes/editar'); el estado se cambia desde la lista, como siempre.
     */
    public function asignar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);

        $id = (int) ($_GET['id'] ?? 0);
        $orden = $this->repositorio->buscarConVehiculo($id);

        if (!$orden) {
            Auth::flash('error', 'La orden no existe.');
            header('Location: index.php?ruta=ordenes');
            exit;
        }

        $mecanicoRepo = new MecanicoRepository();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }

            if ($orden['Estado'] === 'Entregado') {
                Auth::flash('error', 'La orden #' . $id . ' ya fue entregada: no se puede reasignar.');
                header('Location: index.php?ruta=ordenes');
                exit;
            }

            $idMecanico = !empty($_POST['idMecanico']) ? (int) $_POST['idMecanico'] : null;
            $mecanico = $idMecanico !== null ? $mecanicoRepo->buscarPorId($idMecanico) : null;

            if ($idMecanico !== null && !$mecanico) {
                Auth::flash('error', 'El mecánico elegido no existe.');
                header('Location: index.php?ruta=ordenes/asignar&id=' . $id);
                exit;
            }

            $this->repositorio->asignarMecanico($id, $idMecanico);
            Auth::flash('ok', $mecanico
                ? 'Orden #' . $id . ' asignada a ' . $mecanico['Nombre'] . '.'
                : 'Orden #' . $id . ' quedó sin mecánico asignado.');
            header('Location: index.php?ruta=ordenes');
            exit;
        }

        $this->renderizar('ordenes/asignar', [
            'orden'     => $orden,
            'mecanicos' => $mecanicoRepo->listarConCarga(),
        ]);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
            }
            $this->repositorio->actualizar([
                'IdOrden'          => $id,
                'FechaIngreso'     => $_POST['fechaIngreso'] ?? date('Y-m-d'),
                'DescripcionFalla' => $_POST['descripcionFalla'] ?? '',
                'CostoEstimado'    => $_POST['costoEstimado'] ?? null,
                'Estado'           => $_POST['estado'] ?? 'Ingresado',
                'IdVehiculo'       => (int) ($_POST['idVehiculo'] ?? 0),
                'IdMecanico'       => !empty($_POST['idMecanico']) ? (int) $_POST['idMecanico'] : null,
            ]);
            header('Location: index.php?ruta=ordenes');
            exit;
        }

        $vehiculoRepo = new VehiculoRepository();
        $mecanicoRepo = new MecanicoRepository();
        $this->renderizar('ordenes/formulario', [
            'orden'     => $this->repositorio->buscarPorId($id),
            'vehiculos' => $vehiculoRepo->listarTodos(),
            'mecanicos' => $mecanicoRepo->listarConCarga(),
        ]);
    }

    public function eliminar(): void
    {
        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $this->repositorio->eliminar($id);
        header('Location: index.php?ruta=ordenes');
        exit;
    }

    /**
     * Endpoint pensado para ser llamado vía Fetch API (rol API REST/Seguridad):
     * cambia el estado de una orden con un clic, sin recargar la página.
     */
    public function cambiarEstado(): void
    {
        header('Content-Type: application/json');

        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Token de seguridad inválido']);
            return;
        }

        $idOrden = (int) ($_POST['idOrden'] ?? 0);
        $estado  = $_POST['estado'] ?? '';
        $estadosValidos = ['Ingresado', 'En revision', 'En reparacion', 'Reparado', 'Entregado'];

        if ($idOrden <= 0 || !in_array($estado, $estadosValidos, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Datos incompletos o estado inválido']);
            return;
        }

        $ok = $this->repositorio->actualizarEstado($idOrden, $estado);
        http_response_code($ok ? 200 : 400);
        echo json_encode(['success' => $ok]);
    }

    /**
     * Admin: descarga en CSV de las órdenes/solicitudes de servicio,
     * ANONIMIZADA para uso en Power BI (tarea de Sistema de Información
     * Avanzada). No incluye nombre, correo, teléfono ni cédula de nadie;
     * "IdCliente" es solo una clave numérica para cruzar con el export
     * de Clientes (ClienteController::exportarPowerBi), no un dato
     * personal por sí mismo.
     */
    public function exportarPowerBi(): void
    {
        Auth::requerirRol(['Admin']);
        $ordenes = $this->repositorio->listarParaExportar();

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="solicitudes_servicio_powerbi.csv"');

        $salida = fopen('php://output', 'w');
        fputcsv($salida, ['IdOrden', 'FechaIngreso', 'Marca', 'Modelo', 'Anio', 'Estado', 'CostoEstimado', 'Origen', 'IdCliente']);
        foreach ($ordenes as $o) {
            fputcsv($salida, [
                $o['IdOrden'],
                $o['FechaIngreso'],
                $o['Marca'],
                $o['Modelo'],
                $o['Anio'],
                $o['Estado'],
                $o['CostoEstimado'],
                $o['Origen'],
                $o['IdCliente'],
            ]);
        }
        fclose($salida);
        exit;
    }

    private function renderizar(string $vista, array $datos): void
    {
        extract($datos);
        $rutaVista = __DIR__ . '/../views/' . $vista . '.php';

        if (file_exists($rutaVista)) {
            require $rutaVista;
        } else {
            header('Content-Type: application/json');
            echo json_encode([
                'aviso' => "Vista pendiente: {$vista}.php (rol Frontend/Vistas)",
                'datos' => $datos,
            ]);
        }
    }
}
