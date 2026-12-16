<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$dados = json_decode(file_get_contents('php://input'), true);

try {
    $pdo->beginTransaction();

    if (!empty($dados['cartao_id']) && isset($dados['limite_total']) && $dados['limite_total'] !== '') {
        $stmt = $pdo->prepare("
            UPDATE cartoes
            SET limite_total = :limite,
                dia_fechamento = COALESCE(:fechamento, dia_fechamento),
                dia_vencimento = COALESCE(:vencimento, dia_vencimento)
            WHERE id = :id AND usuario_id = :usuario_id
        ");
        $stmt->execute([
            ':limite'     => (float)$dados['limite_total'],
            ':fechamento' => !empty($dados['dia_fechamento']) ? (int)$dados['dia_fechamento'] : null,
            ':vencimento' => !empty($dados['dia_vencimento']) ? (int)$dados['dia_vencimento'] : null,
            ':id'         => (int)$dados['cartao_id'],
            ':usuario_id' => $usuarioId
        ]);
    }

    if (!empty($dados['conta_id'])) {
        $nomeConta = trim($dados['conta_nome'] ?? '');
        $tipoConta = trim($dados['conta_tipo'] ?? '');
        $temSaldo  = isset($dados['saldo_atual']) && $dados['saldo_atual'] !== '';

        if (!in_array($tipoConta, ['Conta Corrente', 'CDB', 'Poupança', "Previdência Privada"], true)) {
            $tipoConta = null;
        }

        if ($nomeConta !== '' || $tipoConta !== null || $temSaldo) {
            $stmt = $pdo->prepare("
                UPDATE contas_bancarias
                SET nome        = COALESCE(NULLIF(:nome, ''), nome),
                    tipo_conta  = COALESCE(:tipo_conta, tipo_conta),
                    saldo_atual = CASE WHEN :tem_saldo THEN :saldo ELSE saldo_atual END
                WHERE id = :id AND usuario_id = :usuario_id
            ");
            $stmt->execute([
                ':nome'       => $nomeConta,
                ':tipo_conta' => $tipoConta,
                ':tem_saldo'  => $temSaldo ? 'true' : 'false',
                ':saldo'      => $temSaldo ? (float)$dados['saldo_atual'] : 0,
                ':id'         => (int)$dados['conta_id'],
                ':usuario_id' => $usuarioId
            ]);
        }
    }

    $pdo->commit();
    echo json_encode(['sucesso' => true]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}
