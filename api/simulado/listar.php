<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; }
$usuario_id = $_SESSION['user_id'];

try {
    // 1. Busca TODOS os simulados
    $stmtTodos = $pdo->query("SELECT id, titulo, descricao FROM simulados ORDER BY titulo ASC");
    $todos_simulados = $stmtTodos->fetchAll(PDO::FETCH_ASSOC);

    // 2. Busca as permissões do usuário
    $stmtPerms = $pdo->prepare("SELECT simulado_id FROM usuario_simulado_permissao WHERE usuario_id = ?");
    $stmtPerms->execute([$usuario_id]);
    $simulados_permitidos_ids = $stmtPerms->fetchAll(PDO::FETCH_COLUMN, 0);

    // 3. Busca as solicitações pendentes do usuário
    $stmtSols = $pdo->prepare("SELECT simulado_id FROM solicitacoes_acesso WHERE usuario_id = ? AND status = 'pendente'");
    $stmtSols->execute([$usuario_id]);
    $solicitacoes_pendentes_ids = $stmtSols->fetchAll(PDO::FETCH_COLUMN, 0);
    
    // 4. (NOVO) Verifica se existe qualquer solicitação pendente
    $possui_solicitacao_global = count($solicitacoes_pendentes_ids) > 0;

    $disponiveis = [];
    $nao_disponiveis = [];

    foreach ($todos_simulados as $simulado) {
        if (in_array($simulado['id'], $simulados_permitidos_ids)) {
            $disponiveis[] = $simulado;
        } else {
            $simulado['solicitacao_pendente'] = in_array($simulado['id'], $solicitacoes_pendentes_ids);
            $nao_disponiveis[] = $simulado;
        }
    }
    
    // Adiciona a nova flag à resposta JSON
    echo json_encode([
        'disponiveis' => $disponiveis,
        'nao_disponiveis' => $nao_disponiveis,
        'possui_solicitacao_global' => $possui_solicitacao_global
    ]);

} catch (PDOException $e) { http_response_code(500); }
?>
