<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\ClienteRepository;
use App\Models\PedidoRepository;
use App\Models\PromocionRepository;
use App\Models\Vehiculo;
use App\Models\VehiculoRepository;

/**
 * Catálogo, carrito y compra SIMULADA del rol Cliente.
 *
 *  - El carrito vive en sesión y guarda SOLO ids de promociones. Los precios,
 *    la vigencia y los cupos se leen de la BD en cada pantalla y otra vez al
 *    confirmar la compra, así nadie puede alterar un precio desde el navegador.
 *  - Cada promoción se compra una vez por pedido (son servicios, no productos con cantidad).
 *  - Al comprar se elige uno de SUS vehículos y se genera una Orden de Trabajo por promoción.
 *  - No se pide ni se guarda ningún dato de tarjeta.
 */
class CatalogoController
{
    private PromocionRepository $promos;
    private PedidoRepository $pedidos;
    private ClienteRepository $clientes;
    private VehiculoRepository $vehiculos;

    public function __construct()
    {
        $this->promos    = new PromocionRepository();
        $this->pedidos   = new PedidoRepository();
        $this->clientes  = new ClienteRepository();
        $this->vehiculos = new VehiculoRepository();
    }

    public function catalogo(): void
    {
        $this->clienteActual();
        $this->renderizar('clientes/catalogo', [
            'promociones' => $this->promos->listarVigentes(date('Y-m-d')),
            'enCarrito'   => $this->idsCarrito(),
            'csrfToken'   => Csrf::token(),
        ]);
    }

    public function carrito(): void
    {
        $this->clienteActual();
        $items = $this->itemsCarritoVigentes();
        $this->renderizar('clientes/carrito', [
            'items'     => $items,
            'total'     => $this->sumar($items),
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function agregar(): void
    {
        $this->clienteActual();
        $this->exigirPost();

        $id = (int) ($_POST['id'] ?? 0);
        $vigentes = $this->promos->listarVigentesPorIds([$id], date('Y-m-d'));

        if (!$vigentes) {
            Auth::flash('error', 'Esa promoción ya no está disponible.');
        } elseif (in_array($id, $this->idsCarrito(), true)) {
            Auth::flash('info', 'Esa promoción ya está en tu carrito.');
        } else {
            $_SESSION['carrito'][] = $id;
            Auth::flash('ok', '«' . $vigentes[0]['Titulo'] . '» se agregó a tu carrito.');
        }

        header('Location: index.php?ruta=cliente/catalogo');
        exit;
    }

    public function quitar(): void
    {
        $this->clienteActual();
        $this->exigirPost();

        $id = (int) ($_POST['id'] ?? 0);
        $_SESSION['carrito'] = array_values(array_filter($this->idsCarrito(), fn(int $x) => $x !== $id));

        header('Location: index.php?ruta=cliente/carrito');
        exit;
    }

    /** GET: resumen + elegir vehículo y método de pago. POST: confirmar la compra simulada. */
    public function checkout(): void
    {
        $cliente = $this->clienteActual();
        $items = $this->itemsCarritoVigentes();

        if (!$items) {
            Auth::flash('info', 'Tu carrito está vacío.');
            header('Location: index.php?ruta=cliente/catalogo');
            exit;
        }

        $misVehiculos = $this->vehiculos->listarPorCliente((int) $cliente['IdCliente']);
        $error = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirPost();

            $idVehiculo = (int) ($_POST['idVehiculo'] ?? 0);
            $metodo     = $_POST['metodo'] ?? '';
            $esPropio   = array_filter($misVehiculos, fn(Vehiculo $v) => $v->getIdVehiculo() === $idVehiculo);

            if (empty($esPropio)) {
                $error = 'Elige uno de tus vehículos.';
            } elseif (!in_array($metodo, PedidoRepository::METODOS, true)) {
                $error = 'Elige un método de pago.';
            } else {
                try {
                    $idPedido = $this->pedidos->crearDesdeCarrito(
                        (int) $cliente['IdCliente'], $idVehiculo, $this->idsCarrito(), $metodo, date('Y-m-d')
                    );
                    $_SESSION['carrito'] = [];
                    Auth::flash('ok', '¡Compra realizada! (simulación: no se hizo ningún cobro real)');
                    header('Location: index.php?ruta=cliente/pedido&id=' . $idPedido);
                    exit;
                } catch (\RuntimeException $e) {
                    // Mensajes pensados para el cliente (promoción agotada, vencida, etc.)
                    $error = $e->getMessage();
                    $items = $this->itemsCarritoVigentes();
                    if (!$items) {
                        Auth::flash('error', $error);
                        header('Location: index.php?ruta=cliente/carrito');
                        exit;
                    }
                } catch (\PDOException $e) {
                    error_log('Error en checkout: ' . $e->getMessage());
                    $error = 'No pudimos completar la compra. Inténtalo de nuevo.';
                }
            }
        }

        $this->renderizar('clientes/checkout', [
            'items'     => $items,
            'total'     => $this->sumar($items),
            'vehiculos' => $misVehiculos,
            'metodos'   => PedidoRepository::METODOS,
            'error'     => $error,
            'csrfToken' => Csrf::token(),
        ]);
    }

    public function pedidos(): void
    {
        $cliente = $this->clienteActual();
        $this->renderizar('clientes/pedidos', [
            'pedidos' => $this->pedidos->listarPorCliente((int) $cliente['IdCliente']),
        ]);
    }

    public function pedido(): void
    {
        $cliente = $this->clienteActual();
        $pedido = $this->pedidos->buscarDeCliente((int) ($_GET['id'] ?? 0), (int) $cliente['IdCliente']);

        if (!$pedido) {
            Auth::denegarAcceso(); // inexistente o de otro cliente: misma respuesta
        }

        $this->renderizar('clientes/pedido', [
            'pedido'   => $pedido,
            'detalles' => $this->pedidos->detalles((int) $pedido['IdPedido']),
        ]);
    }

    // ----------------------------------------------------------------

    /** @return int[] */
    private function idsCarrito(): array
    {
        return array_values(array_unique(array_map('intval', $_SESSION['carrito'] ?? [])));
    }

    /**
     * Promociones del carrito que SIGUEN vigentes, con el precio actual de la BD.
     * Las que dejaron de estarlo (vencieron, se agotaron o se pausaron) salen del carrito.
     */
    private function itemsCarritoVigentes(): array
    {
        $ids = $this->idsCarrito();
        $items = $this->promos->listarVigentesPorIds($ids, date('Y-m-d'));

        $vigentes = array_map(fn(array $p) => (int) $p['IdPromocion'], $items);
        $_SESSION['carrito'] = array_values(array_intersect($ids, $vigentes));

        return $items;
    }

    private function sumar(array $items): float
    {
        return array_sum(array_map(fn(array $p) => (float) $p['PrecioPromo'], $items));
    }

    private function exigirPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validar($_POST['csrf_token'] ?? null)) {
            Auth::denegarAcceso();
        }
    }

    private function clienteActual(): array
    {
        $cliente = $this->clientes->buscarPorIdUsuario(Auth::usuario()['id']);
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
