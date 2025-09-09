<?php
session_name('SIMULADOS_SESSION');
// 1. Inicia a sessão. É necessário iniciar a sessão para poder destruí-la.
session_start();

// 2. Limpa todas as variáveis da sessão.
// Isso remove todos os dados guardados, como 'user_id' e 'user_type'.
$_SESSION = array();

// 3. Destrói a sessão no servidor.
// Este comando remove completamente a sessão do lado do servidor.
session_destroy();

// 4. Redireciona o usuário para a página de login.
// O caminho '../login.html' sobe um nível da pasta /api/ para a raiz do projeto,
// onde o seu arquivo de login está localizado.
header('Location: ../index.php');

// 5. Garante que nenhum código adicional seja executado após o redirecionamento.
exit;
?>
