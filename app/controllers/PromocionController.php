<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Models\CategoriaRepository;
use App\Models\PromocionRepository;

/**
 * Gestión del catálogo de promociones (panel del personal).
 *
 * Permisos (se aplican en public/index.php y se repiten aquí como defensa):
 *   - Ver / crear / editar / pausar-activar: Admin y Recepción. Recepción es quien
 *     está cada día frente al cliente y arma las "promos del día".
 *   - Eliminar: solo Admin, igual que el resto de borrados del sistema
 *     (Recepción puede pausar una promoción, que es reversible).
 */
class PromocionController
{
    public const ICONOS = ['🔧', '🛠️', '🛢️', '🛞', '🔋', '❄️', '🚗', '⭐'];

    private PromocionRepository $promos;

    public function __construct()
    {
        $this->promos = new PromocionRepository();
    }

    public function listar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $hoy = date('Y-m-d');
        $this->renderizar('promociones/listar', [
            'promociones' => $this->promos->listarTodas($hoy),
            'hoy'         => $hoy,
            'esAdmin'     => (Auth::usuario()['rol'] ?? '') === 'Admin',
        ]);
    }

    public function crear(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $hoy = date('Y-m-d');
        $error = null;
        $datos = [
            'Titulo' => '', 'Descripcion' => '', 'Incluye' => '', 'Icono' => self::ICONOS[0],
            'PrecioRegular' => '', 'PrecioPromo' => '', 'FechaInicio' => $hoy, 'FechaFin' => $hoy,
            'Cupos' => '', 'Activa' => true, 'IdCategoria' => null,
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            $datos = $this->leerFormulario();
            $error = $this->validar($datos, true, $hoy);

            if ($error === null) {
                $this->promos->crear($datos, (int) Auth::usuario()['id']);
                Auth::flash('ok', 'Promoción publicada en el catálogo.');
                header('Location: index.php?ruta=promociones');
                exit;
            }
        }

        $this->renderizar('promociones/formulario', ['promo' => $datos, 'esEditar' => false, 'idPromocion' => 0, 'error' => $error]);
    }

    public function editar(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $id = (int) ($_GET['id'] ?? 0);
        $existente = $this->promos->buscarPorId($id);

        if (!$existente) {
            Auth::flash('error', 'La promoción no existe.');
            header('Location: index.php?ruta=promociones');
            exit;
        }

        $hoy = date('Y-m-d');
        $error = null;
        $datos = $existente;
        $datos['Cupos'] = $existente['Cupos'] ?? '';
        $datos['Activa'] = (bool) $existente['Activa'];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();
            $datos = $this->leerFormulario();
            $error = $this->validar($datos, false, $hoy);

            if ($error === null) {
                $this->promos->actualizar($id, $datos);
                Auth::flash('ok', 'Promoción actualizada.');
                header('Location: index.php?ruta=promociones');
                exit;
            }
        }

        $this->renderizar('promociones/formulario', ['promo' => $datos, 'esEditar' => true, 'idPromocion' => $id, 'error' => $error]);
    }

    /** Pausa o reactiva una promoción (sin borrarla). */
    public function estado(): void
    {
        Auth::requerirRol(['Admin', 'Recepcion']);
        $this->exigirCsrf();

        $id = (int) ($_POST['id'] ?? 0);
        $promo = $this->promos->buscarPorId($id);
        if ($promo) {
            $nueva = !((int) $promo['Activa'] === 1);
            $this->promos->cambiarEstado($id, $nueva);
            Auth::flash('ok', $nueva ? 'Promoción activada.' : 'Promoción pausada: ya no aparece en el catálogo.');
        }
        header('Location: index.php?ruta=promociones');
        exit;
    }

    public function eliminar(): void
    {
        Auth::requerirRol(['Admin']);
        $this->exigirCsrf();

        $this->promos->eliminar((int) ($_POST['id'] ?? 0));
        Auth::flash('ok', 'Promoción eliminada. Las compras ya realizadas conservan su historial.');
        header('Location: index.php?ruta=promociones');
        exit;
    }

    // ----------------------------------------------------------------

    private function leerFormulario(): array
    {
        return [
            'Titulo'        => trim($_POST['titulo'] ?? ''),
            'Descripcion'   => trim($_POST['descripcion'] ?? ''),
            'Incluye'       => (string) ($_POST['incluye'] ?? ''),
            'Icono'         => $_POST['icono'] ?? self::ICONOS[0],
            'PrecioRegular' => trim((string) ($_POST['precioRegular'] ?? '')),
            'PrecioPromo'   => trim((string) ($_POST['precioPromo'] ?? '')),
            'FechaInicio'   => trim($_POST['fechaInicio'] ?? ''),
            'FechaFin'      => trim($_POST['fechaFin'] ?? ''),
            'Cupos'         => trim((string) ($_POST['cupos'] ?? '')),
            'Activa'        => isset($_POST['activa']),
            'IdCategoria'   => (new CategoriaRepository())->usable((int) ($_POST['idCategoria'] ?? 0), 'Promociones'),
        ];
    }

    /** Valida y NORMALIZA $d en el lugar. Devuelve el mensaje de error o null si todo está bien. */
    private function validar(array &$d, bool $esNueva, string $hoy): ?string
    {
        if (mb_strlen($d['Titulo']) < 3 || mb_strlen($d['Titulo']) > 120) {
            return 'El título debe tener entre 3 y 120 caracteres.';
        }
        if (mb_strlen($d['Descripcion']) > 1000) {
            return 'La descripción no puede pasar de 1000 caracteres.';
        }

        $lineas = array_values(array_filter(array_map('trim', preg_split('/\R/', $d['Incluye']))));
        if (count($lineas) > 10) {
            return 'Máximo 10 ítems en "Qué incluye".';
        }
        foreach ($lineas as $l) {
            if (mb_strlen($l) > 120) {
                return 'Cada ítem de "Qué incluye" debe tener máximo 120 caracteres.';
            }
        }

        if (!in_array($d['Icono'], self::ICONOS, true)) {
            $d['Icono'] = self::ICONOS[0];
        }

        $regular = str_replace(',', '.', $d['PrecioRegular']);
        $promo   = str_replace(',', '.', $d['PrecioPromo']);
        if (!is_numeric($regular) || !is_numeric($promo)) {
            return 'Ingresa los precios como números (ej. 79.00).';
        }
        $regular = round((float) $regular, 2);
        $promo   = round((float) $promo, 2);
        if ($regular <= 0 || $regular > 99999999) {
            return 'El precio regular debe ser mayor que 0.';
        }
        if ($promo < 0 || $promo > $regular) {
            return 'El precio promocional no puede ser negativo ni mayor que el precio regular.';
        }

        foreach (['FechaInicio', 'FechaFin'] as $campo) {
            $ok = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d[$campo], $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
            if (!$ok) {
                return 'Las fechas de inicio y fin son obligatorias.';
            }
        }
        if ($d['FechaFin'] < $d['FechaInicio']) {
            return 'La fecha de fin no puede ser anterior a la de inicio.';
        }
        if ($esNueva && $d['FechaFin'] < $hoy) {
            return 'La fecha de fin no puede ser anterior a hoy.';
        }

        $cupos = null;
        if ($d['Cupos'] !== '') {
            if (!ctype_digit($d['Cupos']) || (int) $d['Cupos'] > 100000) {
                return 'Los cupos deben ser un número entero (o déjalo vacío para ilimitados).';
            }
            $cupos = (int) $d['Cupos'];
        }

        $d['Incluye']       = implode("\n", $lineas);
        $d['PrecioRegular'] = $regular;
        $d['PrecioPromo']   = $promo;
        $d['Cupos']         = $cupos;
        return null;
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
        $categorias = (new CategoriaRepository())->listar('Promociones', true);
        require __DIR__ . '/../views/' . $vista . '.php';
    }
}
