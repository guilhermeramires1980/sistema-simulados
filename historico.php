<?php
session_name('SIMULADOS_SESSION');
session_start();
// Se o usuário não estiver logado ou não for um usuário comum, redireciona para o login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'usuario') {
    header('Location: index.php');
    exit;
}
$nome_usuario = htmlspecialchars($_SESSION['user_nome'] ?? 'Usuário');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Histórico - Sistema de Simulados</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; margin: 0; }
        .header { background-color: #45276b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .header .logo { font-size: 1.5em; font-weight: bold; }
        .header nav a { color: white; text-decoration: none; margin-left: 20px; font-weight: bold; }
        .container { max-width: 900px; margin: 40px auto; padding: 20px; background-color: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .titulo { font-size: 2em; color: #1c1e21; margin-bottom: 25px; }
        .tabela { width: 100%; border-collapse: collapse; }
        .tabela th, .tabela td { border-bottom: 1px solid #ddd; padding: 15px; text-align: left; }
        .tabela th { background-color: #f8f9fa; font-weight: bold; color: #495057; }
        .tabela tr:hover { background-color: #f0f2f5; }
    </style>
</head>
<body>

    <header class="header">
	<img src="assets/img/logo-alive.png" alt="Alive Solutions" class="logo-img" style="max-height:60px; width:auto;">
        <div class="logo">Sistema de Simulados - Alive Solutions</div>
        <nav>
            <span>Olá, <?php echo $nome_usuario; ?>!</span>
            <a href="dashboard.php">Meus Simulados</a>
            <a href="api/logout.php">Sair</a>
        </nav>
    </header>

    <div class="container">
        <h1 class="titulo">Meu Histórico de Simulados</h1>
        
        <table class="tabela">
            <thead>
                <tr>
                    <th>Simulado</th>
                    <th>Pontuação</th>
                    <th>Data de Realização</th>
                </tr>
            </thead>
            <tbody id="historico-body">
                <tr><td colspan="3" style="text-align: center;">Carregando histórico...</td></tr>
            </tbody>
        </table>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', async function() {
        const tabelaBody = document.getElementById('historico-body');

        try {
            // Chama a nova API que criamos
            const response = await fetch('api/usuario/meu_historico.php');
            if (!response.ok) {
                if (response.status === 403) window.location.href = 'index.php';
                throw new Error('Não foi possível carregar seu histórico.');
            }
            const historico = await response.json();

            tabelaBody.innerHTML = ''; // Limpa a mensagem "Carregando..."

            if (historico.length === 0) {
                tabelaBody.innerHTML = '<tr><td colspan="3" style="text-align: center;">Você ainda não completou nenhum simulado.</td></tr>';
                return;
            }

            historico.forEach(item => {
                const dataFormatada = new Date(item.data_realizacao).toLocaleString('pt-BR');
                const pontuacao = Math.round(item.pontuacao);

                const row = `
                    <tr>
                        <td>${item.simulado_titulo}</td>
                        <td><strong>${pontuacao}%</strong></td>
                        <td>${dataFormatada}</td>
                    </tr>
                `;
                tabelaBody.innerHTML += row;
            });

        } catch (error) {
            console.error(error);
            tabelaBody.innerHTML = '<tr><td colspan="3" style="text-align: center; color: red;">Ocorreu um erro ao carregar seu histórico.</td></tr>';
        }
    });
    </script>

</body>
</html>
