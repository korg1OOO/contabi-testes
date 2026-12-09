<?php

namespace app\models;

class Despacho
{
    private int $id;
    private string $numeroRevista;
    private string $dataPublicacao;
    private string $numeroProcesso;
    private ?string $codigoDespacho = null;
    private ?string $descricao = null;
    private ?int $propriedadeIntelectualId = null;
    private ?int $prazoId = null;
    private bool $processado = false;

    public function getId(): int { return $this->id; }
    public function getNumeroRevista(): string { return $this->numeroRevista; }
    public function getDataPublicacao(): string { return $this->dataPublicacao; }
    public function getNumeroProcesso(): string { return $this->numeroProcesso; }
    public function getCodigoDespacho(): ?string { return $this->codigoDespacho; }
    public function getDescricao(): ?string { return $this->descricao; }
    public function getPropriedadeIntelectualId(): ?int { return $this->propriedadeIntelectualId; }
    public function getPrazoId(): ?int { return $this->prazoId; }
    public function isProcessado(): bool { return $this->processado; }

    public static function fromArray(array $data): self
    {
        $despacho = new self();
        $despacho->id = (int) $data['id'];
        $despacho->numeroRevista = $data['numero_revista'];
        $despacho->dataPublicacao = $data['data_publicacao'];
        $despacho->numeroProcesso = $data['numero_processo'];
        $despacho->codigoDespacho = $data['codigo_despacho'] ?? null;
        $despacho->descricao = $data['descricao'] ?? null;
        $despacho->propriedadeIntelectualId = isset($data['propriedade_intelectual_id']) ? (int) $data['propriedade_intelectual_id'] : null;
        $despacho->prazoId = isset($data['prazo_id']) ? (int) $data['prazo_id'] : null;
        $despacho->processado = (bool) ($data['processado'] ?? false);
        return $despacho;
    }
}
