<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$dados = json_decode(file_get_contents('php://input'), true);

if (!$dados) {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados inválidos']);
    exit;
}

$descricao      = trim($dados['descricao'] ?? '');
$categoria_id   = (int)($dados['categoria_id'] ?? 1);
$cartao_id      = !empty($dados['cartao_id']) ? (int)$dados['cartao_id'] : null;
$data_compra    = new DateTime($dados['data_compra'] ?? date('Y-m-d'));
$valor_total    = (float)($dados['valor_total'] ?? 0);
$total_parcelas = max(1, (int)($dados['total_parcelas'] ?? 1));
$negociada      = !empty($dados['is_divida_negociada']);

try {
    $pdo->beginTransaction();

    // Garante que o cartão pertence ao usuário logado
    if ($cartao_id !== null) {
        $stmtValCartao = $pdo->prepare("SELECT id FROM cartoes WHERE id = :id AND usuario_id = :usuario_id AND ativo = TRUE");
        $stmtValCartao->execute([
            ':id'         => $cartao_id,
            ':usuario_id' => $usuarioId
        ]);
        if (!$stmtValCartao->fetchColumn()) {
            throw new Exception('Cartão inválido para este usuário.');
        }
    }

    // 1. Insere o lançamento mestre vinculado ao usuário
    $stmt = $pdo->prepare("
        INSERT INTO lancamentos_mestres 
        (usuario_id, descricao, categoria_id, cartao_id, data_compra, valor_total, total_parcelas, is_divida_negociada)
        VALUES (:usuario_id, :desc, :cat, :cartao, :dt, :vtotal, :parc, :neg)
        RETURNING id
    ");
    $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':desc'       => $descricao,
        ':cat'        => $categoria_id,
        ':cartao'     => $cartao_id,
        ':dt'         => $data_compra->format('Y-m-d'),
        ':vtotal'     => $valor_total,
        ':parc'       => $total_parcelas,
        ':neg'        => $negociada ? 'true' : 'false'
    ]);
    $mestre_id = $stmt->fetchColumn();

    // 2. Descobre o mês da 1ª parcela
    $mes_base = clone $data_compra;
    $mes_base->modify('first day of this month');
    $dia_venc = (int)$data_compra->format('d');

    if ($cartao_id) {
        $stmtCartao = $pdo->prepare("SELECT dia_fechamento, dia_vencimento FROM cartoes WHERE id = :id AND usuario_id = :usuario_id");
        $stmtCartao->execute([
            ':id'         => $cartao_id,
            ':usuario_id' => $usuarioId
        ]);
        $cartao = $stmtCartao->fetch();

        if ($cartao) {
            if ((int)$data_compra->format('d') >= (int)$cartao['dia_fechamento']) {
                $mes_base->modify('+1 month');
            }
            $dia_venc = (int)$cartao['dia_vencimento'];
        }
    }

    // 3. Gera todas as parcelas futuras automaticamente
    $valor_parcela = round($valor_total / $total_parcelas, 2);
    $diferenca_centavos = round($valor_total - ($valor_parcela * $total_parcelas), 2);

    $stmtParcela = $pdo->prepare("
        INSERT INTO parcelas_mensais (mestre_id, numero_parcela, mes_referencia, data_vencimento, valor_parcela)
        VALUES (:mestre, :num, :mes_ref, :dt_venc, :valor)
    ");

    for ($i = 1; $i <= $total_parcelas; $i++) {
        $mes_atual = clone $mes_base;
        $mes_atual->modify('+' . ($i - 1) . ' month');
        
        $dt_vencimento = clone $mes_atual;
        $ultimo_dia = (int)$dt_vencimento->format('t');
        $dt_vencimento->setDate(
            (int)$dt_vencimento->format('Y'),
            (int)$dt_vencimento->format('m'),
            min($dia_venc, $ultimo_dia)
        );

        $val = ($i === 1) ? ($valor_parcela + $diferenca_centavos) : $valor_parcela;

        $stmtParcela->execute([
            ':mestre'  => $mestre_id,
            ':num'     => $i,
            ':mes_ref' => $mes_atual->format('Y-m-01'),
            ':dt_venc' => $dt_vencimento->format('Y-m-d'),
            ':valor'   => $val
        ]);
    }

    $pdo->commit();
    echo json_encode(['sucesso' => true, 'mestre_id' => $mestre_id]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}