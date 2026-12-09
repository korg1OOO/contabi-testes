<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use PDO;

class PrazoRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function getPrazosByCliente(int $clienteId): array
    {
        $stmt = $this->conn->prepare("SELECT p.* FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE c.id = :cliente_id ORDER BY p.data_vencimento ASC");
        $stmt->execute(['cliente_id' => $clienteId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getAllPrazosComProcesso(?int $usuarioId = null, array $filtros = []): array
    {
        $sql = "SELECT p.*, pi.numero_processo, pi.titular titulo, c.nome cliente_nome, CASE WHEN m.id IS NOT NULL THEN 'Marca' ELSE 'Patente' END ativo_tipo FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE 1=1";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        if (!empty($filtros['status'])) {
            $sql .= ' AND p.status = :status';
            $params['status'] = $filtros['status'];
        }
        if (!empty($filtros['periodo']) && (int)$filtros['periodo'] > 0) {
            $sql .= ' AND p.data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ' . (int)$filtros['periodo'] . ' DAY)';
        }
        if (!empty($filtros['busca'])) {
            $sql .= ' AND (pi.numero_processo LIKE :busca OR pi.titular LIKE :busca OR c.nome LIKE :busca)';
            $params['busca'] = '%' . $filtros['busca'] . '%';
        }
        $sql .= ' ORDER BY p.data_vencimento ASC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProximosPrazos(?int $usuarioId = null, int $limite = 6): array
    {
        $sql = "SELECT p.*, pi.numero_processo, pi.titular titulo, c.nome cliente_nome FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE p.status = 'pendente'";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' ORDER BY p.data_vencimento ASC LIMIT ' . max(1, $limite);
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getResumo(?int $usuarioId = null): array
    {
        $sql = "SELECT SUM(CASE WHEN p.status = 'pendente' AND p.data_vencimento < CURDATE() THEN 1 ELSE 0 END) vencidos, SUM(CASE WHEN p.status = 'pendente' AND p.data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) urgentes, SUM(CASE WHEN p.status = 'pendente' AND p.data_vencimento BETWEEN DATE_ADD(CURDATE(), INTERVAL 8 DAY) AND DATE_ADD(CURDATE(), INTERVAL 15 DAY) THEN 1 ELSE 0 END) atencao, SUM(CASE WHEN p.status = 'pendente' AND p.data_vencimento > DATE_ADD(CURDATE(), INTERVAL 15 DAY) THEN 1 ELSE 0 END) no_prazo FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE 1=1";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return array_map('intval', array_merge(['vencidos' => 0, 'urgentes' => 0, 'atencao' => 0, 'no_prazo' => 0], $resultado));
    }

    public function getAtivosDisponiveis(?int $usuarioId = null): array
    {
        return (new PropriedadeIntelectualRepository())->getAll($usuarioId);
    }

    public function findById(int $id, ?int $usuarioId = null): array|false
    {
        $sql = "SELECT p.*, pi.numero_processo, CASE WHEN m.id IS NOT NULL THEN 'marca' ELSE 'patente' END ativo_tipo FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE p.id = :id";
        $params = ['id' => $id];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function save(array $data): bool
    {
        $data['origem'] = $data['origem'] ?? 'manual';
        $stmt = $this->conn->prepare('INSERT INTO prazos (propriedade_intelectual_id, tipo, data_vencimento, data_alerta_30, data_alerta_15, data_alerta_7, status, observacoes, origem) VALUES (:propriedade_intelectual_id, :tipo, :data_vencimento, :data_alerta_30, :data_alerta_15, :data_alerta_7, :status, :observacoes, :origem)');
        return $stmt->execute($data);
    }

    public function sincronizarPrazoAtivo(
        int $propriedadeIntelectualId,
        string $tipoPrazo,
        ?string $dataVencimento
    ): void {
        $sql = "SELECT id, data_vencimento
                FROM prazos
                WHERE propriedade_intelectual_id = :ativo_id
                  AND tipo = :tipo
                  AND origem = 'ativo'
                ORDER BY id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            'ativo_id' => $propriedadeIntelectualId,
            'tipo' => $tipoPrazo
        ]);
        $prazos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($dataVencimento === null || $dataVencimento === '') {
            foreach ($prazos as $prazo) {
                $this->excluirPrazoSincronizado((int) $prazo['id']);
            }
            return;
        }

        if (!$prazos) {
            $sql = "SELECT id, data_vencimento
                    FROM prazos
                    WHERE propriedade_intelectual_id = :ativo_id
                      AND tipo = :tipo
                      AND data_vencimento = :data_vencimento
                      AND origem = 'manual'
                    ORDER BY id
                    LIMIT 1";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                'ativo_id' => $propriedadeIntelectualId,
                'tipo' => $tipoPrazo,
                'data_vencimento' => $dataVencimento
            ]);
            $prazoManual = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($prazoManual) {
                $this->conn->prepare(
                    "UPDATE prazos SET origem = 'ativo' WHERE id = :id"
                )->execute(['id' => (int) $prazoManual['id']]);
                $prazos[] = $prazoManual;
            }
        }

        if (!$prazos) {
            $this->inserirPrazoSincronizado(
                $propriedadeIntelectualId,
                $tipoPrazo,
                $dataVencimento
            );
            return;
        }

        foreach ($prazos as $prazo) {
            $prazoId = (int) $prazo['id'];

            if ($prazo['data_vencimento'] === $dataVencimento) {
                continue;
            }

            $this->removerNotificacoesDoPrazo($prazoId);
            $datasAlerta = $this->datasDeAlerta($dataVencimento);

            $this->conn->prepare(
                "UPDATE prazos
                 SET data_vencimento = :data_vencimento,
                     data_alerta_30 = :data_alerta_30,
                     data_alerta_15 = :data_alerta_15,
                     data_alerta_7 = :data_alerta_7,
                     status = 'pendente',
                     notificado = 0,
                     origem = 'ativo'
                 WHERE id = :id"
            )->execute([
                'data_vencimento' => $dataVencimento,
                'data_alerta_30' => $datasAlerta[30],
                'data_alerta_15' => $datasAlerta[15],
                'data_alerta_7' => $datasAlerta[7],
                'id' => $prazoId
            ]);
        }
    }

    private function inserirPrazoSincronizado(
        int $propriedadeIntelectualId,
        string $tipoPrazo,
        string $dataVencimento
    ): void {
        $datasAlerta = $this->datasDeAlerta($dataVencimento);

        $this->save([
            'propriedade_intelectual_id' => $propriedadeIntelectualId,
            'tipo' => $tipoPrazo,
            'data_vencimento' => $dataVencimento,
            'data_alerta_30' => $datasAlerta[30],
            'data_alerta_15' => $datasAlerta[15],
            'data_alerta_7' => $datasAlerta[7],
            'status' => 'pendente',
            'observacoes' => null,
            'origem' => 'ativo'
        ]);
    }

    private function datasDeAlerta(string $dataVencimento): array
    {
        $data = new \DateTime($dataVencimento);

        return [
            30 => (clone $data)->modify('-30 days')->format('Y-m-d'),
            15 => (clone $data)->modify('-15 days')->format('Y-m-d'),
            7 => (clone $data)->modify('-7 days')->format('Y-m-d')
        ];
    }

    private function excluirPrazoSincronizado(int $prazoId): void
    {
        $this->removerNotificacoesDoPrazo($prazoId);
        $this->conn->prepare(
            "DELETE FROM prazos WHERE id = :id AND origem = 'ativo'"
        )->execute(['id' => $prazoId]);
    }

    private function removerNotificacoesDoPrazo(int $prazoId): void
    {
        $this->conn->prepare(
            'DELETE FROM notificacoes WHERE link LIKE :link'
        )->execute([
            'link' => '%prazo_id=' . $prazoId . '&alerta=%'
        ]);
    }

    public function update(array $data, ?int $usuarioId = null): bool
    {
        $sql = "UPDATE prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id SET p.propriedade_intelectual_id = :propriedade_intelectual_id, p.tipo = :tipo, p.data_vencimento = :data_vencimento, p.data_alerta_30 = :data_alerta_30, p.data_alerta_15 = :data_alerta_15, p.data_alerta_7 = :data_alerta_7, p.status = :status, p.observacoes = :observacoes WHERE p.id = :id";
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $data['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($data);
    }

    public function alterarStatus(int $id, string $status, ?int $usuarioId = null): bool
    {
        $sql = "UPDATE prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id SET p.status = :status WHERE p.id = :id";
        $params = ['id' => $id, 'status' => $status];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id, ?int $usuarioId = null): bool
    {
        $sql = "DELETE p FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE p.id = :id";
        $params = ['id' => $id];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    public function deleteByPropriedadeIntelectual(int $propriedadeIntelectualId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM prazos WHERE propriedade_intelectual_id = :propriedade_intelectual_id');
        return $stmt->execute(['propriedade_intelectual_id' => $propriedadeIntelectualId]);
    }

    public function countPrazosCriticos(?int $usuarioId = null): int
    {
        $sql = "SELECT COUNT(*) FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE p.status = 'pendente' AND p.data_vencimento <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getPrazosCriticosDoUsuario(int $usuarioId): array
    {
        return $this->getAllPrazosComProcesso($usuarioId, ['status' => 'pendente', 'periodo' => 30]);
    }
}
