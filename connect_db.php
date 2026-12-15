<?php
$host = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '');
$db   = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? '');
$user = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? '');
$pass = getenv('DB_PASS') ?: ($_ENV['DB_PASS'] ?? '');
$port = getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '5432');

if ($host === '' || $db === '' || $user === '' || $pass === '' || $port === '') {
    http_response_code(500);
    error_log('Variáveis de ambiente do banco de dados não configuradas.');
    echo json_encode(['erro' => 'Erro interno de configuração do servidor.']);
    exit;
}

$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    error_log('Falha na conexão PDO: ' . $e->getMessage());
    echo json_encode(['erro' => 'Falha na conexão com o banco de dados.']);
    exit;
}
