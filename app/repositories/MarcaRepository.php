<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use app\helpers\SimilaridadeHelper;
use PDO;

class MarcaRepository
{
    private const SELECT_MARCA = 'SELECT pi.*, m.classe_nice, m.data_renovacao, m.data_oposicao, m.apresentacao FROM marcas m INNER JOIN propriedades_intelectuais pi ON m.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id';

    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function getAll(?int $usuarioId = null): array
    {
        $sql = self::SELECT_MARCA . ' WHERE 1=1';
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' ORDER BY pi.data_deposito DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllByCliente(int $clienteId, ?int $usuarioId = null): array
    {
        $sql = self::SELECT_MARCA . ' WHERE pi.cliente_id = :cliente_id';
        $params = ['cliente_id' => $clienteId];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' ORDER BY pi.data_deposito DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $id, ?int $usuarioId = null): array|false
    {
        $sql = self::SELECT_MARCA . ' WHERE m.id = :id';
        $params = ['id' => $id];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function save(array $data): int
    {
        $transacaoPropria = !$this->conn->inTransaction();
        if ($transacaoPropria) {
            $this->conn->beginTransaction();
        }
        try {
            $id = (new PropriedadeIntelectualRepository())->save($data);
            $stmt = $this->conn->prepare('INSERT INTO marcas (id, classe_nice, data_renovacao, data_oposicao, apresentacao) VALUES (:id, :classe_nice, :data_renovacao, :data_oposicao, :apresentacao)');
            $stmt->execute($this->dadosEspecificos($data, $id));
            if ($transacaoPropria) {
                $this->conn->commit();
            }
            return $id;
        } catch (\Throwable $e) {
            if ($transacaoPropria && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function update(array $data, ?int $usuarioId = null): bool
    {
        if (!$this->findById((int)$data['id'], $usuarioId)) {
            return false;
        }
        $transacaoPropria = !$this->conn->inTransaction();
        if ($transacaoPropria) {
            $this->conn->beginTransaction();
        }
        try {
            (new PropriedadeIntelectualRepository())->update($data);
            $stmt = $this->conn->prepare('UPDATE marcas SET classe_nice = :classe_nice, data_renovacao = :data_renovacao, data_oposicao = :data_oposicao, apresentacao = :apresentacao WHERE id = :id');
            $stmt->execute($this->dadosEspecificos($data, (int)$data['id']));
            if ($transacaoPropria) {
                $this->conn->commit();
            }
            return true;
        } catch (\Throwable $e) {
            if ($transacaoPropria && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $id, ?int $usuarioId = null): bool
    {
        if (!$this->findById($id, $usuarioId)) {
            return false;
        }
        return (new PropriedadeIntelectualRepository())->delete($id);
    }

    public function buscarMarcasSimilares(string $termo, int $classeNice, ?int $usuarioId = null, float $limite = 70): array
    {
        $sql = 'SELECT pi.*, m.classe_nice, m.data_renovacao, m.data_oposicao, m.apresentacao, c.nome AS nome_cliente FROM marcas m INNER JOIN propriedades_intelectuais pi ON m.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id WHERE m.classe_nice = :classe_nice';
        $params = ['classe_nice' => $classeNice];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $resultados = [];
        foreach ($stmt->fetchAll() as $marca) {
            $similaridade = SimilaridadeHelper::textual($termo, $marca['titular']);
            if ($similaridade >= $limite) {
                $marca['similaridade'] = $similaridade;
                $resultados[] = $marca;
            }
        }
        usort($resultados, fn(array $a, array $b) => $b['similaridade'] <=> $a['similaridade']);
        return $resultados;
    }

    public function findByNumeroProcessoAndUsuario(string $numeroProcesso, int $usuarioId): ?array
    {
        $numeroNormalizado = preg_replace('/\D/', '', $numeroProcesso);
        if ($numeroNormalizado === '') {
            return null;
        }

        $sql = self::SELECT_MARCA . "
                WHERE c.usuario_id = :usuario_id
                  AND (
                    pi.numero_processo = :numero_processo
                    OR REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(UPPER(pi.numero_processo), 'BR', ''), ' ', ''), '.', ''), '-', ''), '/', ''), '\t', '') = :numero_normalizado
                  )
                LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'numero_processo' => $numeroProcesso,
            'numero_normalizado' => $numeroNormalizado,
            'usuario_id' => $usuarioId
        ]);
        return $stmt->fetch() ?: null;
    }

    public function processoExisteParaUsuario(string $numeroProcesso, int $usuarioId, ?int $ignorarId = null): bool
    {
        $sql = 'SELECT 1 FROM marcas m INNER JOIN propriedades_intelectuais pi ON m.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id WHERE pi.numero_processo = :numero_processo AND c.usuario_id = :usuario_id';
        $params = ['numero_processo' => $numeroProcesso, 'usuario_id' => $usuarioId];
        if ($ignorarId !== null) {
            $sql .= ' AND m.id <> :ignorar_id';
            $params['ignorar_id'] = $ignorarId;
        }
        $sql .= ' LIMIT 1';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    public function getConnection(): PDO
    {
        return $this->conn;
    }

    private function dadosEspecificos(array $data, int $id): array
    {
        return [
            'id' => $id,
            'classe_nice' => $data['classe_nice'],
            'data_renovacao' => $data['data_renovacao'] ?? null,
            'data_oposicao' => $data['data_oposicao'] ?? null,
            'apresentacao' => ($data['apresentacao'] ?? '') !== '' ? $data['apresentacao'] : null
        ];
    }
}
