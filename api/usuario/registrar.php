<?php
header('Content-Type: application/json');
require_once '../../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método não permitido.']);
    exit;
}

$nome = $_POST['nome'] ?? '';
$cpf = $_POST['cpf'] ?? '';
$email = $_POST['email'] ?? '';

// CORREÇÃO 1: Removida a verificação do campo 'senha' que não existe mais.
if (empty($nome) || empty($cpf) || empty($email)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Todos os campos são obrigatórios.']);
    exit;
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Formato de e-mail inválido.']);
    exit;
}

$cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE cpf = :cpf OR email = :email");
    $stmt->execute(['cpf' => $cpf_limpo, 'email' => $email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['status' => 'error', 'message' => 'CPF ou E-mail já cadastrado.']);
        $pdo->rollBack();
        exit;
    }

    // CORREÇÃO 2: A coluna 'senha' agora recebe o CPF limpo, sem criptografia (hash),
    // para corresponder à nova lógica de login.
    $sql = "INSERT INTO usuarios (nome, cpf, email, senha) VALUES (:nome, :cpf, :email, :senha)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nome' => $nome,
        ':cpf' => $cpf_limpo,
        ':email' => $email,
        ':senha' => $cpf_limpo 
    ]);
    $novo_usuario_id = $pdo->lastInsertId();

    // Lógica para dar permissão ao simulado padrão (já estava correta)
    $stmtSimuladoPadrao = $pdo->prepare("SELECT id FROM simulados WHERE titulo = 'Conhecimentos de TCP/IP' LIMIT 1");
    $stmtSimuladoPadrao->execute();
    $simulado_padrao = $stmtSimuladoPadrao->fetch(PDO::FETCH_ASSOC);

    if ($simulado_padrao) {
        $simulado_id_padrao = $simulado_padrao['id'];
        $sqlPermissao = "INSERT INTO usuario_simulado_permissao (usuario_id, simulado_id) VALUES (?, ?)";
        $stmtPermissao = $pdo->prepare($sqlPermissao);
        $stmtPermissao->execute([$novo_usuario_id, $simulado_id_padrao]);
    }

    $pdo->commit();

    http_response_code(201);
    echo json_encode(['status' => 'success', 'message' => 'Cadastro realizado com sucesso! Redirecionando...']);

} catch (PDOException $e) {
    $pdo->rollBack();
    http_response_code(500);
    // error_log($e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erro interno do servidor.']);
}
?>
