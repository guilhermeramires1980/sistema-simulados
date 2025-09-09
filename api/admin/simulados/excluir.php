<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$id = $_POST['id'] ?? 0;
if (empty($id)) { http_response_code(400); exit; }
try {
    $stmt = $pdo->prepare("DELETE FROM simulados WHERE id = ?");
    $stmt->execute([$id]);
    if ($stmt->rowCount() > 0) { echo json_encode(['message' => 'Simulado excluído com sucesso!']); } 
    else { http_response_code(404); echo json_encode(['message' => 'Simulado não encontrado.']); }
} catch (PDOException $e) { http_response_code(500); echo json_encode(['message'=>'Erro ao excluir.']); }
?>
