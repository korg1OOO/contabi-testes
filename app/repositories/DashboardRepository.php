<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use PDO;

class DashboardRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function getMetricas(?int $usuarioId = null): array
    {
        $filtro = $usuarioId !== null ? ' WHERE c.usuario_id = :usuario_id' : '';
        $params = $usuarioId !== null ? ['usuario_id' => $usuarioId] : [];

        $clientes = $this->valor('SELECT COUNT(*) FROM clientes c' . $filtro, $params);
        $marcas = $this->valor('SELECT COUNT(*) FROM marcas m INNER JOIN propriedades_intelectuais pi ON m.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id' . $filtro, $params);
        $patentes = $this->valor('SELECT COUNT(*) FROM patentes p INNER JOIN propriedades_intelectuais pi ON p.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id' . $filtro, $params);

        return [
            'clientes' => $clientes,
            'marcas' => $marcas,
            'patentes' => $patentes,
            'processos' => $marcas + $patentes
        ];
    }

    public function getProcessosPorMes(?int $usuarioId = null): array
    {
        $sql = "SELECT DATE_FORMAT(pi.criado, '%Y-%m') mes, COUNT(*) total FROM propriedades_intelectuais pi INNER JOIN clientes c ON pi.cliente_id = c.id WHERE pi.criado >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= " GROUP BY DATE_FORMAT(pi.criado, '%Y-%m') ORDER BY mes";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatusProcessos(?int $usuarioId = null): array
    {
        $sql = 'SELECT pi.status, COUNT(*) total FROM propriedades_intelectuais pi INNER JOIN clientes c ON pi.cliente_id = c.id';
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' WHERE c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' GROUP BY pi.status ORDER BY total DESC LIMIT 8';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProcessosRecentes(?int $usuarioId = null): array
    {
        $sql = "SELECT CASE WHEN m.id IS NOT NULL THEN 'Marca' ELSE 'Patente' END tipo, pi.id, pi.numero_processo, pi.titular titulo, pi.status, c.nome cliente, pi.criado
                FROM propriedades_intelectuais pi
                INNER JOIN clientes c ON pi.cliente_id = c.id
                LEFT JOIN marcas m ON m.id = pi.id";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' WHERE c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' ORDER BY pi.criado DESC LIMIT 6';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function valor(string $sql, array $params): int
    {
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }
}
