<?php

namespace app\models;

class Cliente
{
    private int $id;
    private int $usuarioId;
    private string $nome;
    private string $tipoPessoa;
    private string $cpfCnpj;
    private ?string $email = null;
    private ?string $telefone = null;
    private ?string $endereco = null;
    private ?string $observacoes = null;

    public function getId(): int { return $this->id; }
    public function getUsuarioId(): int { return $this->usuarioId; }
    public function getNome(): string { return $this->nome; }
    public function getTipoPessoa(): string { return $this->tipoPessoa; }
    public function getCpfCnpj(): string { return $this->cpfCnpj; }
    public function getEmail(): ?string { return $this->email; }
    public function getTelefone(): ?string { return $this->telefone; }
    public function getEndereco(): ?string { return $this->endereco; }
    public function getObservacoes(): ?string { return $this->observacoes; }

    public static function fromArray(array $data): self
    {
        $cliente = new self();
        $cliente->id = (int) $data['id'];
        $cliente->usuarioId = (int) $data['usuario_id'];
        $cliente->nome = $data['nome'];
        $cliente->tipoPessoa = $data['tipo_pessoa'];
        $cliente->cpfCnpj = $data['cpf_cnpj'];
        $cliente->email = $data['email'] ?? null;
        $cliente->telefone = $data['telefone'] ?? null;
        $cliente->endereco = $data['endereco'] ?? null;
        $cliente->observacoes = $data['observacoes'] ?? null;
        return $cliente;
    }
}
