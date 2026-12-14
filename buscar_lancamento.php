<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$parcelaId = (int)($_GET['parcela_id'] ?? 0);

if ($parcelaId <= 0) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Parcela inválida.']);
    exit;
}

$stmt = $pdo->prepare("
    SELECT 
        pm.id AS parcela_id,
        pm.mestre_id,
        pm.mes_referencia,
        pm.data_vencimento,
        pm.valor_parcela,
        pm.pago,
        lm.descricao,
        lm.categoria_id,
        lm.cartao_id,
        lm.is_divida_negociada,
        COALESCE(lm.recorrente_fixo, FALSE) AS recorrente_fixo
    FROM parcelas_mensais pm
    JOIN lancamentos_mestres lm ON lm.id = pm.mestre_id
    WHERE pm.id = :parcela_id
      AND lm.usuario_id = :usuario_id
");
$stmt->execute([
    ':parcela_id' => $parcelaId,
    ':usuario_id' => $usuarioId
]);
$lancamento = $stmt->fetch();

if (!$lancamento) {
    http_response_code(404);
    echo json_encode(['sucesso' => false, 'erro' => 'Lançamento não encontrado.']);
    exit;
}

echo json_encode([
    'sucesso'    => true,
    'lancamento' => $lancamento
]);