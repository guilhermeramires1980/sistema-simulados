<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../../config/database.php';
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
try {
    $stmt = $pdo->query("SELECT id, titulo, descricao FROM simulados ORDER BY id");
    $simulados = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($simulados);
} catch (PDOException $e) { http_response_code(500); }
?>
