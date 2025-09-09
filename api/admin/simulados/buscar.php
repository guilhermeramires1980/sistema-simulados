<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
$id = $_GET['id'] ?? 0;
if (empty($id)) { http_response_code(400); exit; }
try {
    $stmt = $pdo->prepare("SELECT id, titulo, descricao FROM simulados WHERE id = ?");
    $stmt->execute([$id]);
    $simulado = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($simulado) { echo json_encode($simulado); } 
    else { http_response_code(404); echo json_encode(['message'=>'Simulado não encontrado.']); }
} catch (PDOException $e) { http_response_code(500); }
?>
