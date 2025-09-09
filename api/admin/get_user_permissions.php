<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }

$usuario_id = $_GET['usuario_id'] ?? 0;
if (empty($usuario_id)) { http_response_code(400); exit; }

try {
    // 1. Busca todos os simulados disponíveis
    $stmtTodos = $pdo->query("SELECT id, titulo FROM simulados ORDER BY titulo ASC");
    $todos_simulados = $stmtTodos->fetchAll(PDO::FETCH_ASSOC);

    // 2. Busca as permissões atuais do usuário
    $stmtPermissoes = $pdo->prepare("SELECT simulado_id FROM usuario_simulado_permissao WHERE usuario_id = ?");
    $stmtPermissoes->execute([$usuario_id]);
    $permissoes_atuais = $stmtPermissoes->fetchAll(PDO::FETCH_COLUMN, 0); // Retorna apenas a coluna simulado_id

    echo json_encode([
        'todos_simulados' => $todos_simulados,
        'permissoes_usuario' => $permissoes_atuais
    ]);

} catch (PDOException $e) { http_response_code(500); }
?>
