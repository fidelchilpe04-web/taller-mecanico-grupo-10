<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\PagoSimulado;
use App\Models\CarritoRepository;
use App\Models\ClienteRepository;
use App\Models\FacturaService;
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
    private CarritoRepository $carritoRepo;

    public function __construct()
    {
        $this->carritoRepo = new CarritoRepository();
        $this->promos    = new PromocionRepository();
        $this->pedidos   = new PedidoRepository();
        $this->clientes  = new ClienteRepository();
        $this->vehiculos = new VehiculoRepository();
    }

    /** Días de una promoción para considerarla «nueva» y para avisar que está por vencer. */
    private const DIAS_NUEVA = 14;
    private const DIAS_POR_VENCER = 7;

    /** Catálogo del Cliente con sesión (con carrito). */
    public function catalogo(): void
    {
        $this->clienteActual();
        $this->renderizar('clientes/catalogo', $this->datosCatalogo() + [
            'enCarrito' => $this->idsCarrito(),
            'csrfToken' => Csrf::token(),
        ]);
    }

    /**
     * Página de inicio PÚBLICA (sin sesión): el catálogo de promociones. Quien intenta
     * comprar es enviado al login/registro; no hay carrito para visitantes.
     */
    public function publico(): void
    {
        $usuario = Auth::usuario();
        if ($usuario) {
            $filtro = $this->filtroActual();
            header('Location: index.php?ruta=' . ($usuario['rol'] === 'Cliente'
                ? 'cliente/catalogo&filtro=' . $filtro : 'inicio'));
            exit;
        }
        $this->renderizar('publico/tienda', $this->datosCatalogo());
    }

    private function filtroActual(): string
    {
        $f = $_GET['filtro'] ?? 'todas';
        return in_array($f, ['todas', 'nuevas', 'por-vencer'], true) ? $f : 'todas';
    }

    /**
     * Promociones vigentes según la pestaña elegida:
     *  - todas: todo lo que se puede comprar hoy
     *  - nuevas: publicadas (o iniciadas) en los últimos 14 días, las más recientes primero
     *  - por-vencer: terminan en los próximos 7 días, las que vencen antes primero
     * Cada promoción trae «_dias» (días que le quedan) y «_nueva».
     */
    private function datosCatalogo(): array
    {
        $hoy = date('Y-m-d');
        $filtro = $this->filtroActual();
        $todas = $this->promos->listarVigentes($hoy);

        $limiteNueva = strtotime($hoy . ' -' . self::DIAS_NUEVA . ' days');
        foreach ($todas as &$p) {
            $p['_dias'] = (int) round((strtotime($p['FechaFin']) - strtotime($hoy)) / 86400);
            $publicada  = max(strtotime(substr((string) $p['CreatedAt'], 0, 10)), strtotime($p['FechaInicio']));
            $p['_nueva'] = $publicada >= $limiteNueva;
            $p['_publicada'] = $publicada;
        }
        unset($p);

        $nuevas    = array_values(array_filter($todas, fn(array $p) => $p['_nueva']));
        $porVencer = array_values(array_filter($todas, fn(array $p) => $p['_dias'] <= self::DIAS_POR_VENCER));
        usort($nuevas, fn($a, $b) => [$b['_publicada'], $b['IdPromocion']] <=> [$a['_publicada'], $a['IdPromocion']]);
        usort($porVencer, fn($a, $b) => $a['_dias'] <=> $b['_dias']);

        return [
            'promociones' => ['todas' => $todas, 'nuevas' => $nuevas, 'por-vencer' => $porVencer][$filtro],
            'filtro'      => $filtro,
            'conteos'     => ['todas' => count($todas), 'nuevas' => count($nuevas), 'por-vencer' => count($porVencer)],
        ];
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
        $cliente = $this->clienteActual();
        $this->exigirPost();

        $id = (int) ($_POST['id'] ?? 0);
        $vigentes = $this->promos->listarVigentesPorIds([$id], date('Y-m-d'));

        if (!$vigentes) {
            Auth::flash('error', 'Esa promoción ya no está disponible.');
        } elseif (in_array($id, $this->idsCarrito(), true)) {
            Auth::flash('info', 'Esa promoción ya está en tu carrito.');
        } else {
            $this->carritoRepo->agregar((int) $cliente['IdCliente'], $id);
            Auth::flash('ok', '«' . $vigentes[0]['Titulo'] . '» se agregó a tu carrito.');
        }

        header('Location: index.php?ruta=cliente/catalogo&filtro=' . $this->filtroPost());
        exit;
    }

    private function filtroPost(): string
    {
        $f = $_POST['filtro'] ?? 'todas';
        return in_array($f, ['todas', 'nuevas', 'por-vencer'], true) ? $f : 'todas';
    }

    public function quitar(): void
    {
        $cliente = $this->clienteActual();
        $this->exigirPost();

        $this->carritoRepo->quitar((int) $cliente['IdCliente'], (int) ($_POST['id'] ?? 0));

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
                // Solo se revisa el FORMATO de los datos de pago (simulado); no se guardan.
                [$errorPago, $comprobante] = PagoSimulado::validar($metodo, $_POST);
                $error = $errorPago;
            }

            if ($error === null) {
                try {
                    $idPedido = $this->pedidos->crearDesdeCarrito(
                        (int) $cliente['IdCliente'], $idVehiculo, $this->idsCarrito(), $metodo, date('Y-m-d'), $comprobante
                    );
                    $this->carritoRepo->vaciar((int) $cliente['IdCliente']);
                    if ($metodo !== PedidoRepository::METODOS[2]) {
                        FacturaService::emitirYEnviar($idPedido);   // pagado al instante: factura por correo
                    }
                    if ($metodo === PedidoRepository::METODOS[2]) {
                        Auth::flash('ok', '¡Pedido registrado! Imprime tu orden de pago y llévala al taller.');
                        header('Location: index.php?ruta=cliente/pedido&id=' . $idPedido . '&imprimir=1');
                    } else {
                        Auth::flash('ok', '¡Pago aprobado! (simulación: no se hizo ningún cobro real)');
                        header('Location: index.php?ruta=cliente/pedido&id=' . $idPedido);
                    }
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
            'metodoElegido' => $_POST['metodo'] ?? PedidoRepository::METODOS[0],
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
            'cliente'  => $cliente,
            'csrfToken' => Csrf::token(),
            'imprimir' => !empty($_GET['imprimir']) && $pedido['Estado'] === PedidoRepository::ESTADO_PENDIENTE,
            'detalles' => $this->pedidos->detalles((int) $pedido['IdPedido']),
        ]);
    }

    /** El cliente cancela un pedido que todavía no pagó (pago en el taller). */
    public function cancelarPedido(): void
    {
        $cliente = $this->clienteActual();
        $this->exigirPost();
        $id = (int) ($_POST['id'] ?? 0);

        try {
            $this->pedidos->cancelar($id, (int) $cliente['IdCliente']);
            Auth::flash('ok', 'Pedido cancelado. Los cupos de las promociones quedaron liberados.');
        } catch (\RuntimeException $e) {
            Auth::flash('error', $e->getMessage());
        } catch (\PDOException $e) {
            error_log('Error al cancelar pedido: ' . $e->getMessage());
            Auth::flash('error', 'No pudimos cancelar el pedido. Inténtalo de nuevo.');
        }

        header('Location: index.php?ruta=cliente/pedido&id=' . $id);
        exit;
    }

    // ----------------------------------------------------------------

    /** @return int[] ids del carrito guardado en la base de datos */
    private function idsCarrito(): array
    {
        return $this->carritoRepo->ids((int) $this->clienteActual()['IdCliente']);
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
        $this->carritoRepo->conservarSolo((int) $this->clienteActual()['IdCliente'], $vigentes);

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
