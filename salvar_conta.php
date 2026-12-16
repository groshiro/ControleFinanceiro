<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)$_SESSION['usuario_id'];
$dados = json_decode(file_get_contents('php://input'), true);

$nome      = trim($dados['nome'] ?? '');
$tipoConta = trim($dados['tipo_conta'] ?? 'Conta Corrente');
$saldo     = (float)($dados['saldo_atual'] ?? 0);

if ($nome === '') {
    http_response_code(400);
    echo json_encode(['erro' => 'Informe o nome do banco/conta.']);
    exit;
}

if (!in_array($tipoConta, ['Conta Corrente', 'CDB', 'Poupança', "Previdência Privada"], true)) {
    $tipoConta = 'Conta Corrente';
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO contas_bancarias (usuario_id, nome, tipo_conta, saldo_atual, ativo)
        VALUES (:usuario_id, :nome, :tipo_conta, :saldo, TRUE)
        RETURNING id
    ");
    $stmt->execute([
        ':usuario_id' => $usuarioId,
        ':nome'       => $nome,
        ':tipo_conta' => $tipoConta,
        ':saldo'      => $saldo
    ]);

    echo json_encode(['sucesso' => true, 'id' => $stmt->fetchColumn()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => $e->getMessage()]);
}
