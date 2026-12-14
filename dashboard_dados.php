<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$mes = $_GET['mes'] ?? date('Y-m-01');

// 1. Limites e dívida comprometida por cartão (apenas do usuário logado)
$stmtCartoes = $pdo->prepare("
    SELECT 
        c.id,
        c.nome,
        c.limite_total,
        c.dia_fechamento,
        c.dia_vencimento,
        c.cor_hex,
        COALESCE(SUM(pm.valor_parcela) FILTER (WHERE pm.pago = FALSE), 0.00) AS limite_utilizado,
        (c.limite_total - COALESCE(SUM(pm.valor_parcela) FILTER (WHERE pm.pago = FALSE), 0.00)) AS limite_disponivel,
        COALESCE(SUM(pm.valor_parcela) FILTER (WHERE pm.mes_referencia = :mes), 0.00) AS fatura_mes_atual
    FROM cartoes c
    LEFT JOIN lancamentos_mestres lm ON lm.cartao_id = c.id AND lm.usuario_id = c.usuario_id
    LEFT JOIN parcelas_mensais pm ON pm.mestre_id = lm.id
    WHERE c.ativo = TRUE AND c.usuario_id = :usuario_id
    GROUP BY c.id, c.nome, c.limite_total, c.dia_fechamento, c.dia_vencimento, c.cor_hex
    ORDER BY limite_utilizado DESC
");
$stmtCartoes->execute([
    ':mes'        => $mes,
    ':usuario_id' => $usuarioId
]);
$cartoes = $stmtCartoes->fetchAll();

// 2. Categorias
$categorias = $pdo->query("SELECT id, nome, natureza FROM categorias ORDER BY natureza, nome")->fetchAll();

// 3. Despesas detalhadas do mês selecionado (apenas do usuário logado)
$stmtDespesas = $pdo->prepare("
    SELECT 
        pm.id AS parcela_id,
        lm.descricao,
        cat.nome AS tipo,
        c.nome AS cartao,
        pm.numero_parcela || '/' || lm.total_parcelas AS parcela_label,
        pm.valor_parcela,
        pm.data_vencimento,
        pm.pago,
        lm.is_divida_negociada
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    JOIN categorias cat ON cat.id = lm.categoria_id
    LEFT JOIN cartoes c ON c.id = lm.cartao_id AND c.usuario_id = lm.usuario_id
    WHERE pm.mes_referencia = :mes
      AND cat.natureza = 'DESPESA'
      AND lm.usuario_id = :usuario_id
    ORDER BY pm.data_vencimento ASC, c.nome ASC, lm.descricao ASC
");
$stmtDespesas->execute([
    ':mes'        => $mes,
    ':usuario_id' => $usuarioId
]);
$despesas = $stmtDespesas->fetchAll();

// 4. Fluxo de caixa e contas bancárias (apenas do usuário logado)
$stmtSaldoBancos = $pdo->prepare("
    SELECT COALESCE(SUM(saldo_atual), 0)
    FROM contas_bancarias
    WHERE ativo = TRUE AND usuario_id = :usuario_id
");
$stmtSaldoBancos->execute([':usuario_id' => $usuarioId]);
$saldo_bancos = (float)$stmtSaldoBancos->fetchColumn();

$stmtContas = $pdo->prepare("
    SELECT id, nome, tipo_conta, saldo_atual
    FROM contas_bancarias
    WHERE ativo = TRUE AND usuario_id = :usuario_id
    ORDER BY nome
");
$stmtContas->execute([':usuario_id' => $usuarioId]);
$contas = $stmtContas->fetchAll();

$stmtReceitas = $pdo->prepare("
    SELECT COALESCE(SUM(pm.valor_parcela), 0)
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    JOIN categorias cat ON cat.id = lm.categoria_id
    WHERE pm.mes_referencia = :mes
      AND cat.natureza = 'RECEITA'
      AND lm.usuario_id = :usuario_id
");
$stmtReceitas->execute([
    ':mes'        => $mes,
    ':usuario_id' => $usuarioId
]);
$total_receber = (float)$stmtReceitas->fetchColumn();

$total_despesas = array_sum(array_column($despesas, 'valor_parcela'));
$valor_disponivel = ($saldo_bancos + $total_receber) - $total_despesas;

// 5. Projeção dos próximos 6 meses (apenas do usuário logado)
$stmtProjecao = $pdo->prepare("
    SELECT 
        TO_CHAR(pm.mes_referencia, 'MM/YYYY') AS mes_label,
        SUM(pm.valor_parcela) AS total_mes
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    JOIN categorias cat ON cat.id = lm.categoria_id
    WHERE pm.mes_referencia >= :mes 
      AND pm.mes_referencia < (:mes::date + INTERVAL '13 months')
      AND cat.natureza = 'DESPESA'
      AND lm.usuario_id = :usuario_id
    GROUP BY pm.mes_referencia
    ORDER BY pm.mes_referencia ASC
");
$stmtProjecao->execute([
    ':mes'        => $mes,
    ':usuario_id' => $usuarioId
]);
$projecao = $stmtProjecao->fetchAll();

echo json_encode([
    'resumo' => [
        'saldo_bancos'     => $saldo_bancos,
        'total_receber'    => $total_receber,
        'total_despesas'   => $total_despesas,
        'valor_disponivel' => $valor_disponivel
    ],
    'cartoes'    => $cartoes,
    'contas'     => $contas,
    'categorias' => $categorias,
    'despesas'   => $despesas,
    'projecao'   => $projecao
]);