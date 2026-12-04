<?php

declare(strict_types=1);

namespace Backend\DataAccess;

use Backend\Config\Database;
use Backend\Domain\Persona;
use Backend\Exceptions\DuplicateException;
use DateTimeImmutable;
use PDO;
use PDOException;
use PDOStatement;
use RuntimeException;

class PersonaRepository
{
    private PDO $connection;

    public function __construct(Database $database)
    {
        $this->connection = $database->getConnection();
    }

    public function insertar(Persona $persona): Persona
    {
        $statement = $this->connection->prepare(
            'INSERT INTO personas (nombre, email, telefono)
             VALUES (:nombre, :email, :telefono)'
        );
        try {
            $statement->execute([
                ':nombre' => $persona->getNombre(),
                ':email' => $persona->getEmail(),
                ':telefono' => $persona->getTelefono(),
            ]);
        } catch (PDOException $exception) {
            $campoDuplicado = $this->obtenerCampoDuplicado($exception);

            if ($campoDuplicado === 'email') {
                throw new DuplicateException(
                    'email',
                    'El email ya se encuentra registrado.',
                );
            }

            if ($campoDuplicado === 'telefono') {
                throw new DuplicateException(
                    'telefono',
                    'El teléfono ya se encuentra registrado.',
                );
            }

            throw $exception;
        }

        $id = (int) $this->connection->lastInsertId();
        $statement = $this->connection->prepare(
            'SELECT id, nombre, email, telefono, fecha_registro
             FROM personas
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $registro = $statement->fetch();

        if (!is_array($registro)) {
            throw new RuntimeException('No se pudo recuperar la persona insertada.');
        }

        return $this->convertirEnPersona($registro);
    }

    /**
     * @return list<Persona>
     */
    public function listar(int $limite, int $offset, string $busqueda = '', string $orden = 'recientes'): array
    {
        $criterio = match ($orden) {
            'recientes' => 'fecha_registro DESC, id DESC',
            'antiguos' => 'fecha_registro ASC, id ASC',
            'nombre_asc' => 'nombre ASC, id ASC',
            'nombre_desc' => 'nombre DESC, id DESC',
        };

        $statement = $this->prepararConsultaPersonas(
            'id, nombre, email, telefono, fecha_registro',
            $busqueda,
            " ORDER BY $criterio LIMIT :limite OFFSET :offset",
        );
        $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        $personas = [];

        while ($registro = $statement->fetch()) {
            $personas[] = $this->convertirEnPersona($registro);
        }

        return $personas;
    }

    public function existeEmail(string $email): bool
    {
        $statement = $this->connection->prepare(
            'SELECT EXISTS(
                SELECT 1
                FROM personas
                WHERE email = :email
             )'
        );
        $statement->execute([':email' => $email]);

        return (bool) $statement->fetchColumn();
    }

    public function existeTelefono(string $telefono): bool
    {
        $statement = $this->connection->prepare(
            'SELECT EXISTS(
                SELECT 1
                FROM personas
                WHERE telefono = :telefono
             )'
        );
        $statement->execute([':telefono' => $telefono]);

        return (bool) $statement->fetchColumn();
    }

    public function contar(string $busqueda = ''): int
    {
        $statement = $this->prepararConsultaPersonas('COUNT(*)', $busqueda);
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    private function prepararConsultaPersonas(
        string $columnas,
        string $busqueda,
        string $sufijo = '',
    ): PDOStatement {
        $sql = "SELECT $columnas FROM personas";
        if ($busqueda === '') {
            return $this->connection->prepare($sql . $sufijo);
        }

        $sql .= " WHERE nombre LIKE :nombre ESCAPE '!' OR email LIKE :email ESCAPE '!'";
        $patron = '%' . strtr($busqueda, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
        $statement = $this->connection->prepare($sql . $sufijo);
        $statement->bindValue(':nombre', $patron, PDO::PARAM_STR);
        $statement->bindValue(':email', $patron, PDO::PARAM_STR);

        return $statement;
    }

    /**
     * @param array<string, mixed> $registro
     */
    private function convertirEnPersona(array $registro): Persona
    {
        return new Persona(
            nombre: (string) $registro['nombre'],
            email: (string) $registro['email'],
            telefono: $registro['telefono'] !== null
                ? (string) $registro['telefono']
                : null,
            id: (int) $registro['id'],
            fechaRegistro: new DateTimeImmutable((string) $registro['fecha_registro']),
        );
    }

    private function obtenerCampoDuplicado(PDOException $exception): ?string
    {
        $codigoMysql = $exception->errorInfo[1] ?? null;

        if ((int) $codigoMysql !== 1062) {
            return null;
        }

        $mensajeMysql = (string) ($exception->errorInfo[2] ?? $exception->getMessage());

        if (str_contains($mensajeMysql, 'uq_personas_email')) {
            return 'email';
        }

        if (str_contains($mensajeMysql, 'uq_personas_telefono')) {
            return 'telefono';
        }

        return null;
    }
}
