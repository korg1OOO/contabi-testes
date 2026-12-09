<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use PDO;

class DocumentoRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function listar(?int $usuarioId): array
    {
        $sql = "SELECT d.*, c.nome cliente_nome, pi.numero_processo processo, CASE WHEN m.id IS NOT NULL THEN 'Marca' WHEN pi.id IS NOT NULL THEN 'Patente' END processo_tipo, u.nome usuario_nome
                FROM documentos d
                LEFT JOIN clientes c ON d.cliente_id = c.id
                LEFT JOIN propriedades_intelectuais pi ON d.propriedade_intelectual_id = pi.id
                LEFT JOIN marcas m ON m.id = pi.id
                LEFT JOIN usuarios u ON d.uploaded_by = u.id
                LEFT JOIN clientes cp ON pi.cliente_id = cp.id
                WHERE 1=1";
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' AND COALESCE(c.usuario_id, cp.usuario_id, d.uploaded_by) = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $sql .= ' ORDER BY d.criado DESC';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function salvar(array $dados): bool
    {
        $stmt = $this->conn->prepare('INSERT INTO documentos (propriedade_intelectual_id, cliente_id, nome_arquivo, caminho_arquivo, tipo, tamanho_bytes, uploaded_by) VALUES (:propriedade_intelectual_id, :cliente_id, :nome_arquivo, :caminho_arquivo, :tipo, :tamanho_bytes, :uploaded_by)');
        return $stmt->execute($dados);
    }

    public function buscar(int $id, ?int $usuarioId): array|false
    {
        $sql = 'SELECT d.* FROM documentos d
                LEFT JOIN clientes c ON d.cliente_id = c.id
                LEFT JOIN propriedades_intelectuais pi ON d.propriedade_intelectual_id = pi.id
                LEFT JOIN clientes cp ON pi.cliente_id = cp.id
                WHERE d.id = :id';
        $params = ['id' => $id];
        if ($usuarioId !== null) {
            $sql .= ' AND COALESCE(c.usuario_id, cp.usuario_id, d.uploaded_by) = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function excluir(int $id, ?int $usuarioId): bool
    {
        $documento = $this->buscar($id, $usuarioId);
        if (!$documento) {
            return false;
        }
        $stmt = $this->conn->prepare('DELETE FROM documentos WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
