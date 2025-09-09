<?php
session_name('SIMULADOS_SESSION'); // Garante a sessão isolada
session_start();
header('Content-Type: application/json');
require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$login_principal = $_POST['email'] ?? '';
$senha_digitada = $_POST['senha'] ?? '';
$response = ['status' => 'error', 'message' => 'Email ou senha inválidos.'];

if (empty($login_principal) || empty($senha_digitada)) {
    http_response_code(400);
    $response['message'] = 'Email e senha são obrigatórios.';
    echo json_encode($response);
    exit;
}

try {
    // 1. Tenta autenticar como USUÁRIO
    $stmt_usuario = $pdo->prepare("SELECT id, nome, cpf, senha FROM usuarios WHERE email = :email");
    $stmt_usuario->execute(['email' => $login_principal]);
    $usuario = $stmt_usuario->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        // A "senha" do usuário é o seu CPF.
        $cpf_digitado_limpo = preg_replace('/[^0-9]/', '', $senha_digitada);
        $cpf_do_banco_limpo = preg_replace('/[^0-9]/', '', $usuario['cpf']);
        
        if ($cpf_digitado_limpo === $cpf_do_banco_limpo) {
            $_SESSION['user_id'] = $usuario['id'];
            $_SESSION['user_nome'] = $usuario['nome'];
            $_SESSION['user_type'] = 'usuario';
            $response = ['status' => 'success', 'redirect' => 'dashboard.php'];
            http_response_code(200);
            echo json_encode($response);
            exit;
        }
    }

    // 2. Se não for usuário, tenta autenticar como ADMINISTRADOR
    $stmt_admin = $pdo->prepare("SELECT id, login, senha FROM administradores WHERE login = :login");
    $stmt_admin->execute(['login' => $login_principal]);
    $admin = $stmt_admin->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($senha_digitada, $admin['senha'])) {
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_login'] = $admin['login'];
        $_SESSION['user_type'] = 'admin';
        $response = ['status' => 'success', 'redirect' => 'admin/index.php'];
        http_response_code(200);
        echo json_encode($response);
        exit;
    }
    
    // 3. Se não encontrou ninguém
    http_response_code(401);
    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    $response['message'] = 'Erro interno do servidor.';
    echo json_encode($response);
}
?>
