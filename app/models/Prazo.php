<?php
namespace app\models;

class Prazo
{
    private int $id;
    private int $propriedadeIntelectualId;
    private string $tipo;
    private string $dataVencimento;
    private ?string $dataAlerta30 = null;
    private ?string $dataAlerta15 = null;
    private ?string $dataAlerta7 = null;
    private bool $notificado = false;
    private string $origem = 'manual';
    private string $status = 'pendente';
    private ?string $observacoes = null;

    public function getId(): int { return $this->id; }
    public function getPropriedadeIntelectualId(): int { return $this->propriedadeIntelectualId; }
    public function getTipo(): string { return $this->tipo; }
    public function getDataVencimento(): string { return $this->dataVencimento; }
    public function getDataAlerta30(): ?string { return $this->dataAlerta30; }
    public function getDataAlerta15(): ?string { return $this->dataAlerta15; }
    public function getDataAlerta7(): ?string { return $this->dataAlerta7; }
    public function isNotificado(): bool { return $this->notificado; }
    public function getOrigem(): string { return $this->origem; }
    public function getStatus(): string { return $this->status; }
    public function getObservacoes(): ?string { return $this->observacoes; }

    public static function fromArray(array $data): self
    {
        $prazo = new self();
        $prazo->id = (int) $data['id'];
        $prazo->propriedadeIntelectualId = (int) $data['propriedade_intelectual_id'];
        $prazo->tipo = $data['tipo'];
        $prazo->dataVencimento = $data['data_vencimento'];
        $prazo->dataAlerta30 = $data['data_alerta_30'] ?? null;
        $prazo->dataAlerta15 = $data['data_alerta_15'] ?? null;
        $prazo->dataAlerta7 = $data['data_alerta_7'] ?? null;
        $prazo->notificado = (bool) $data['notificado'];
        $prazo->origem = $data['origem'] ?? 'manual';
        $prazo->status = $data['status'];
        $prazo->observacoes = $data['observacoes'] ?? null;
        return $prazo;
    }
}
