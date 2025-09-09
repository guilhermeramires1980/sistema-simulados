<?php
// config/database.php

$host = '127.0.0.1'; // ou localhost
$db   = 'simulados_db';
$user = 'alive_simulado'; // Crie um usuário específico para a aplicação, não use o root
$pass = 't3kuBJ#$';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // Em um ambiente de produção, não exiba o erro, apenas grave em um log.
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Erro de conexão com o banco de dados.']);
    exit;
}
?>
