<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }
$titulo = $_POST['titulo'] ?? '';
$descricao = $_POST['descricao'] ?? '';
if (empty($titulo)) { http_response_code(400); echo json_encode(['message'=>'O título é obrigatório.']); exit; }
try {
    $stmt = $pdo->prepare("INSERT INTO simulados (titulo, descricao) VALUES (?, ?)");
    $stmt->execute([$titulo, $descricao]);
    http_response_code(201);
    echo json_encode(['message' => 'Simulado cadastrado com sucesso!']);
} catch (PDOException $e) { http_response_code(500); echo json_encode(['message' => 'Erro ao cadastrar simulado.']); }
?>
