<?php
namespace app\models;

abstract class PropriedadeIntelectual
{
    protected int $id;
    protected int $clienteId;
    protected string $numeroProcesso;
    protected string $titular;
    protected string $status;
    protected string $dataDeposito;
    protected ?string $dataConcessao = null;
    protected ?string $dataVencimento = null;
    protected ?string $dataProximaAnuidade = null;
    protected ?string $dataProrrogacao = null;
    protected ?string $dataManifestacao = null;
    protected ?string $observacoes = null;

    public function getId(): int { return $this->id; }
    public function getClienteId(): int { return $this->clienteId; }
    public function getNumeroProcesso(): string { return $this->numeroProcesso; }
    public function getTitular(): string { return $this->titular; }
    public function getStatus(): string { return $this->status; }
    public function getDataDeposito(): string { return $this->dataDeposito; }
    public function getDataConcessao(): ?string { return $this->dataConcessao; }
    public function getDataVencimento(): ?string { return $this->dataVencimento; }
    public function getDataProximaAnuidade(): ?string { return $this->dataProximaAnuidade; }
    public function getDataProrrogacao(): ?string { return $this->dataProrrogacao; }
    public function getDataManifestacao(): ?string { return $this->dataManifestacao; }
    public function getObservacoes(): ?string { return $this->observacoes; }

    protected function preencherDadosComuns(array $data): void
    {
        $this->id = (int) $data['id'];
        $this->clienteId = (int) $data['cliente_id'];
        $this->numeroProcesso = $data['numero_processo'];
        $this->titular = $data['titular'];
        $this->status = $data['status'];
        $this->dataDeposito = $data['data_deposito'];
        $this->dataConcessao = $data['data_concessao'] ?? null;
        $this->dataVencimento = $data['data_vencimento'] ?? null;
        $this->dataProximaAnuidade = $data['data_proxima_anuidade'] ?? null;
        $this->dataProrrogacao = $data['data_prorrogacao'] ?? null;
        $this->dataManifestacao = $data['data_manifestacao'] ?? null;
        $this->observacoes = $data['observacoes'] ?? null;
    }
}
