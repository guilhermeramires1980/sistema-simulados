<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }

try {
    $sql = "SELECT sa.id, u.nome AS usuario_nome, s.titulo AS simulado_titulo, sa.data_solicitacao
            FROM solicitacoes_acesso sa
            JOIN usuarios u ON sa.usuario_id = u.id
            JOIN simulados s ON sa.simulado_id = s.id
            WHERE sa.status = 'pendente'
            ORDER BY sa.data_solicitacao ASC";
    $stmt = $pdo->query($sql);
    $solicitacoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($solicitacoes);
} catch (PDOException $e) { http_response_code(500); }
?>
