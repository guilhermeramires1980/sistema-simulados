<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    exit;
}

// Pega o ID do usuário, que é sempre obrigatório
$usuario_id = $_GET['usuario_id'] ?? 0;
if (empty($usuario_id)) {
    http_response_code(400);
    exit;
}

try {
    // --- LÓGICA DE BUSCA APLICADA AQUI ---

    // Parâmetros de filtro que podem vir da sua página de busca
    $termo_busca = $_GET['termo_busca'] ?? ''; // Ex: busca pelo título do simulado

    // Início da consulta SQL
    $sql = "SELECT 
                ht.id, 
                ht.pontuacao, 
                ht.data_realizacao, 
                s.titulo AS simulado_titulo 
            FROM historico_testes AS ht
            JOIN simulados AS s ON ht.simulado_id = s.id
            WHERE ht.usuario_id = ?";
    
    $params = [$usuario_id];

    // Se um termo de busca foi enviado, adiciona à consulta
    if (!empty($termo_busca)) {
        $sql .= " AND s.titulo LIKE ?";
        $params[] = '%' . $termo_busca . '%';
    }

    // Adiciona a ordenação
    $sql .= " ORDER BY ht.data_realizacao DESC";

    // --- LÓGICA DE LIMITE APLICADA AQUI ---
    // Se NENHUM filtro foi aplicado, limita aos últimos 5 resultados.
    if (empty($termo_busca)) { // Adicione aqui outros filtros: && empty($data_inicio) && ...
        $sql .= " LIMIT 5";
    }
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $historico = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($historico);

} catch (PDOException $e) {
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['message' => 'Erro ao buscar histórico do usuário.']);
}
?>
