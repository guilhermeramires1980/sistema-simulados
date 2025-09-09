<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$pergunta_id = $_POST['pergunta_id'] ?? 0;

if (empty($pergunta_id)) {
    http_response_code(400);
    echo json_encode(['message' => 'ID da pergunta não fornecido.']);
    exit;
}

try {
    $pdo->beginTransaction();

    // --- ALTERAÇÃO APLICADA AQUI ---
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');

    // Ao deletar a pergunta, o ON DELETE CASCADE cuidará das respostas
    $stmt = $pdo->prepare("DELETE FROM perguntas WHERE id = :id");
    $stmt->execute(['id' => $pergunta_id]);

    // Deleta os registros de histórico associados a esta pergunta
    $stmtHist = $pdo->prepare("DELETE FROM respostas_usuarios WHERE pergunta_id = :pergunta_id");
    $stmtHist->execute(['pergunta_id' => $pergunta_id]);

    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    $pdo->commit();

    if ($stmt->rowCount() > 0) {
        echo json_encode(['message' => 'Pergunta e seu histórico de respostas foram excluídos com sucesso!']);
    } else {
        http_response_code(404);
        echo json_encode(['message' => 'Pergunta não encontrada.']);
    }

} catch (PDOException $e) {
    $pdo->rollBack();
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['message' => 'Erro no banco de dados ao excluir a pergunta.']);
}
?>
