<?php
session_name('SIMULADOS_SESSION');
session_start();
header('Content-Type: application/json');
require_once '../../config/database.php';

// Segurança: Apenas usuários logados podem submeter um simulado
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Acesso não autorizado.']);
    exit;
}

// Pega os dados enviados pelo JavaScript (JSON)
$input = json_decode(file_get_contents('php://input'), true);
$simulado_id = $input['simulado_id'] ?? 0;
$respostas_usuario = $input['respostas_usuario'] ?? [];

if (empty($simulado_id) || empty($respostas_usuario)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Dados incompletos para submissão.']);
    exit;
}

$usuario_id = $_SESSION['user_id'];
$pontuacao_total = 0;
$total_perguntas_respondidas = count($respostas_usuario);

try {
    $pdo->beginTransaction(); // Inicia uma transação

    $ids_perguntas = array_keys($respostas_usuario);
    if (empty($ids_perguntas)) { throw new Exception("Nenhuma pergunta foi respondida."); }
    
    // 1. Busca os detalhes (tipo e alternativas) de todas as perguntas respondidas
    $placeholders = implode(',', array_fill(0, count($ids_perguntas), '?'));
    $sql_detalhes = "SELECT p.id AS pergunta_id, p.tipo, r.id AS resposta_id, r.correta
                     FROM perguntas p
                     JOIN respostas r ON p.id = r.pergunta_id
                     WHERE p.id IN ($placeholders)";
    $stmt_detalhes = $pdo->prepare($sql_detalhes);
    $stmt_detalhes->execute($ids_perguntas);
    $detalhes_perguntas_raw = $stmt_detalhes->fetchAll(PDO::FETCH_ASSOC);

    // Organiza os dados para facilitar o acesso
    $detalhes_perguntas = [];
    foreach($detalhes_perguntas_raw as $detalhe) {
        $detalhes_perguntas[$detalhe['pergunta_id']]['tipo'] = $detalhe['tipo'];
        $detalhes_perguntas[$detalhe['pergunta_id']]['alternativas'][] = [
            'id' => $detalhe['resposta_id'],
            'correta' => $detalhe['correta']
        ];
    }
    
    // 2. Itera sobre cada pergunta respondida para calcular a pontuação
    foreach ($respostas_usuario as $pergunta_id => $respostas_selecionadas) {
        if (!isset($detalhes_perguntas[$pergunta_id])) continue; // Pula se a pergunta não for encontrada

        $pergunta_info = $detalhes_perguntas[$pergunta_id];
        $nota_da_pergunta = 0;

        if ($pergunta_info['tipo'] === 'escolha_unica') {
            // Lógica para escolha única (1 ponto se acertou, 0 se errou)
            $resposta_selecionada_id = $respostas_selecionadas[0] ?? null;
            foreach ($pergunta_info['alternativas'] as $alt) {
                if ($alt['id'] == $resposta_selecionada_id && $alt['correta']) {
                    $nota_da_pergunta = 1;
                    break;
                }
            }
        } else { // múltipla_escolha
            // Lógica de pontuação proporcional com penalidade
            $total_alternativas = count($pergunta_info['alternativas']);
            if ($total_alternativas > 0) {
                $valor_por_alternativa = 1 / $total_alternativas;
                
                foreach ($pergunta_info['alternativas'] as $alt) {
                    $foi_marcada = in_array($alt['id'], $respostas_selecionadas);
                    $e_correta = $alt['correta'];

                    if ($foi_marcada && $e_correta) {
                        $nota_da_pergunta += $valor_por_alternativa; // Soma ponto por acerto
                    } elseif ($foi_marcada && !$e_correta) {
                        $nota_da_pergunta -= $valor_por_alternativa; // Subtrai ponto por erro
                    }
                }
            }
            // Garante que a nota da pergunta não seja negativa
            if ($nota_da_pergunta < 0) {
                $nota_da_pergunta = 0;
            }
        }
        $pontuacao_total += $nota_da_pergunta;
    }

    // 3. Calcula a pontuação final (porcentagem baseada em 15 perguntas)
    $pontuacao_final = (15 > 0) ? ($pontuacao_total / 15) * 100 : 0;

    // 4. Salva o resultado no histórico de testes
    $sql_historico = "INSERT INTO historico_testes (usuario_id, simulado_id, pontuacao) VALUES (?, ?, ?)";
    $stmt_historico = $pdo->prepare($sql_historico);
    $stmt_historico->execute([$usuario_id, $simulado_id, $pontuacao_final]);
    $historico_id = $pdo->lastInsertId();

    // 5. Salva cada resposta do usuário para auditoria
    $sql_respostas = "INSERT INTO respostas_usuarios (historico_id, pergunta_id, resposta_id) VALUES (?, ?, ?)";
    $stmt_respostas = $pdo->prepare($sql_respostas);
    foreach ($respostas_usuario as $pergunta_id => $respostas_selecionadas) {
        foreach ($respostas_selecionadas as $resposta_id) {
            $stmt_respostas->execute([$historico_id, $pergunta_id, $resposta_id]);
        }
    }
    
    $pdo->commit(); // Confirma a transação

    echo json_encode(['status' => 'success', 'historico_id' => $historico_id]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erro ao salvar o resultado do simulado.']);
}
?>
