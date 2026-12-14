<?php
require_once 'auth.php';
header('Content-Type: application/json');
require_once 'connect_db.php';

$usuarioId = (int)($_SESSION['usuario_id'] ?? 0);
$dados = json_decode(file_get_contents('php://input'), true);

if (!$dados || $usuarioId <= 0) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Requisição inválida.']);
    exit;
}

$novoLogin   = trim($dados['novo_login'] ?? '');
$senhaAtual  = (string)($dados['senha_atual'] ?? '');
$novaSenha   = (string)($dados['nova_senha'] ?? '');
$confirmaPwd = (string)($dados['confirma_senha'] ?? '');

if ($novoLogin === '' || $senhaAtual === '') {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'Informe o login e a senha atual.']);
    exit;
}

if ($novaSenha !== '' && $novaSenha !== $confirmaPwd) {
    http_response_code(400);
    echo json_encode(['sucesso' => false, 'erro' => 'A nova senha e a confirmação não conferem.']);
    exit;
}

try {
    // Ajuste "login" e "senha_hash" se os nomes das colunas na sua tabela usuarios forem diferentes
    $stmt = $pdo->prepare("SELECT id, login, senha_hash FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $usuarioId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        http_response_code(404);
        echo json_encode(['sucesso' => false, 'erro' => 'Usuário não encontrado.']);
        exit;
    }

    $hashArmazenado = (string)($usuario['senha_hash'] ?? '');
    $senhaValida = password_verify($senhaAtual, $hashArmazenado)
        || ($hashArmazenado !== '' && hash_equals($hashArmazenado, $senhaAtual));

    if (!$senhaValida) {
        http_response_code(401);
        echo json_encode(['sucesso' => false, 'erro' => 'Senha atual incorreta.']);
        exit;
    }

    // Garante que nenhum outro usuário já utilize o novo login
    $stmtDup = $pdo->prepare("SELECT id FROM usuarios WHERE login = :login AND id <> :id");
    $stmtDup->execute([
        ':login' => $novoLogin,
        ':id'    => $usuarioId
    ]);
    if ($stmtDup->fetchColumn()) {
        http_response_code(409);
        echo json_encode(['sucesso' => false, 'erro' => 'Este login já está em uso por outro usuário.']);
        exit;
    }

    if ($novaSenha !== '') {
        if (strlen($novaSenha) < 6) {
            http_response_code(400);
            echo json_encode(['sucesso' => false, 'erro' => 'A nova senha deve ter pelo menos 6 caracteres.']);
            exit;
        }

        $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);
        $stmtUpd = $pdo->prepare("
            UPDATE usuarios
            SET login = :login, senha_hash = :senha_hash
            WHERE id = :id
        ");
        $stmtUpd->execute([
            ':login'      => $novoLogin,
            ':senha_hash' => $novoHash,
            ':id'         => $usuarioId
        ]);
    } else {
        $stmtUpd = $pdo->prepare("
            UPDATE usuarios
            SET login = :login
            WHERE id = :id
        ");
        $stmtUpd->execute([
            ':login' => $novoLogin,
            ':id'    => $usuarioId
        ]);
    }

    $_SESSION['usuario_login'] = $novoLogin;

    echo json_encode([
        'sucesso'  => true,
        'mensagem' => 'Login e senha atualizados com sucesso!'
    ]);
} catch (PDOException $e) {
    error_log('Erro ao alterar credenciais: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['sucesso' => false, 'erro' => 'Erro ao atualizar credenciais no banco de dados.']);
}