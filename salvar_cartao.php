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

$nome          = trim($dados['nome'] ?? '');
$limiteTotal   = (float)($dados['limite_total'] ?? 0);
$diaFechamento = (int)($dados['dia_fechamento'] ?? 1);
$diaVencimento = (int)($dados['dia_vencimento'] ?? 10);
$corHex        = trim($dados['cor_hex'] ?? '#3b82f6');

if ($nome === '' || $limiteTotal <= 0) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Informe o nome do cartão e um limite total maior que zero.']);
    exit;
}

if ($diaFechamento < 1 || $diaFechamento > 31 || $diaVencimento < 1 || $diaVencimento > 31) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Os dias de fechamento e vencimento devem estar entre 1 e 31.']);
    exit;
}

if (!preg_match('/^#[0-9a-fA-F]{6}$/', $corHex)) {
    $corHex = '#3b82f6';
}

try {
    $stmt = $pdo->prepare("
        INSERT INTO cartoes (usuario_id, nome, limite_total, dia_fechamento, dia_vencimento, cor_hex, ativo)
        VALUES (:usuario_id, :nome, :limite_total, :dia_fechamento, :dia_vencimento, :cor_hex, TRUE)
        RETURNING id
    ");
    $stmt->execute([
        ':usuario_id'     => $usuarioId,
        ':nome'           => $nome,
        ':limite_total'   => round($limiteTotal, 2),
        ':dia_fechamento' => $diaFechamento,
        ':dia_vencimento' => $diaVencimento,
        ':cor_hex'        => $corHex
    ]);

    $novoId = (int)$stmt->fetchColumn();
    echo json_encode(['sucesso' => true, 'cartao_id' => $novoId]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao salvar cartão: ' . $e->getMessage()]);
}