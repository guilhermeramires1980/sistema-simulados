<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$usuario_id = $_POST['usuario_id'] ?? 0;
$permissoes = $_POST['permissoes'] ?? []; // Array de IDs de simulados

if (empty($usuario_id)) { http_response_code(400); exit; }

try {
    $pdo->beginTransaction();
    
    // 1. Deleta todas as permissões antigas do usuário
    $stmtDelete = $pdo->prepare("DELETE FROM usuario_simulado_permissao WHERE usuario_id = ?");
    $stmtDelete->execute([$usuario_id]);

    // 2. Insere as novas permissões, se houver alguma selecionada
    if (!empty($permissoes)) {
        $sqlInsert = "INSERT INTO usuario_simulado_permissao (usuario_id, simulado_id) VALUES (?, ?)";
        $stmtInsert = $pdo->prepare($sqlInsert);
        foreach ($permissoes as $simulado_id) {
            $stmtInsert->execute([$usuario_id, $simulado_id]);
        }
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Permissões atualizadas com sucesso!']);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['message' => 'Erro ao salvar permissões.']);
}
?>
