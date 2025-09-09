<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$solicitacao_id = $_POST['solicitacao_id'] ?? 0;
$acao = $_POST['acao'] ?? ''; // 'aprovar' ou 'negar'

if (empty($solicitacao_id) || !in_array($acao, ['aprovar', 'negar'])) { http_response_code(400); exit; }

try {
    $pdo->beginTransaction();

    // Pega os IDs de usuário e simulado da solicitação
    $stmtInfo = $pdo->prepare("SELECT usuario_id, simulado_id FROM solicitacoes_acesso WHERE id = ?");
    $stmtInfo->execute([$solicitacao_id]);
    $info = $stmtInfo->fetch(PDO::FETCH_ASSOC);

    if (!$info) { throw new Exception('Solicitação não encontrada.'); }

    if ($acao === 'aprovar') {
        // Adiciona a permissão na tabela de permissões
        $stmtPerm = $pdo->prepare("INSERT IGNORE INTO usuario_simulado_permissao (usuario_id, simulado_id) VALUES (?, ?)");
        $stmtPerm->execute([$info['usuario_id'], $info['simulado_id']]);
        // Atualiza o status da solicitação
        $stmtUpdate = $pdo->prepare("UPDATE solicitacoes_acesso SET status = 'aprovado' WHERE id = ?");
        $stmtUpdate->execute([$solicitacao_id]);
    } else { // 'negar'
        // Apenas atualiza o status da solicitação
        $stmtUpdate = $pdo->prepare("UPDATE solicitacoes_acesso SET status = 'negado' WHERE id = ?");
        $stmtUpdate->execute([$solicitacao_id]);
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Solicitação processada com sucesso!']);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['message' => $e->getMessage()]);
}
?>
