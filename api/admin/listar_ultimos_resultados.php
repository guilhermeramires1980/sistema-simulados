<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Verifica se o usuário é admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['message' => 'Acesso negado.']);
    exit;
}

try {
    // Pega o termo de busca (nome do simulado) da URL, se existir
    $termo_busca = $_GET['termo_busca'] ?? '';

    // Base da consulta SQL
    $sql = "SELECT 
                ht.id, 
                ht.pontuacao, 
                ht.data_realizacao, 
                s.titulo AS simulado_titulo,
                u.nome AS usuario_nome
            FROM historico_testes AS ht
            JOIN simulados AS s ON ht.simulado_id = s.id
            JOIN usuarios AS u ON ht.usuario_id = u.id";
    
    $params = [];

    // Se um termo de busca foi enviado, adiciona o filtro
    if (!empty($termo_busca)) {
        $sql .= " WHERE s.titulo LIKE ?";
        $params[] = '%' . $termo_busca . '%';
    }

    // Adiciona a ordenação
    $sql .= " ORDER BY ht.data_realizacao DESC";

    // Se NENHUM filtro foi aplicado, limita aos últimos 5 resultados.
    if (empty($termo_busca)) {
        $sql .= " LIMIT 5";
    }
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($resultados);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Erro ao buscar os resultados.']);
}
?>
