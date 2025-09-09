<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança: Apenas administradores logados podem acessar esta funcionalidade
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Acesso não autorizado.']);
    exit;
}

// Valida o ID do simulado vindo da URL
$simulado_id = $_GET['simulado_id'] ?? 0;
if (!is_numeric($simulado_id) || $simulado_id <= 0) {
    http_response_code(400); // Bad Request
    echo json_encode(['status' => 'error', 'message' => 'ID de simulado inválido.']);
    exit;
}

try {
    // Busca as perguntas do simulado especificado
    $stmt = $pdo->prepare("SELECT id, texto_pergunta FROM perguntas WHERE simulado_id = :simulado_id ORDER BY id ASC");
    $stmt->execute(['simulado_id' => $simulado_id]);
    $perguntas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($perguntas);

} catch (PDOException $e) {
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erro ao buscar as perguntas do simulado.']);
}
?>
