<?php

declare(strict_types=1);

use Backend\Config\Database;
use Backend\Controllers\PersonaController;
use Backend\DataAccess\PersonaRepository;
use Backend\Services\PersonaService;
use Backend\Utils\Logger;

require_once __DIR__ . '/../Exceptions/ValidationException.php';
require_once __DIR__ . '/../Exceptions/DuplicateException.php';
require_once __DIR__ . '/../Utils/Logger.php';
require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Domain/Persona.php';
require_once __DIR__ . '/../DataAccess/PersonaRepository.php';
require_once __DIR__ . '/../Services/PersonaService.php';
require_once __DIR__ . '/../Controllers/PersonaController.php';

/**
 * @param array<string, mixed> $contenido
 */
$responderError = static function (int $codigoHttp, array $contenido): void {
    http_response_code($codigoHttp);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $contenido,
        JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_INVALID_UTF8_SUBSTITUTE,
    );
};

$metodo = $_SERVER['REQUEST_METHOD'] ?? '';
$pagina = 1;
$datos = [];

if ($metodo === 'GET') {
    if (array_key_exists('pagina', $_GET)) {
        $paginaValidada = filter_var($_GET['pagina'], FILTER_VALIDATE_INT);

        if ($paginaValidada === false) {
            $responderError(400, [
                'success' => false,
                'campo' => 'pagina',
                'message' => 'El parámetro pagina debe ser un número entero válido.',
            ]);

            return;
        }

        $pagina = $paginaValidada;
    }

    $busqueda = $_GET['busqueda'] ?? '';
    $orden = $_GET['orden'] ?? 'recientes';

    foreach (['busqueda' => $busqueda, 'orden' => $orden] as $campo => $valor) {
        if (!is_string($valor)) {
            $responderError(400, [
                'success' => false,
                'campo' => $campo,
                'message' => "El parámetro $campo debe ser una cadena de texto.",
            ]);

            return;
        }
    }
} elseif ($metodo === 'POST') {
    $cuerpo = file_get_contents('php://input');

    try {
        $json = json_decode(
            $cuerpo !== false ? $cuerpo : '',
            false,
            512,
            JSON_THROW_ON_ERROR,
        );
    } catch (JsonException) {
        $responderError(400, [
            'success' => false,
            'message' => 'El cuerpo de la solicitud debe contener un objeto JSON válido.',
        ]);

        return;
    }

    if (!is_object($json)) {
        $responderError(400, [
            'success' => false,
            'message' => 'El cuerpo de la solicitud debe contener un objeto JSON válido.',
        ]);

        return;
    }

    $datos = (array) $json;
} else {
    header('Allow: GET, POST');
    $responderError(405, [
        'success' => false,
        'message' => 'Método HTTP no permitido.',
    ]);

    return;
}

try {
    $database = new Database();
    $repository = new PersonaRepository($database);
    $service = new PersonaService($repository);
    $controller = new PersonaController($service);

    if ($metodo === 'GET') {
        $controller->listar($pagina, $busqueda, $orden);

        return;
    }

    $controller->crear($datos);
} catch (Throwable $exception) {
    Logger::error($exception);

    $responderError(500, [
        'success' => false,
        'message' => 'Ocurrió un error interno. Inténtalo nuevamente.',
    ]);
}
