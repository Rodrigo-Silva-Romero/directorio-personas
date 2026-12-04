<?php

declare(strict_types=1);

namespace Backend\Utils;

use PDOException;
use Throwable;

class Logger
{
    public static function error(Throwable $exception): void
    {
        $datos = [
            'timestamp=' . date('c'),
            'level=ERROR',
            'exception=' . $exception::class,
            'code=' . (string) $exception->getCode(),
            'message=' . self::codificar(self::sanitizar($exception->getMessage())),
            'file=' . self::codificar(basename($exception->getFile())),
            'line=' . (string) $exception->getLine(),
        ];

        if ($exception instanceof PDOException && is_array($exception->errorInfo)) {
            $sqlState = $exception->errorInfo[0] ?? null;
            $codigoMysql = $exception->errorInfo[1] ?? null;

            if (is_string($sqlState) && preg_match('/^[0-9A-Z]{5}$/', $sqlState) === 1) {
                $datos[] = 'sqlstate=' . $sqlState;
            }

            if (is_int($codigoMysql) || (is_string($codigoMysql) && ctype_digit($codigoMysql))) {
                $datos[] = 'mysql_code=' . (string) $codigoMysql;
            }
        }

        error_log(implode(' ', $datos));
    }

    private static function sanitizar(string $mensaje): string
    {
        $mensaje = preg_replace('/\s+/', ' ', trim($mensaje)) ?? '';

        $patrones = [
            '/\b[\w.%+-]+@[\w.-]+\.[A-Z]{2,}\b/i',
            '/\b(?:password|passwd|pwd|secret|token|authorization|api[_-]?key)\s*[:=]\s*[^\s,;]+/i',
            '/\b\d{7,15}\b/',
            '/(["\'`])(?:\\.|(?!\1).)*\1/u',
        ];

        $mensajeSanitizado = preg_replace($patrones, '[REDACTED]', $mensaje);

        return $mensajeSanitizado !== null && $mensajeSanitizado !== ''
            ? $mensajeSanitizado
            : '[no technical message]';
    }

    private static function codificar(string $valor): string
    {
        $valorCodificado = json_encode(
            $valor,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE,
        );

        return is_string($valorCodificado) ? $valorCodificado : '"[unavailable]"';
    }
}
