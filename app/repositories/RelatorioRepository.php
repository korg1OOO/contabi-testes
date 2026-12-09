<?php
namespace app\repositories;

use app\database\ConnectionFactory;
use PDO;

class RelatorioRepository
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = ConnectionFactory::getConnection();
    }

    public function gerar(string $tipo, ?int $usuarioId, array $filtros): array
    {
        return match ($tipo) {
            'marcas_cliente' => $this->marcasPorCliente($usuarioId, $filtros),
            'patentes_cliente' => $this->patentesPorCliente($usuarioId, $filtros),
            'vencimentos' => $this->vencimentos($usuarioId, $filtros),
            'situacao_processos' => $this->situacaoProcessos($usuarioId, $filtros),
            default => []
        };
    }

    public function temProcessosAtivos(
        ?int $usuarioId,
        array $filtros = []
    ): bool {
        $sql = "SELECT COUNT(*)
                FROM (
                    SELECT c.usuario_id, c.id AS cliente_id
                    FROM marcas m
                    INNER JOIN propriedades_intelectuais pi ON m.id = pi.id
                    INNER JOIN clientes c ON pi.cliente_id = c.id
                    WHERE pi.status IN ('Em análise', 'Concedida')
                    UNION ALL
                    SELECT c.usuario_id, c.id AS cliente_id
                    FROM patentes p
                    INNER JOIN propriedades_intelectuais pi ON p.id = pi.id
                    INNER JOIN clientes c ON pi.cliente_id = c.id
                    WHERE pi.status IN ('Depositada', 'Em exame', 'Concedida')
                ) processos_ativos
                WHERE 1 = 1";
        $params = [];

        if ($usuarioId !== null) {
            $sql .= ' AND usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }

        if (!empty($filtros['cliente_id'])) {
            $sql .= ' AND cliente_id = :cliente_id';
            $params['cliente_id'] = (int) $filtros['cliente_id'];
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return (int) $stmt->fetchColumn() > 0;
    }

    private function marcasPorCliente(?int $usuarioId, array $filtros): array
    {
        $sql = "SELECT c.nome AS cliente, c.cpf_cnpj AS documento, pi.numero_processo AS processo, pi.titular AS titular, m.classe_nice AS classe, pi.status AS status, DATE_FORMAT(pi.data_deposito, '%d/%m/%Y') AS deposito FROM marcas m INNER JOIN propriedades_intelectuais pi ON m.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id WHERE 1=1";
        $dados = $this->executar($sql, $usuarioId, $filtros, 'pi.data_deposito');

        return $this->formatarColunas($dados, [
            'cliente' => 'Cliente',
            'documento' => 'Documento',
            'processo' => 'Processo',
            'titular' => 'Titular',
            'classe' => 'Classe',
            'status' => 'Status',
            'deposito' => 'Depósito'
        ]);
    }

    private function patentesPorCliente(?int $usuarioId, array $filtros): array
    {
        $sql = "SELECT c.nome AS cliente, c.cpf_cnpj AS documento, pi.numero_processo AS processo, pi.titular AS titular, p.tipo_patente AS tipo, pi.status AS status, DATE_FORMAT(pi.data_deposito, '%d/%m/%Y') AS deposito FROM patentes p INNER JOIN propriedades_intelectuais pi ON p.id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id WHERE 1=1";
        $dados = $this->executar($sql, $usuarioId, $filtros, 'pi.data_deposito');

        return $this->formatarColunas($dados, [
            'cliente' => 'Cliente',
            'documento' => 'Documento',
            'processo' => 'Processo',
            'titular' => 'Titular',
            'tipo' => 'Tipo',
            'status' => 'Status',
            'deposito' => 'Depósito'
        ]);
    }

    private function vencimentos(?int $usuarioId, array $filtros): array
    {
        $sql = "SELECT c.nome AS cliente, pi.numero_processo AS processo, CASE WHEN m.id IS NOT NULL THEN 'Marca' ELSE 'Patente' END AS ativo, REPLACE(p.tipo, '_', ' ') AS tipo, DATE_FORMAT(p.data_vencimento, '%d/%m/%Y') AS vencimento, p.status AS status FROM prazos p INNER JOIN propriedades_intelectuais pi ON p.propriedade_intelectual_id = pi.id INNER JOIN clientes c ON pi.cliente_id = c.id LEFT JOIN marcas m ON m.id = pi.id WHERE 1=1";
        $dados = $this->executar($sql, $usuarioId, $filtros, 'p.data_vencimento');

        return $this->formatarColunas($dados, [
            'cliente' => 'Cliente',
            'processo' => 'Processo',
            'ativo' => 'Ativo',
            'tipo' => 'Tipo',
            'vencimento' => 'Vencimento',
            'status' => 'Status'
        ]);
    }

    private function situacaoProcessos(?int $usuarioId, array $filtros): array
    {
        $sql = "SELECT * FROM (
                    SELECT c.usuario_id, c.id AS cliente_id, c.nome AS cliente, CASE WHEN m.id IS NOT NULL THEN 'Marca' ELSE 'Patente' END AS tipo, pi.numero_processo AS processo, pi.titular AS titular, pi.status AS status, pi.data_deposito AS data_filtro
                    FROM propriedades_intelectuais pi
                    INNER JOIN clientes c ON pi.cliente_id = c.id
                    LEFT JOIN marcas m ON m.id = pi.id
                ) AS dados
                WHERE 1=1";
        $params = [];

        if ($usuarioId !== null) {
            $sql .= ' AND usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }

        if (!empty($filtros['cliente_id'])) {
            $sql .= ' AND cliente_id = :cliente_id';
            $params['cliente_id'] = (int)$filtros['cliente_id'];
        }

        if (!empty($filtros['data_inicial'])) {
            $sql .= ' AND data_filtro >= :data_inicial';
            $params['data_inicial'] = $filtros['data_inicial'];
        }

        if (!empty($filtros['data_final'])) {
            $sql .= ' AND data_filtro <= :data_final';
            $params['data_final'] = $filtros['data_final'];
        }

        $sql .= ' ORDER BY cliente, tipo, processo';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $dados = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($dados as &$linha) {
            unset($linha['usuario_id'], $linha['cliente_id'], $linha['data_filtro']);
        }
        unset($linha);

        return $this->formatarColunas($dados, [
            'cliente' => 'Cliente',
            'tipo' => 'Tipo',
            'processo' => 'Processo',
            'titular' => 'Titular',
            'status' => 'Status'
        ]);
    }

    private function executar(string $sql, ?int $usuarioId, array $filtros, string $campoData): array
    {
        $params = [];

        if ($usuarioId !== null) {
            $sql .= ' AND c.usuario_id = :usuario_id';
            $params['usuario_id'] = $usuarioId;
        }

        if (!empty($filtros['cliente_id'])) {
            $sql .= ' AND c.id = :cliente_id';
            $params['cliente_id'] = (int)$filtros['cliente_id'];
        }

        if (!empty($filtros['data_inicial'])) {
            $sql .= ' AND ' . $campoData . ' >= :data_inicial';
            $params['data_inicial'] = $filtros['data_inicial'];
        }

        if (!empty($filtros['data_final'])) {
            $sql .= ' AND ' . $campoData . ' <= :data_final';
            $params['data_final'] = $filtros['data_final'];
        }

        $sql .= ' ORDER BY c.nome';
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function formatarColunas(array $dados, array $colunas): array
    {
        $resultado = [];

        foreach ($dados as $linha) {
            $formatada = [];

            foreach ($colunas as $origem => $titulo) {
                $formatada[$titulo] = $linha[$origem] ?? '';
            }

            $resultado[] = $formatada;
        }

        return $resultado;
    }
}
