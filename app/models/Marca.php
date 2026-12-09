<?php
namespace app\models;

class Marca extends PropriedadeIntelectual
{
    private int $classeNice;
    private ?string $dataRenovacao = null;
    private ?string $dataOposicao = null;
    private ?string $apresentacao = null;

    public function getClasseNice(): int { return $this->classeNice; }
    public function getDataRenovacao(): ?string { return $this->dataRenovacao; }
    public function getDataOposicao(): ?string { return $this->dataOposicao; }
    public function getApresentacao(): ?string { return $this->apresentacao; }

    public static function fromArray(array $data): self
    {
        $marca = new self();
        $marca->preencherDadosComuns($data);
        $marca->classeNice = (int) $data['classe_nice'];
        $marca->dataRenovacao = $data['data_renovacao'] ?? null;
        $marca->dataOposicao = $data['data_oposicao'] ?? null;
        $marca->apresentacao = $data['apresentacao'] ?? null;
        return $marca;
    }
}
