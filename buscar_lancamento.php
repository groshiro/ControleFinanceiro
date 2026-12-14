<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$parcela_id = (int)($_GET['parcela_id'] ?? 0);

if ($parcela_id <= 0) {
    http_response_code(400);
    echo json_encode(['erro' => 'Parcela inválida']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        pm.id AS parcela_id,
        pm.mestre_id,
        pm.numero_parcela,
        pm.data_vencimento,
        pm.valor_parcela,
        pm.pago,
        lm.descricao,
        lm.categoria_id,
        lm.cartao_id,
        lm.total_parcelas,
        lm.is_divida_negociada
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    WHERE pm.id = :id AND lm.usuario_id = :usuario_id
");
$stmt->execute([
    ':id'         => $parcela_id,
    ':usuario_id' => $usuarioId
]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    echo json_encode(['erro' => 'Lançamento não encontrado']);
    exit;
}

echo json_encode(['sucesso' => true, 'lancamento' => $item]);