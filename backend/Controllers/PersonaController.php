<?php

declare(strict_types=1);

namespace Backend\Controllers;

use Backend\Domain\Persona;
use Backend\Exceptions\DuplicateException;
use Backend\Exceptions\ValidationException;
use Backend\Services\PersonaService;
use Backend\Utils\Logger;
use Throwable;

class PersonaController
{
    public function __construct(
        private PersonaService $service,
    ) {
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): void
    {
        $this->ejecutar(function () use ($datos): void {
            $nombre = $this->obtenerCadenaRequerida($datos, 'nombre');
            $email = $this->obtenerCadenaRequerida($datos, 'email');
            $telefono = $this->obtenerCadenaOpcional($datos, 'telefono');

            $persona = $this->service->crearPersona(
                new Persona($nombre, $email, $telefono),
            );

            $this->responderJson(201, [
                'success' => true,
                'message' => 'Persona registrada correctamente.',
                'data' => $this->convertirPersonaEnArray($persona),
            ]);
        });
    }

    public function listar(int $pagina = 1, string $busqueda = '', string $orden = 'recientes'): void
    {
        $this->ejecutar(function () use ($pagina, $busqueda, $orden): void {
            $resultado = $this->service->listarPersonas($pagina, $busqueda, $orden);
            $resultado['personas'] = array_map(
                fn (Persona $persona): array => $this->convertirPersonaEnArray($persona),
                $resultado['personas'],
            );

            $this->responderJson(200, [
                'success' => true,
                'data' => $resultado,
            ]);
        });
    }

    private function ejecutar(callable $accion): void
    {
        try {
            $accion();
        } catch (ValidationException | DuplicateException $exception) {
            $codigoHttp = $exception instanceof ValidationException ? 422 : 409;

            $this->responderJson($codigoHttp, [
                'success' => false,
                'campo' => $exception->getCampo(),
                'message' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            Logger::error($exception);

            $this->responderJson(500, [
                'success' => false,
                'message' => 'Ocurrió un error interno. Inténtalo nuevamente.',
            ]);
        }
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function obtenerCadenaRequerida(array $datos, string $campo): string
    {
        if (!array_key_exists($campo, $datos) || !is_string($datos[$campo])) {
            throw new ValidationException(
                $campo,
                sprintf('El campo %s debe ser una cadena de texto.', $campo),
            );
        }

        return $datos[$campo];
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function obtenerCadenaOpcional(array $datos, string $campo): ?string
    {
        if (!array_key_exists($campo, $datos) || $datos[$campo] === null) {
            return null;
        }

        if (!is_string($datos[$campo])) {
            throw new ValidationException(
                $campo,
                sprintf('El campo %s debe ser una cadena de texto o null.', $campo),
            );
        }

        return $datos[$campo];
    }

    /**
     * @param array<string, mixed> $contenido
     */
    private function responderJson(int $codigoHttp, array $contenido): void
    {
        http_response_code($codigoHttp);
        header('Content-Type: application/json; charset=utf-8');

        $json = json_encode(
            $contenido,
            JSON_UNESCAPED_UNICODE
                | JSON_UNESCAPED_SLASHES
                | JSON_INVALID_UTF8_SUBSTITUTE,
        );

        if ($json === false) {
            throw new \RuntimeException('No se pudo generar la respuesta JSON.');
        }

        echo $json;
    }

    /**
     * @return array{
     *     id: int|null,
     *     nombre: string,
     *     email: string,
     *     telefono: string|null,
     *     fechaRegistro: string|null
     * }
     */
    private function convertirPersonaEnArray(Persona $persona): array
    {
        return [
            'id' => $persona->getId(),
            'nombre' => $persona->getNombre(),
            'email' => $persona->getEmail(),
            'telefono' => $persona->getTelefono(),
            'fechaRegistro' => $persona->getFechaRegistro()?->format(DATE_ATOM),
        ];
    }
}
