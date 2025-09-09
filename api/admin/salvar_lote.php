<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') { http_response_code(403); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit; }

$simulado_id = $_POST['simulado_id_lote'] ?? 0;
$texto_lote = $_POST['texto_lote'] ?? '';

if (empty($simulado_id) || empty($texto_lote)) {
    http_response_code(400);
    echo json_encode(['message' => 'Dados incompletos.']);
    exit;
}

// Lógica de processamento de texto
$texto_normalizado = preg_replace('/\r\n?|\n/', "\n", trim($texto_lote));
$blocos = preg_split('/\n{2,}/', $texto_normalizado);

$perguntas_salvas = 0;
$erros = [];

try {
    $pdo->beginTransaction();
    $stmtVerifica = $pdo->prepare("SELECT id FROM perguntas WHERE simulado_id = ? AND texto_pergunta = ?");

    foreach ($blocos as $bloco) {
        $bloco_limpo = trim($bloco);
        if (empty($bloco_limpo) || substr($bloco_limpo, 0, 2) === '//') continue;

        $linhas = explode("\n", $bloco_limpo);
        $primeira_linha = array_shift($linhas);
        
        // --- NOVA LÓGICA PARA TIPO DE PERGUNTA ---
        $tipo_pergunta = 'escolha_unica'; // Padrão
        $texto_pergunta = $primeira_linha;

	// Verifica se a tag [tipo:multipla] existe
	if (preg_match('/\[\s*tipo\s*:\s*multipla\s*\]/i', $primeira_linha)) {
            $tipo_pergunta = 'multipla_escolha';
            // Remove a tag do texto da pergunta
            $texto_pergunta = preg_replace('/\[tipo:multipla\]/i', '', $primeira_linha);
        }
        $texto_pergunta = trim($texto_pergunta);
        // --- FIM DA NOVA LÓGICA ---

        $stmtVerifica->execute([$simulado_id, $texto_pergunta]);
        if ($stmtVerifica->fetch()) {
            $erros[] = "A pergunta '". substr($texto_pergunta, 0, 30) ."...' foi ignorada (já existe).";
            continue;
        }
        
        $respostas = array_filter(array_map('trim', $linhas));
        if (count($respostas) < 2) { $erros[] = "A pergunta '". substr($texto_pergunta, 0, 30) ."...' foi ignorada (menos de 2 respostas)."; continue; }
        
        $indices_corretos = [];
        $respostas_formatadas = [];
        foreach ($respostas as $resposta) {
            if (strpos($resposta, '*') === 0) {
                $indices_corretos[] = count($respostas_formatadas);
                $respostas_formatadas[] = ltrim($resposta, '*');
            } else {
                $respostas_formatadas[] = $resposta;
            }
        }

        if (empty($indices_corretos)) { $erros[] = "A pergunta '". substr($texto_pergunta, 0, 30) ."...' foi ignorada (nenhuma resposta correta '*')."; continue; }

        // Validação final: Múltipla escolha deve ter mais de uma resposta correta, ou apenas uma
        // E Escolha única deve ter apenas uma
        if ($tipo_pergunta === 'escolha_unica' && count($indices_corretos) > 1) {
            $erros[] = "A pergunta '". substr($texto_pergunta, 0, 30) ."...' foi ignorada (marcada como Escolha Única, mas tem múltiplas respostas corretas).";
            continue;
        }

        // Inserção no banco
        $sqlPergunta = "INSERT INTO perguntas (simulado_id, tipo, texto_pergunta) VALUES (?, ?, ?)";
        $stmtPergunta = $pdo->prepare($sqlPergunta);
        $stmtPergunta->execute([$simulado_id, $tipo_pergunta, $texto_pergunta]);
        $pergunta_id = $pdo->lastInsertId();

        $sqlResposta = "INSERT INTO respostas (pergunta_id, texto_resposta, correta) VALUES (?, ?, ?)";
        $stmtResposta = $pdo->prepare($sqlResposta);
        foreach ($respostas_formatadas as $index => $texto_resposta) {
            $e_correta = in_array($index, $indices_corretos) ? 1 : 0;
            $stmtResposta->execute([$pergunta_id, $texto_resposta, $e_correta]);
        }
        $perguntas_salvas++;
    }

    $pdo->commit();
    
    $mensagem = "{$perguntas_salvas} perguntas salvas com sucesso!";
    if (!empty($erros)) {
        $mensagem .= "\n\nAvisos (perguntas ignoradas):\n" . implode("\n", $erros);
    }
    echo json_encode(['message' => $mensagem]);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['message' => 'Erro no banco de dados. Nenhuma pergunta foi salva.']);
}
?>
