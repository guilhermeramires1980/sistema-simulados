<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'usuario') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$usuario_id = $_SESSION['user_id'];
$simulado_id = $_POST['simulado_id'] ?? 0;

if (empty($simulado_id)) { http_response_code(400); exit; }

try {
    // --- NOVO BLOQUEIO ---
    // Verifica se já existe QUALQUER solicitação pendente para este usuário
    $stmtVerifica = $pdo->prepare("SELECT id FROM solicitacoes_acesso WHERE usuario_id = ? AND status = 'pendente'");
    $stmtVerifica->execute([$usuario_id]);
    if ($stmtVerifica->fetch()) {
        http_response_code(409); // Conflict
        echo json_encode(['message' => 'Você já possui uma solicitação pendente. Por favor, aguarde a resposta do administrador antes de solicitar outro simulado.']);
        exit;
    }
    // --- FIM DO BLOQUEIO ---

    $sql = "INSERT INTO solicitacoes_acesso (usuario_id, simulado_id) VALUES (?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$usuario_id, $simulado_id]);
    echo json_encode(['status' => 'success', 'message' => 'Sua solicitação foi enviada ao administrador!']);

} catch (PDOException $e) {
    // ... (código do catch permanece o mesmo)
}
?>
