<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$pergunta_id = $_POST['pergunta_id'] ?? null;
$simulado_id = $_POST['simulado_id'] ?? 0;
$texto_pergunta = $_POST['texto_pergunta'] ?? '';
$tipo_pergunta = $_POST['tipo'] ?? 'escolha_unica';
$respostas = $_POST['respostas'] ?? [];
$respostas_corretas = $_POST['resposta_correta'] ?? []; // Agora pode ser um array

if (empty($simulado_id) || empty($texto_pergunta) || count($respostas) < 2 || empty($respostas_corretas)) {
    http_response_code(400);
    echo json_encode(['message' => 'Dados incompletos. Verifique se preencheu todos os campos e marcou ao menos uma resposta correta.']);
    exit;
}

// Garante que respostas_corretas seja sempre um array
if (!is_array($respostas_corretas)) {
    $respostas_corretas = [$respostas_corretas];
}

try {
    $pdo->beginTransaction();

    if (empty($pergunta_id)) {
        // --- CRIAR ---
        $sqlPergunta = "INSERT INTO perguntas (simulado_id, tipo, texto_pergunta) VALUES (?, ?, ?)";
        $stmtPergunta = $pdo->prepare($sqlPergunta);
        $stmtPergunta->execute([$simulado_id, $tipo_pergunta, $texto_pergunta]);
        $pergunta_id = $pdo->lastInsertId();
    } else {
        // --- ATUALIZAR ---
        $sqlPergunta = "UPDATE perguntas SET texto_pergunta = ?, tipo = ? WHERE id = ?";
        $stmtPergunta = $pdo->prepare($sqlPergunta);
        $stmtPergunta->execute([$texto_pergunta, $tipo_pergunta, $pergunta_id]);

        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        $stmtDelete = $pdo->prepare("DELETE FROM respostas WHERE pergunta_id = ?");
        $stmtDelete->execute([$pergunta_id]);
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }

    $sqlResposta = "INSERT INTO respostas (pergunta_id, texto_resposta, correta) VALUES (?, ?, ?)";
    $stmtResposta = $pdo->prepare($sqlResposta);
    foreach ($respostas as $index => $texto_resposta) {
        if (!empty($texto_resposta)) {
            // Verifica se o índice atual está no array de respostas corretas
            $e_correta = in_array((string)$index, $respostas_corretas) ? 1 : 0;
            $stmtResposta->execute([$pergunta_id, trim($texto_resposta), $e_correta]);
        }
    }

    $pdo->commit();
    echo json_encode(['status' => 'success', 'message' => 'Pergunta salva com sucesso!']);

} catch (PDOException $e) {
    $pdo->rollBack();
    if(isset($pdo) && $pdo->query('SELECT @@FOREIGN_KEY_CHECKS')->fetchColumn() == 0) {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
    }
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['message' => 'Erro no banco de dados ao salvar a pergunta.']);
}
?>
