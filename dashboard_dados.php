<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$mes = $_GET['mes'] ?? date('Y-m-01');

// 1. Limites e dívida comprometida por cartão (apenas do usuário logado)
// Para lançamentos recorrentes (recorrente_fixo = TRUE), compromete apenas até o mês selecionado
$stmtCartoes = $pdo->prepare("
    SELECT 
        c.id,
        c.nome,
        c.limite_total,
        c.dia_fechamento,
        c.dia_vencimento,
        c.cor_hex,
        COALESCE(
            SUM(pm.valor_parcela) FILTER (
                WHERE pm.pago = FALSE
                  AND (
                      COALESCE(lm.recorrente_fixo, FALSE) = FALSE
                      OR pm.mes_referencia <= :mes
                  )
            ),
            0.00
        ) AS limite_utilizado,
        (
            c.limite_total - COALESCE(
                SUM(pm.valor_parcela) FILTER (
                    WHERE pm.pago = FALSE
                      AND (
                          COALESCE(lm.recorrente_fixo, FALSE) = FALSE
                          OR pm.mes_referencia <= :mes
                      )
                ),
                0.00
            )
        ) AS limite_disponivel,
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
        lm.is_divida_negociada,
        COALESCE(lm.recorrente_fixo, FALSE) AS recorrente_fixo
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

// 4. Fluxo de caixa, provisões de recebimento e contas bancárias (apenas do usuário logado)
// Saldo operacional considera apenas Conta Corrente; CDB fica separado como investimento à parte
$stmtSaldoCorrente = $pdo->prepare("
    SELECT COALESCE(SUM(saldo_atual), 0)
    FROM contas_bancarias
    WHERE ativo = TRUE
      AND usuario_id = :usuario_id
      AND tipo_conta = 'Conta Corrente'
");
$stmtSaldoCorrente->execute([':usuario_id' => $usuarioId]);
$saldo_bancos_atual = (float)$stmtSaldoCorrente->fetchColumn();

$stmtTotalCdb = $pdo->prepare("
    SELECT COALESCE(SUM(saldo_atual), 0)
    FROM contas_bancarias
    WHERE ativo = TRUE
      AND usuario_id = :usuario_id
      AND tipo_conta = 'CDB'
");
$stmtTotalCdb->execute([':usuario_id' => $usuarioId]);
$total_cdb = (float)$stmtTotalCdb->fetchColumn();

$stmtContas = $pdo->prepare("
    SELECT id, nome, tipo_conta, saldo_atual
    FROM contas_bancarias
    WHERE ativo = TRUE AND usuario_id = :usuario_id
    ORDER BY 
        CASE WHEN tipo_conta = 'Conta Corrente' THEN 0 ELSE 1 END,
        nome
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

$stmtProvisoesMes = $pdo->prepare("
    SELECT 
        pm.id AS parcela_id,
        lm.descricao,
        cat.nome AS tipo,
        pm.numero_parcela || '/' || lm.total_parcelas AS parcela_label,
        pm.valor_parcela,
        pm.data_vencimento,
        pm.pago
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    JOIN categorias cat ON cat.id = lm.categoria_id
    WHERE pm.mes_referencia = :mes
      AND cat.natureza = 'RECEITA'
      AND lm.usuario_id = :usuario_id
    ORDER BY pm.data_vencimento ASC, lm.descricao ASC
");
$stmtProvisoesMes->execute([
    ':mes'        => $mes,
    ':usuario_id' => $usuarioId
]);
$provisoes_recebimento = $stmtProvisoesMes->fetchAll();

// Despesas totais do mês (pagas + a pagar) e o que resta a pagar (pago = FALSE)
$total_despesas = array_sum(array_column($despesas, 'valor_parcela'));
$resta_a_pagar = 0.0;
foreach ($despesas as $d) {
    if (empty($d['pago'])) {
        $resta_a_pagar += (float)$d['valor_parcela'];
    }
}
$resta_a_pagar = round($resta_a_pagar, 2);

// 5. Cálculo mês a mês transportando o "Saldo p/ Próximo Mês" para o mês seguinte
$stmtFluxoMensal = $pdo->prepare("
    SELECT 
        TO_CHAR(pm.mes_referencia, 'YYYY-MM-01') AS mes_iso,
        TO_CHAR(pm.mes_referencia, 'MM/YYYY') AS mes_label,
        COALESCE(SUM(pm.valor_parcela) FILTER (WHERE cat.natureza = 'RECEITA'), 0.00) AS receitas_mes,
        COALESCE(SUM(pm.valor_parcela) FILTER (WHERE cat.natureza = 'DESPESA'), 0.00) AS despesas_mes,
        COALESCE(SUM(pm.valor_parcela) FILTER (WHERE cat.natureza = 'DESPESA' AND pm.pago = FALSE), 0.00) AS resta_a_pagar_mes
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    JOIN categorias cat ON cat.id = lm.categoria_id
    WHERE pm.mes_referencia >= :mes_inicio
      AND pm.mes_referencia < (:mes_inicio::date + INTERVAL '13 months')
      AND lm.usuario_id = :usuario_id
    GROUP BY pm.mes_referencia
    ORDER BY pm.mes_referencia ASC
");

$mesAtualSistema = date('Y-m-01');
$stmtFluxoMensal->execute([
    ':mes_inicio' => $mesAtualSistema,
    ':usuario_id' => $usuarioId
]);
$linhasFluxo = $stmtFluxoMensal->fetchAll();

$mapaFluxo = [];
foreach ($linhasFluxo as $row) {
    $mapaFluxo[$row['mes_iso']] = [
        'mes_label'         => $row['mes_label'],
        'receitas_mes'      => (float)$row['receitas_mes'],
        'despesas_mes'      => (float)$row['despesas_mes'],
        'resta_a_pagar_mes' => (float)$row['resta_a_pagar_mes'],
    ];
}

$saldoTransportado = $saldo_bancos_atual;
$projecao13Meses = [];
$mesSelecionadoNormalizado = date('Y-m-01', strtotime($mes));
$saldoContaCorrenteMesSelecionado = $saldo_bancos_atual;
$saldoProximoMesSelecionado = round(($saldo_bancos_atual + $total_receber) - $resta_a_pagar, 2);

$dtCursor = new DateTime($mesAtualSistema);
for ($idx = 0; $idx < 13; $idx++) {
    $chaveMes = $dtCursor->format('Y-m-01');
    $labelMes = $dtCursor->format('m/Y');

    $rec       = $mapaFluxo[$chaveMes]['receitas_mes'] ?? 0.00;
    $despTotal = $mapaFluxo[$chaveMes]['despesas_mes'] ?? 0.00;
    $restaMes  = $mapaFluxo[$chaveMes]['resta_a_pagar_mes'] ?? 0.00;

    $saldoInicialMes  = round($saldoTransportado, 2);
    $saldoRestanteMes = round($saldoInicialMes + $rec - $restaMes, 2);

    $projecao13Meses[] = [
        'mes_iso'           => $chaveMes,
        'mes_label'         => $labelMes,
        'saldo_inicial'     => $saldoInicialMes,
        'receitas_mes'      => round($rec, 2),
        'despesas_mes'      => round($despTotal, 2),
        'resta_a_pagar_mes' => round($restaMes, 2),
        'saldo_restante'    => $saldoRestanteMes,
        'transportado_prox' => $saldoRestanteMes,
        'total_mes'         => round($despTotal, 2)
    ];

    if ($chaveMes === $mesSelecionadoNormalizado) {
        $saldoContaCorrenteMesSelecionado = $saldoInicialMes;
        $saldoProximoMesSelecionado        = $saldoRestanteMes;
    }

    $saldoTransportado = $saldoRestanteMes;
    $dtCursor->modify('+1 month');
}

$saldo_bancos = ($mesSelecionadoNormalizado > $mesAtualSistema)
    ? $saldoContaCorrenteMesSelecionado
    : $saldo_bancos_atual;

$saldo_proximo_mes = round(($saldo_bancos + $total_receber) - $resta_a_pagar, 2);
$valor_disponivel  = $saldo_proximo_mes;

echo json_encode([
    'resumo' => [
        'saldo_bancos'          => $saldo_bancos,
        'saldo_bancos_atual'    => $saldo_bancos_atual,
        'total_cdb'             => $total_cdb,
        'total_receber'         => $total_receber,
        'total_despesas'        => $total_despesas,
        'resta_a_pagar'         => $resta_a_pagar,
        'saldo_proximo_mes'     => $saldo_proximo_mes,
        'valor_disponivel'      => $valor_disponivel,
        'saldo_projetado_mes' => $saldoProximoMesSelecionado
    ],
    'cartoes'               => $cartoes,
    'contas'                => $contas,
    'categorias'            => $categorias,
    'despesas'              => $despesas,
    'provisoes_recebimento' => $provisoes_recebimento,
    'projecao'              => $projecao13Meses
]);