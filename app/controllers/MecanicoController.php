<?php

namespace App\Controllers;

use App\Core\Csrf;
use App\Models\MecanicoRepository;
use App\Models\UsuarioRepository;

/**
 * Controller de Mecánicos. Uso previsto: solo Admin (public/index.php ya
 * restringe estas rutas por rol antes de llegar aquí).
 *
 * Vínculo con la cuenta de acceso: el Admin NO necesita conocer ni escribir
 * el IdUsuario de la base de datos. En el formulario marca «¿Tiene cuenta?»
 * y escribe el CORREO de esa cuenta; aquí el sistema lo busca y comprueba
 * que de verdad exista, que sea una cuenta de rol Mecánico y que no esté
 * ya vinculada a otro mecánico. Si algo no cuadra, muestra el motivo y no
 * guarda nada.
 */
class MecanicoController
{
    private MecanicoRepository $repositorio;
    private UsuarioRepository $usuarios;

    public function __construct()
    {
        $this->repositorio = new MecanicoRepository();
        $this->usuarios    = new UsuarioRepository();
    }

    public function listar(): void
    {
        $mecanicos = $this->repositorio->listarTodos();
        $this->renderizar('mecanicos/listar', ['mecanicos' => $mecanicos]);
    }

    public function crear(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();

            [$datos, $idUsuario, $error] = $this->leerFormulario(null);

            if ($error === null) {
                try {
                    $this->repositorio->crear($datos['Nombre'], $datos['Telefono'], $datos['Especialidad'], $idUsuario);
                    header('Location: index.php?ruta=mecanicos');
                    exit;
                } catch (\PDOException $e) {
                    // Carrera poco probable: otra persona vinculó la misma cuenta justo ahora (UNIQUE).
                    error_log('Error al registrar mecánico: ' . $e->getMessage());
                    $error = 'No se pudo registrar al mecánico. Revisa los datos e intenta de nuevo.';
                }
            }

            $this->renderizar('mecanicos/formulario', $this->datosVista($datos, $error));
            return;
        }

        $this->renderizar('mecanicos/formulario', ['mecanico' => null, 'error' => null, 'tieneCuenta' => false, 'correoCuenta' => '']);
    }

    public function editar(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $actual = $this->repositorio->buscarPorId($id);

        if ($actual === null) {
            header('Location: index.php?ruta=mecanicos');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->exigirCsrf();

            [$datos, $idUsuario, $error] = $this->leerFormulario($id);

            if ($error === null) {
                try {
                    $this->repositorio->actualizar($id, $datos['Nombre'], $datos['Telefono'], $datos['Especialidad'], $idUsuario);
                    header('Location: index.php?ruta=mecanicos');
                    exit;
                } catch (\PDOException $e) {
                    error_log('Error al actualizar mecánico: ' . $e->getMessage());
                    $error = 'No se pudo guardar los cambios. Revisa los datos e intenta de nuevo.';
                }
            }

            $datos['IdMecanico'] = $id;
            $this->renderizar('mecanicos/formulario', $this->datosVista($datos, $error));
            return;
        }

        $this->renderizar('mecanicos/formulario', [
            'mecanico'     => $actual,
            'error'        => null,
            'tieneCuenta'  => !empty($actual['IdUsuario']),
            'correoCuenta' => $actual['CorreoCuenta'] ?? '',
        ]);
    }

    public function eliminar(): void
    {
        $this->exigirCsrf();
        $id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
        $this->repositorio->eliminar($id);
        header('Location: index.php?ruta=mecanicos');
        exit;
    }

    // ------------------------------------------------------------------

    /**
     * Lee y valida el formulario. Devuelve [datos escritos, IdUsuario a guardar, error].
     * $idMecanicoActual = el mecánico que se edita (null al crear): su propia
     * cuenta no cuenta como "ya vinculada a otro".
     *
     * @return array{0:array,1:?int,2:?string}
     */
    private function leerFormulario(?int $idMecanicoActual): array
    {
        $datos = [
            'Nombre'       => trim($_POST['nombre'] ?? ''),
            'Telefono'     => trim($_POST['telefono'] ?? ''),
            'Especialidad' => trim($_POST['especialidad'] ?? '') !== '' ? trim($_POST['especialidad']) : null,
            'TieneCuenta'  => ($_POST['tieneCuenta'] ?? 'no') === 'si',
            'CorreoCuenta' => trim($_POST['correoCuenta'] ?? ''),
        ];

        if ($datos['Nombre'] === '' || mb_strlen($datos['Nombre']) > 100) {
            return [$datos, null, 'El nombre es obligatorio (máximo 100 caracteres).'];
        }
        if (!preg_match('/^[0-9]{9,10}$/', $datos['Telefono'])) {
            return [$datos, null, 'Ingresa un teléfono válido (solo números, 9 o 10 dígitos).'];
        }
        if ($datos['Especialidad'] !== null && mb_strlen($datos['Especialidad']) > 50) {
            return [$datos, null, 'La especialidad no puede pasar de 50 caracteres.'];
        }

        // «¿Tiene cuenta?» = No → el mecánico queda sin acceso propio al sistema.
        if (!$datos['TieneCuenta']) {
            return [$datos, null, null];
        }

        // «¿Tiene cuenta?» = Sí → se comprueba contra la tabla de usuarios.
        [$idUsuario, $errorCuenta] = $this->comprobarCuenta($datos['CorreoCuenta'], $idMecanicoActual);
        return [$datos, $idUsuario, $errorCuenta];
    }

    /**
     * Comprueba que el correo corresponda a una cuenta real, de rol Mecánico y libre.
     * @return array{0:?int,1:?string} [IdUsuario, mensaje de error]
     */
    private function comprobarCuenta(string $correo, ?int $idMecanicoActual): array
    {
        if ($correo === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            return [null, 'Escribe el correo de la cuenta del mecánico (por ejemplo: nombre@correo.com).'];
        }

        $usuario = $this->usuarios->buscarPorCorreo($correo);
        if ($usuario === null) {
            return [null, 'No existe ninguna cuenta con el correo «' . $correo . '». '
                . 'Primero créala en la sección Usuarios (rol Mecánico) o elige «No» si este mecánico no tendrá acceso.'];
        }

        if ($usuario['Rol'] !== 'Mecanico') {
            return [null, 'Esa cuenta es de rol «' . $usuario['Rol'] . '». Solo se pueden vincular cuentas con rol Mecánico.'];
        }

        $vinculado = $this->repositorio->buscarPorIdUsuario((int) $usuario['IdUsuario']);
        if ($vinculado !== null && (int) $vinculado['IdMecanico'] !== (int) $idMecanicoActual) {
            return [null, 'Esa cuenta ya está vinculada al mecánico «' . $vinculado['Nombre'] . '».'];
        }

        return [(int) $usuario['IdUsuario'], null];
    }

    /** Arma las variables de la vista a partir de lo que escribió la persona (para no perder lo escrito). */
    private function datosVista(array $datos, ?string $error): array
    {
        return [
            'mecanico'     => $datos,
            'error'        => $error,
            'tieneCuenta'  => $datos['TieneCuenta'],
            'correoCuenta' => $datos['CorreoCuenta'],
        ];
    }

    private function exigirCsrf(): void
    {
        if (!Csrf::validar($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad inválido. Actualice la página e intente nuevamente.');
        }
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
