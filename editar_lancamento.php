<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$dados = json_decode(file_get_contents('php://input'), true);

$parcela_id     = (int)($dados['parcela_id'] ?? 0);
$mestre_id      = (int)($dados['mestre_id'] ?? 0);
$descricao      = trim($dados['descricao'] ?? '');
$categoria_id   = (int)($dados['categoria_id'] ?? 1);
$cartao_id      = !empty($dados['cartao_id']) ? (int)$dados['cartao_id'] : null;
$data_venc      = $dados['data_vencimento'] ?? date('Y-m-d');
$valor_parcela  = (float)($dados['valor_parcela'] ?? 0);
$negociada      = !empty($dados['is_divida_negociada']);
$aplicar_todas  = !empty($dados['aplicar_todas']);

if ($parcela_id <= 0 || $mestre_id <= 0 || $descricao === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Dados incompletos para edição']);
    exit;
}

try {
    $pdo->beginTransaction();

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

    $stmtMestre = $pdo->prepare("
        UPDATE lancamentos_mestres
        SET descricao = :desc,
            categoria_id = :cat,
            cartao_id = :cartao,
            is_divida_negociada = :neg
        WHERE id = :mestre_id AND usuario_id = :usuario_id
    ");
    $stmtMestre->execute([
        ':desc'       => $descricao,
        ':cat'        => $categoria_id,
        ':cartao'     => $cartao_id,
        ':neg'        => $negociada ? 'true' : 'false',
        ':mestre_id'  => $mestre_id,
        ':usuario_id' => $usuarioId
    ]);

    if ($aplicar_todas) {
        $stmtAll = $pdo->prepare("
            UPDATE parcelas_mensais pm
            SET valor_parcela = :valor
            FROM lancamentos_mestres lm
            WHERE pm.mestre_id = :mestre_id
              AND lm.id = pm.mestre_id
              AND lm.usuario_id = :usuario_id
        ");
        $stmtAll->execute([
            ':valor'      => $valor_parcela,
            ':mestre_id'  => $mestre_id,
            ':usuario_id' => $usuarioId
        ]);

        $stmtOne = $pdo->prepare("
            UPDATE parcelas_mensais pm
            SET data_vencimento = :dt_venc
            FROM lancamentos_mestres lm
            WHERE pm.id = :parcela_id
              AND lm.id = pm.mestre_id
              AND lm.usuario_id = :usuario_id
        ");
        $stmtOne->execute([
            ':dt_venc'    => $data_venc,
            ':parcela_id' => $parcela_id,
            ':usuario_id' => $usuarioId
        ]);
    } else {
        $stmtParc = $pdo->prepare("
            UPDATE parcelas_mensais pm
            SET data_vencimento = :dt_venc,
                valor_parcela = :valor
            FROM lancamentos_mestres lm
            WHERE pm.id = :parcela_id
              AND lm.id = pm.mestre_id
              AND lm.usuario_id = :usuario_id
        ");
        $stmtParc->execute([
            ':dt_venc'    => $data_venc,
            ':valor'      => $valor_parcela,
            ':parcela_id' => $parcela_id,
            ':usuario_id' => $usuarioId
        ]);
    }

    $pdo->commit();
    echo json_encode(['sucesso' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}