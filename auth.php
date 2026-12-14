<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['usuario_id'])) {
    // Se for requisição da API (JSON), retorna erro 401
    if (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['erro' => 'Sessão expirada. Faça login novamente.']);
        exit;
    }

    // Se for acesso direto pelo navegador, redireciona para o login
    header('Location: login.php');
    exit;
}