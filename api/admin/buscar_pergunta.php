<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }

$pergunta_id = $_GET['id'] ?? 0;
if (empty($pergunta_id)) { http_response_code(400); exit; }

try {
    // 1. Busca a pergunta, incluindo o novo campo 'tipo'
    $stmtPergunta = $pdo->prepare("SELECT id, texto_pergunta, tipo FROM perguntas WHERE id = ?");
    $stmtPergunta->execute([$pergunta_id]);
    $pergunta = $stmtPergunta->fetch(PDO::FETCH_ASSOC);

    if (!$pergunta) { http_response_code(404); echo json_encode(['message' => 'Pergunta não encontrada']); exit; }

    // 2. Busca as respostas associadas
    $stmtRespostas = $pdo->prepare("SELECT id, texto_resposta, correta FROM respostas WHERE pergunta_id = ?");
    $stmtRespostas->execute([$pergunta_id]);
    $respostas = $stmtRespostas->fetchAll(PDO::FETCH_ASSOC);

    // 3. Monta a resposta final
    $response = [
        'pergunta' => $pergunta,
        'respostas' => $respostas
    ];
    
    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Erro ao buscar dados da pergunta.']);
}
?>
