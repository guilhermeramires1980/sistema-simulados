<?php
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança: Apenas administradores podem acessar esta lista
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    exit;
}

try {
    // Busca todos os simulados, sem aplicar regras de permissão
    $stmt = $pdo->prepare("SELECT id, titulo, descricao FROM simulados ORDER BY titulo ASC");
    $stmt->execute();
    $simulados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($simulados);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Erro ao buscar a lista de simulados.']);
}
?>
