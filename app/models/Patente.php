<?php
namespace app\models;

class Patente extends PropriedadeIntelectual
{
    private ?string $tipoPatente = null;
    private ?string $inventores = null;
    private ?string $resumo = null;

    public function getTipoPatente(): ?string { return $this->tipoPatente; }
    public function getInventores(): ?string { return $this->inventores; }
    public function getResumo(): ?string { return $this->resumo; }

    public static function fromArray(array $data): self
    {
        $patente = new self();
        $patente->preencherDadosComuns($data);
        $patente->tipoPatente = $data['tipo_patente'] ?? null;
        $patente->inventores = $data['inventores'] ?? null;
        $patente->resumo = $data['resumo'] ?? null;
        return $patente;
    }
}
