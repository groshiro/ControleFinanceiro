<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$dados = json_decode(file_get_contents('php://input'), true);

if (!$dados) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos.']);
    exit;
}

$parcelaId       = (int)($dados['parcela_id'] ?? 0);
$mestreId        = (int)($dados['mestre_id'] ?? 0);
$descricao       = trim($dados['descricao'] ?? '');
$categoriaId     = (int)($dados['categoria_id'] ?? 0);
$cartaoId        = !empty($dados['cartao_id']) ? (int)$dados['cartao_id'] : null;
$dataVencimento  = $dados['data_vencimento'] ?? '';
$valorParcela    = (float)($dados['valor_parcela'] ?? 0);
$isNegociada     = !empty($dados['is_divida_negociada']);
$isRecorrente    = !empty($dados['is_recorrente']);
$aplicarTodas    = !empty($dados['aplicar_todas']);

if ($parcelaId <= 0 || $mestreId <= 0 || $descricao === '' || $categoriaId <= 0 || $dataVencimento === '' || $valorParcela <= 0) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Preencha todos os campos obrigatórios com valores válidos.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // Confere se a parcela e o lançamento mestre pertencem ao usuário logado
    $stmtCheck = $pdo->prepare("
        SELECT pm.id, pm.mestre_id
        FROM parcelas_mensais pm
        JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
        WHERE pm.id = :parcela_id
          AND lm.id = :mestre_id
          AND lm.usuario_id = :usuario_id
    ");
    $stmtCheck->execute([
        ':parcela_id' => $parcelaId,
        ':mestre_id'  => $mestreId,
        ':usuario_id' => $usuarioId
    ]);
    if (!$stmtCheck->fetch()) {
        throw new Exception('Lançamento não encontrado ou sem permissão.');
    }

    // Valida cartão caso informado
    if ($cartaoId !== null) {
        $stmtCartao = $pdo->prepare("
            SELECT id FROM cartoes
            WHERE id = :cartao_id AND usuario_id = :usuario_id AND ativo = TRUE
        ");
        $stmtCartao->execute([
            ':cartao_id'  => $cartaoId,
            ':usuario_id' => $usuarioId
        ]);
        if (!$stmtCartao->fetchColumn()) {
            throw new Exception('Cartão inválido para este usuário.');
        }
    }

    // Calcula mês de referência com base na data de vencimento informada
    $dtVenc = new DateTime($dataVencimento);
    $mesRefParcela = $dtVenc->format('Y-m-01');

    // Atualiza a parcela selecionada
    $stmtUpdParcela = $pdo->prepare("
        UPDATE parcelas_mensais
        SET data_vencimento = :dt_venc,
            mes_referencia  = :mes_ref,
            valor_parcela   = :valor
        WHERE id = :parcela_id
          AND mestre_id = :mestre_id
    ");
    $stmtUpdParcela->execute([
        ':dt_venc'    => $dtVenc->format('Y-m-d'),
        ':mes_ref'    => $mesRefParcela,
        ':valor'      => round($valorParcela, 2),
        ':parcela_id' => $parcelaId,
        ':mestre_id'  => $mestreId
    ]);

    // Se marcado para aplicar em todas as parcelas, atualiza o valor das demais e o total do mestre
    if ($aplicarTodas) {
        $stmtUpdTodas = $pdo->prepare("
            UPDATE parcelas_mensais
            SET valor_parcela = :valor
            WHERE mestre_id = :mestre_id
        ");
        $stmtUpdTodas->execute([
            ':valor'     => round($valorParcela, 2),
            ':mestre_id' => $mestreId
        ]);
    }

    // Recalcula valor_total do lançamento mestre a partir das parcelas existentes
    $stmtSoma = $pdo->prepare("
        SELECT COALESCE(SUM(valor_parcela), 0)
        FROM parcelas_mensais
        WHERE mestre_id = :mestre_id
    ");
    $stmtSoma->execute([':mestre_id' => $mestreId]);
    $novoTotal = (float)$stmtSoma->fetchColumn();

    // Atualiza dados do lançamento mestre
    $stmtUpdMestre = $pdo->prepare("
        UPDATE lancamentos_mestres
        SET descricao           = :descricao,
            categoria_id        = :categoria_id,
            cartao_id           = :cartao_id,
            valor_total         = :valor_total,
            recorrente_fixo     = :recorrente_fixo,
            is_divida_negociada = :is_divida_negociada
        WHERE id = :mestre_id
          AND usuario_id = :usuario_id
    ");
    $stmtUpdMestre->execute([
        ':descricao'           => $descricao,
        ':categoria_id'        => $categoriaId,
        ':cartao_id'           => $cartaoId,
        ':valor_total'         => round($novoTotal, 2),
        ':recorrente_fixo'     => $isRecorrente ? 'true' : 'false',
        ':is_divida_negociada' => $isNegociada ? 'true' : 'false',
        ':mestre_id'           => $mestreId,
        ':usuario_id'          => $usuarioId
    ]);

    $pdo->commit();
    echo json_encode(['sucesso' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}