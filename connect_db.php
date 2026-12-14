<?php
$host = getenv('DB_HOST') ?: 'dpg-dcfjd4mtlv9c73dolmeg-a.virginia-postgres.render.com';
$db   = getenv('DB_NAME') ?: 'controle_financeiro_kth2';
$user = getenv('DB_USER') ?: 'controle_financeiro_kth2_user';
$pass = getenv('DB_PASS') ?: '8EKalIDIvXCcbUWupL3QKVYzHkvQ7o1e';
$port = getenv('DB_PORT') ?: '5432';

$dsn = "pgsql:host=$host;port=$port;dbname=$db;sslmode=require";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Falha na conexão: ' . $e->getMessage()]);
    exit;
}
