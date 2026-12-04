<?php

declare(strict_types=1);

namespace Backend\Domain;

use DateTimeImmutable;

class Persona
{
    private ?int $id;
    private string $nombre;
    private string $email;
    private ?string $telefono;
    private ?DateTimeImmutable $fechaRegistro;

    public function __construct(
        string $nombre,
        string $email,
        ?string $telefono = null,
        ?int $id = null,
        ?DateTimeImmutable $fechaRegistro = null,
    ) {
        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
        $this->id = $id;
        $this->fechaRegistro = $fechaRegistro;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNombre(): string
    {
        return $this->nombre;
    }

    public function setNombre(string $nombre): void
    {
        $this->nombre = $nombre;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getTelefono(): ?string
    {
        return $this->telefono;
    }

    public function setTelefono(?string $telefono): void
    {
        $this->telefono = $telefono;
    }

    public function getFechaRegistro(): ?DateTimeImmutable
    {
        return $this->fechaRegistro;
    }
}
