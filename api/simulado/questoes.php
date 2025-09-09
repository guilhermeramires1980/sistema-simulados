<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança: Apenas usuários logados podem buscar questões
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Acesso não autorizado.']);
    exit;
}

// Valida o ID do simulado vindo da URL
$simulado_id = $_GET['id'] ?? 0;
if (!is_numeric($simulado_id) || $simulado_id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'ID de simulado inválido.']);
    exit;
}

try {
    // 1. Busca o título do simulado
    $stmtSimulado = $pdo->prepare("SELECT titulo FROM simulados WHERE id = :id");
    $stmtSimulado->execute(['id' => $simulado_id]);
    $simulado = $stmtSimulado->fetch();

    if (!$simulado) {
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Simulado não encontrado.']);
        exit;
    }

    // 2. Busca 15 perguntas aleatórias, incluindo o novo campo 'tipo'
    $stmtPerguntas = $pdo->prepare("SELECT id, texto_pergunta, tipo FROM perguntas WHERE simulado_id = :simulado_id ORDER BY RAND() LIMIT 15");
    $stmtPerguntas->execute(['simulado_id' => $simulado_id]);
    $perguntas = $stmtPerguntas->fetchAll(PDO::FETCH_ASSOC);

    // 3. Para cada pergunta, busca suas respectivas respostas
    foreach ($perguntas as $key => $pergunta) {
        $stmtRespostas = $pdo->prepare("SELECT id, texto_resposta FROM respostas WHERE pergunta_id = :pergunta_id ORDER BY RAND()");
        $stmtRespostas->execute(['pergunta_id' => $pergunta['id']]);
        $respostas = $stmtRespostas->fetchAll(PDO::FETCH_ASSOC);
        $perguntas[$key]['respostas'] = $respostas;
    }

    $response = [
        'titulo' => $simulado['titulo'],
        'perguntas' => $perguntas
    ];
    
    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erro ao buscar questões do simulado.']);
}
?>
