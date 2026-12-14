<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$dados = json_decode(file_get_contents('php://input'), true);
$parcela_id = (int)($dados['parcela_id'] ?? 0);

if ($parcela_id <= 0) {
    http_response_code(400);
    echo json_encode(['erro' => 'ID inválido']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE parcelas_mensais pm
        SET pago = NOT pm.pago,
            data_pagamento = CASE WHEN NOT pm.pago THEN CURRENT_DATE ELSE NULL END
        FROM lancamentos_mestres lm
        WHERE pm.id = :id
          AND lm.id = pm.mestre_id
          AND lm.usuario_id = :usuario_id
    ");
    $stmt->execute([
        ':id'         => $parcela_id,
        ':usuario_id' => $usuarioId
    ]);
    echo json_encode(['sucesso' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}