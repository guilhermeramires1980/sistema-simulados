<?php
session_name('SIMULADOS_SESSION');
session_start();
// Se o usuário não estiver logado, redireciona para o login
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
$nome_usuario = htmlspecialchars($_SESSION['user_nome'] ?? 'Usuário');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Resultado do Simulado</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; margin: 0; }
        .header { background-color: #45276b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .header .logo { font-size: 1.5em; font-weight: bold; }
        .header nav a { color: white; text-decoration: none; margin-left: 20px; font-weight: bold; }
        .container { max-width: 800px; margin: 40px auto; padding: 30px; background-color: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); text-align: center; }
        .titulo { font-size: 2em; color: #1c1e21; margin-bottom: 25px; }
        .resultado-box { border: 2px solid #45276b; padding: 40px; border-radius: 8px; }
        .resultado-box h2 { margin-top: 0; font-size: 2.5em; color: #45276b; }
        .resultado-box p { font-size: 1.2em; }
        .botoes-acao { margin-top: 30px; }
        .botao { background-color: #28a745; color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-weight: 600; display: inline-block; margin: 0 10px; }
        .botao.secundario { background-color: #6c757d; }
    </style>
</head>
<body>
    <header class="header">
	<img src="assets/img/logo-alive.png" alt="Alive Solutions" class="logo-img" style="max-height:60px; width:auto;">
	<div class="logo">Sistema de Simuladosi - Alive Solutions</div>
        <nav>
            <span>Olá, <?php echo $nome_usuario; ?>!</span>
            <a href="dashboard.php">Meus Simulados</a>
            <a href="api/logout.php">Sair</a>
        </nav>
    </header>
    <div class="container">
        <h1 class="titulo">Resultado Final</h1>
        <div id="loading">Carregando resultado...</div>
        <div id="resultado-box" class="resultado-box" style="display:none;">
            <h2 id="pontuacao"></h2>
            <p id="detalhes"></p>
        </div>
        <div class="botoes-acao">
            <a href="dashboard.php" class="botao secundario">Voltar ao Painel</a>
            </div>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', async () => {
        // Pega o ID do histórico da URL
        const historicoId = new URLSearchParams(window.location.search).get('id');
        if (!historicoId) {
            document.getElementById('loading').textContent = 'ID do resultado não encontrado.';
            return;
        }

        // Busca os dados do resultado. Por simplicidade, vamos buscar da tabela de histórico
        // (um endpoint dedicado seria o ideal para o gabarito completo)
        try {
            const response = await fetch(`api/simulado/historico.php?id=${historicoId}`); // Criaremos este endpoint
            const data = await response.json();

            document.getElementById('pontuacao').textContent = `${data.pontuacao}% de acerto`;
            document.getElementById('detalhes').textContent = `Simulado: ${data.simulado_titulo}`;

            document.getElementById('loading').style.display = 'none';
            document.getElementById('resultado-box').style.display = 'block';

        } catch (error) {
            console.error(error);
            document.getElementById('loading').textContent = 'Erro ao carregar resultado.';
        }
    });
    </script>
</body>
</html>
