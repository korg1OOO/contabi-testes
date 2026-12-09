<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use app\helpers\SimilaridadeHelper;
use PDO;

class PatenteRepository
{
    private const SELECT_PATENTE = 'SELECT pi.*, p.tipo_patente, p.inventores, p.resumo FROM patentes p INNER JOIN propriedades_intelectuais pi ON p.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id';

    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function getAll(?int $usuarioId = null): array
    {
        $sql = self::SELECT_PATENTE . ' WHERE 1=1';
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
        $sql = self::SELECT_PATENTE . ' WHERE pi.cliente_id = :cliente_id';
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
        $sql = self::SELECT_PATENTE . ' WHERE p.id = :id';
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
            $stmt = $this->conn->prepare('INSERT INTO patentes (id, tipo_patente, inventores, resumo) VALUES (:id, :tipo_patente, :inventores, :resumo)');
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
            $stmt = $this->conn->prepare('UPDATE patentes SET tipo_patente = :tipo_patente, inventores = :inventores, resumo = :resumo WHERE id = :id');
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

    public function buscarPatentesSimilares(string $termo, ?string $tipoPatente = null, ?int $usuarioId = null, float $limite = 70): array
    {
        $sql = 'SELECT pi.*, p.tipo_patente, p.inventores, p.resumo, c.nome AS nome_cliente FROM patentes p INNER JOIN propriedades_intelectuais pi ON p.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id WHERE 1=1';
        $params = [];
        if ($tipoPatente) {
            $sql .= ' AND p.tipo_patente = :tipo_patente';
            $params['tipo_patente'] = $tipoPatente;
        }
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $resultados = [];
        foreach ($stmt->fetchAll() as $patente) {
            $similaridade = SimilaridadeHelper::textual($termo, trim(($patente['titular'] ?? '') . ' ' . ($patente['resumo'] ?? '')));
            if ($similaridade >= $limite) {
                $patente['similaridade'] = $similaridade;
                $resultados[] = $patente;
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

        $sql = self::SELECT_PATENTE . "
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
        $sql = 'SELECT 1 FROM patentes p INNER JOIN propriedades_intelectuais pi ON p.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id WHERE pi.numero_processo = :numero_processo AND c.usuario_id = :usuario_id';
        $params = ['numero_processo' => $numeroProcesso, 'usuario_id' => $usuarioId];
        if ($ignorarId !== null) {
            $sql .= ' AND p.id <> :ignorar_id';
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
            'tipo_patente' => $data['tipo_patente'] ?? null,
            'inventores' => $data['inventores'] ?? null,
            'resumo' => $data['resumo'] ?? null
        ];
    }
}
