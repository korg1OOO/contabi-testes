<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use PDO;

class PropriedadeIntelectualRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function save(array $data): int
    {
        $sql = 'INSERT INTO propriedades_intelectuais (cliente_id, numero_processo, titular, status, data_deposito, data_concessao, data_vencimento, data_proxima_anuidade, data_prorrogacao, data_manifestacao, observacoes) VALUES (:cliente_id, :numero_processo, :titular, :status, :data_deposito, :data_concessao, :data_vencimento, :data_proxima_anuidade, :data_prorrogacao, :data_manifestacao, :observacoes)';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($this->dadosComuns($data));
        return (int)$this->conn->lastInsertId();
    }

    public function update(array $data): bool
    {
        $sql = 'UPDATE propriedades_intelectuais SET cliente_id = :cliente_id, numero_processo = :numero_processo, titular = :titular, status = :status, data_deposito = :data_deposito, data_concessao = :data_concessao, data_vencimento = :data_vencimento, data_proxima_anuidade = :data_proxima_anuidade, data_prorrogacao = :data_prorrogacao, data_manifestacao = :data_manifestacao, observacoes = :observacoes WHERE id = :id';
        $dados = $this->dadosComuns($data);
        $dados['id'] = (int)$data['id'];
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($dados);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM propriedades_intelectuais WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function findById(int $id, ?int $usuarioId = null): array|false
    {
        $sql = "SELECT pi.*, CASE WHEN m.id IS NOT NULL THEN 'marca' ELSE 'patente' END tipo, c.nome cliente_nome, c.usuario_id FROM propriedades_intelectuais pi INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE pi.id = :id";
        $params = ['id' => $id];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getAll(?int $usuarioId = null): array
    {
        $sql = "SELECT CASE WHEN m.id IS NOT NULL THEN 'marca' ELSE 'patente' END tipo, pi.id, pi.numero_processo, pi.titular, c.nome cliente_nome FROM propriedades_intelectuais pi INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' WHERE c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' ORDER BY cliente_nome, numero_processo';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function buscarCarteirasPorProcesso(string $numeroProcesso): array
    {
        $numeroProcesso = preg_replace('/\D/', '', $numeroProcesso);
        $sql = "SELECT c.usuario_id, pi.id propriedade_intelectual_id FROM propriedades_intelectuais pi INNER JOIN clientes c ON pi.cliente_id = c.id WHERE REPLACE(REPLACE(REPLACE(pi.numero_processo, '.', ''), '-', ''), '/', '') = :numero";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['numero' => $numeroProcesso]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function dadosComuns(array $data): array
    {
        $nullable = fn(string $campo) => ($data[$campo] ?? null) !== '' ? ($data[$campo] ?? null) : null;
        return [
            'cliente_id' => (int)$data['cliente_id'],
            'numero_processo' => $data['numero_processo'],
            'titular' => $data['titular'],
            'status' => $data['status'],
            'data_deposito' => $data['data_deposito'],
            'data_concessao' => $nullable('data_concessao'),
            'data_vencimento' => $nullable('data_vencimento'),
            'data_proxima_anuidade' => $nullable('data_proxima_anuidade'),
            'data_prorrogacao' => $nullable('data_prorrogacao'),
            'data_manifestacao' => $nullable('data_manifestacao'),
            'observacoes' => $nullable('observacoes')
        ];
    }
}
