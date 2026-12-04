<?php

declare(strict_types=1);

namespace Backend\Services;

use Backend\DataAccess\PersonaRepository;
use Backend\Domain\Persona;
use Backend\Exceptions\DuplicateException;
use Backend\Exceptions\ValidationException;

class PersonaService
{
    private const int REGISTROS_POR_PAGINA = 8;
    private const int LONGITUD_MAXIMA_NOMBRE = 100;
    private const int LONGITUD_MAXIMA_EMAIL = 254;
    private const int LONGITUD_MAXIMA_BUSQUEDA = 254;
    private const array ORDENES_PERMITIDOS = ['recientes', 'antiguos', 'nombre_asc', 'nombre_desc'];

    public function __construct(
        private PersonaRepository $repository,
    ) {
    }

    public function crearPersona(Persona $persona): Persona
    {
        $this->validarNombre($persona->getNombre());
        $persona->setEmail(strtolower($persona->getEmail()));
        $this->validarEmail($persona->getEmail());
        $this->validarTelefono($persona);

        return $this->repository->insertar($persona);
    }

    /**
     * @return array{
     *     personas: list<Persona>,
     *     paginaActual: int,
     *     registrosPorPagina: int,
     *     totalRegistros: int,
     *     totalPaginas: int
     * }
     */
    public function listarPersonas(
        int $pagina = 1,
        string $busqueda = '',
        string $orden = 'recientes',
    ): array {
        $this->validarPagina($pagina);

        if (!mb_check_encoding($busqueda, 'UTF-8')) {
            throw new ValidationException('busqueda', 'La búsqueda debe estar codificada en UTF-8.');
        }

        $busqueda = trim($busqueda);
        if (mb_strlen($busqueda, 'UTF-8') > self::LONGITUD_MAXIMA_BUSQUEDA) {
            throw new ValidationException('busqueda', 'La búsqueda no puede superar los 254 caracteres.');
        }

        if (!in_array($orden, self::ORDENES_PERMITIDOS, true)) {
            throw new ValidationException(
                'orden',
                'El orden debe ser recientes, antiguos, nombre_asc o nombre_desc.',
            );
        }

        $offset = ($pagina - 1) * self::REGISTROS_POR_PAGINA;
        $personas = $this->repository->listar(self::REGISTROS_POR_PAGINA, $offset, $busqueda, $orden);
        $totalRegistros = $this->repository->contar($busqueda);
        $totalPaginas = (int) ceil($totalRegistros / self::REGISTROS_POR_PAGINA);

        return [
            'personas' => $personas,
            'paginaActual' => $pagina,
            'registrosPorPagina' => self::REGISTROS_POR_PAGINA,
            'totalRegistros' => $totalRegistros,
            'totalPaginas' => $totalPaginas,
        ];
    }

    private function validarNombre(string $nombre): void
    {
        if (trim($nombre) === '') {
            throw new ValidationException('nombre', 'El nombre es obligatorio.');
        }

        if (mb_strlen($nombre, 'UTF-8') > self::LONGITUD_MAXIMA_NOMBRE) {
            throw new ValidationException(
                'nombre',
                'El nombre no puede superar los 100 caracteres.',
            );
        }

        if (preg_match('/^[\p{L} ]+$/uD', $nombre) !== 1) {
            throw new ValidationException(
                'nombre',
                'El nombre solo puede contener letras y espacios.',
            );
        }
    }

    private function validarEmail(string $email): void
    {
        if (trim($email) === '') {
            throw new ValidationException('email', 'El email es obligatorio.');
        }

        if (strlen($email) > self::LONGITUD_MAXIMA_EMAIL) {
            throw new ValidationException(
                'email',
                'El email no puede superar los 254 caracteres.',
            );
        }

        $patronEmail = '/^(?!\.)(?!.*\.\.)[A-Z0-9!#$%&\'*+\/=?^_`{|}~.-]+'
            . '(?<!\.)@[A-Z0-9.-]+$/iD';

        if (
            preg_match($patronEmail, $email) !== 1
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new ValidationException(
                'email',
                'El formato del email no es válido.',
            );
        }

        if ($this->repository->existeEmail($email)) {
            throw new DuplicateException(
                'email',
                'El email ya se encuentra registrado.',
            );
        }
    }

    private function validarTelefono(Persona $persona): void
    {
        $telefono = $persona->getTelefono();

        if ($telefono === null || $telefono === '') {
            $persona->setTelefono(null);

            return;
        }

        if (preg_match('/^09\d{7}$/D', $telefono) !== 1) {
            throw new ValidationException(
                'telefono',
                'El teléfono debe contener exactamente 9 dígitos y comenzar con 09, sin espacios, guiones ni código de país.',
            );
        }

        if ($this->repository->existeTelefono($telefono)) {
            throw new DuplicateException(
                'telefono',
                'El teléfono ya se encuentra registrado.',
            );
        }
    }

    private function validarPagina(int $pagina): void
    {
        if ($pagina < 1) {
            throw new ValidationException(
                'pagina',
                'La página debe ser mayor o igual a 1.',
            );
        }

        $paginaMaximaSegura = intdiv(PHP_INT_MAX, self::REGISTROS_POR_PAGINA) + 1;

        if ($pagina > $paginaMaximaSegura) {
            throw new ValidationException(
                'pagina',
                'La página solicitada es demasiado grande.',
            );
        }
    }
}
