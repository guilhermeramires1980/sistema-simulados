<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    exit;
}

$termo = $_GET['termo_busca'] ?? '';

if (strlen($termo) < 3) {
    echo json_encode(['data' => []]);
    exit;
}

try {
    // --- LÓGICA DE BUSCA CORRIGIDA E DEFINITIVA ---

    // Limpa o termo para verificar se é numérico (busca por CPF) ou alfanumérico (busca por nome)
    $termo_cpf_limpo = preg_replace('/[^0-9]/', '', $termo);
    
    // Verifica se o termo de busca original contém apenas números (e talvez formatação de CPF)
    if (is_numeric($termo_cpf_limpo) && strlen($termo_cpf_limpo) > 0) {
        // Se for numérico, a busca é focada no CPF
        $termo_like = '%' . $termo_cpf_limpo . '%';
        $sql = "SELECT id, nome, cpf, email FROM usuarios WHERE cpf LIKE ? LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$termo_like]);
    } else {
        // Se contiver letras, a busca é focada apenas no NOME
        $termo_like = '%' . $termo . '%';
        $sql = "SELECT id, nome, cpf, email FROM usuarios WHERE nome LIKE ? LIMIT 10";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$termo_like]);
    }
    
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['data' => $usuarios]);

} catch (PDOException $e) {
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['message' => 'Erro ao buscar usuários.']);
}
?>
