<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança: Apenas usuários logados podem acessar seu próprio histórico
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'usuario') {
    http_response_code(403); // Forbidden
    echo json_encode(['status' => 'error', 'message' => 'Acesso não autorizado.']);
    exit;
}

// Pega o ID do usuário diretamente da sessão para segurança
$usuario_id = $_SESSION['user_id'];

try {
    // Busca o histórico de testes do usuário, juntando com o nome do simulado
    $sql = "SELECT 
                ht.pontuacao, 
                ht.data_realizacao, 
                s.titulo AS simulado_titulo 
            FROM historico_testes AS ht
            JOIN simulados AS s ON ht.simulado_id = s.id
            WHERE ht.usuario_id = ?
            ORDER BY ht.data_realizacao DESC"; // Ordena pelos mais recentes primeiro
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id]);
    $historico = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($historico);

} catch (PDOException $e) {
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erro ao buscar o histórico de simulados.']);
}
?>
