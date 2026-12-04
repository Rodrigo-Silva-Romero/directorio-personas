<?php

declare(strict_types=1);

namespace Backend\Config;

use PDO;
use RuntimeException;

class Database
{
    private ?PDO $connection = null;

    public function getConnection(): PDO
    {
        if ($this->connection instanceof PDO) {
            return $this->connection;
        }

        $host = $this->getRequiredEnvironmentVariable('DB_HOST');
        $port = $this->getRequiredEnvironmentVariable('DB_PORT');
        $database = $this->getRequiredEnvironmentVariable('DB_NAME');
        $user = $this->getRequiredEnvironmentVariable('DB_USER');
        $password = $this->getRequiredEnvironmentVariable('DB_PASSWORD');

        $dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

        $this->connection = new PDO(
            $dsn,
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ],
        );

        return $this->connection;
    }

    private function getRequiredEnvironmentVariable(string $name): string
    {
        $value = getenv($name);

        if ($value === false || $value === '') {
            throw new RuntimeException(
                "La variable de entorno $name no está definida o está vacía."
            );
        }

        return $value;
    }
}
