<?php

namespace App\Models;

class Vehiculo
{
    private ?int $idVehiculo;
    private string $placa;
    private string $marca;
    private string $modelo;
    private ?int $anio;
    private string $dueno;
    private string $telefonoDueno;
    private ?int $idCliente;

    public function __construct(
        string $placa, string $marca, string $modelo, ?int $anio,
        string $dueno, string $telefonoDueno, ?int $idVehiculo = null,
        ?int $idCliente = null
    ) {
        $this->placa = strtoupper(trim($placa));
        $this->marca = trim($marca);
        $this->modelo = trim($modelo);
        $this->anio = $anio;
        $this->dueno = trim($dueno);
        $this->telefonoDueno = trim($telefonoDueno);
        $this->idVehiculo = $idVehiculo;
        $this->idCliente = $idCliente;
    }

    public function getIdVehiculo(): ?int { return $this->idVehiculo; }
    public function getPlaca(): string { return $this->placa; }
    public function getMarca(): string { return $this->marca; }
    public function getModelo(): string { return $this->modelo; }
    public function getAnio(): ?int { return $this->anio; }
    public function getDueno(): string { return $this->dueno; }
    public function getTelefonoDueno(): string { return $this->telefonoDueno; }
    /** NULL = lo registró el taller (Admin/Recepción); si no, es el Cliente dueño. */
    public function getIdCliente(): ?int { return $this->idCliente; }

    public static function fromArray(array $row): self
    {
        return new self(
            $row['Placa'], $row['Marca'], $row['Modelo'],
            $row['Anio'] !== null ? (int)$row['Anio'] : null,
            $row['Dueno'], $row['TelefonoDueno'], (int)$row['IdVehiculo'],
            isset($row['IdCliente']) && $row['IdCliente'] !== null ? (int)$row['IdCliente'] : null
        );
    }

    public function toArray(): array
    {
        return [
            'idVehiculo' => $this->idVehiculo, 'placa' => $this->placa,
            'marca' => $this->marca, 'modelo' => $this->modelo,
            'anio' => $this->anio, 'dueno' => $this->dueno,
            'telefonoDueno' => $this->telefonoDueno,
            'idCliente' => $this->idCliente,
        ];
    }
}