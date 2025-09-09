<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id'])) { http_response_code(403); exit; }

$historico_id = $_GET['id'] ?? 0;
$usuario_id = $_SESSION['user_id'];

if (empty($historico_id)) { http_response_code(400); exit; }

try {
    $sql = "SELECT ht.pontuacao, s.titulo AS simulado_titulo
            FROM historico_testes AS ht
            JOIN simulados AS s ON ht.simulado_id = s.id
            WHERE ht.id = :historico_id AND ht.usuario_id = :usuario_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['historico_id' => $historico_id, 'usuario_id' => $usuario_id]);
    $resultado = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($resultado) {
        // Arredonda a pontuação para um número inteiro
        $resultado['pontuacao'] = round($resultado['pontuacao']);
        echo json_encode($resultado);
    } else {
        http_response_code(404); // Não encontrado ou não pertence ao usuário
        echo json_encode(['message' => 'Resultado não encontrado.']);
    }
} catch (PDOException $e) {
    http_response_code(500);
}
?>
