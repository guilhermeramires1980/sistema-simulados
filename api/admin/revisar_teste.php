<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }

$historico_id = $_GET['id'] ?? 0;
if (empty($historico_id)) { http_response_code(400); exit; }

try {
    // 1. Busca os detalhes gerais do teste (quem fez, qual simulado, pontuação)
    $stmtInfo = $pdo->prepare("
        SELECT u.nome AS usuario_nome, s.titulo AS simulado_titulo, ht.pontuacao
        FROM historico_testes ht
        JOIN usuarios u ON ht.usuario_id = u.id
        JOIN simulados s ON ht.simulado_id = s.id
        WHERE ht.id = ?");
    $stmtInfo->execute([$historico_id]);
    $info_teste = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    if (!$info_teste) { http_response_code(404); echo json_encode(['message' => 'Histórico de teste não encontrado.']); exit; }

    // 2. Busca as perguntas e as respostas dadas pelo usuário neste teste
    $stmtRevisao = $pdo->prepare("
        SELECT
            p.id AS pergunta_id,
            p.texto_pergunta,
            ru.resposta_id AS resposta_usuario_id
        FROM respostas_usuarios ru
        JOIN perguntas p ON ru.pergunta_id = p.id
        WHERE ru.historico_id = ?
    ");
    $stmtRevisao->execute([$historico_id]);
    $revisao_perguntas = $stmtRevisao->fetchAll(PDO::FETCH_ASSOC);

    // 3. Para cada pergunta, busca todas as alternativas possíveis e anexa à resposta
    foreach ($revisao_perguntas as $key => $pergunta) {
        $stmtAlternativas = $pdo->prepare("SELECT id, texto_resposta, correta FROM respostas WHERE pergunta_id = ?");
        $stmtAlternativas->execute([$pergunta['pergunta_id']]);
        $alternativas = $stmtAlternativas->fetchAll(PDO::FETCH_ASSOC);
        $revisao_perguntas[$key]['alternativas'] = $alternativas;
    }

    $response = [
        'info' => $info_teste,
        'revisao' => $revisao_perguntas
    ];
    
    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['message' => 'Erro ao buscar dados da revisão.']);
}
?>
