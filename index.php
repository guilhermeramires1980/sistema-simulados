<?php
session_start();
session_name('SIMULADOS_SESSION'); // Garante a sessão isolada
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_type'] === 'admin') { header('Location: admin/index.php'); } 
    else { header('Location: dashboard.php'); }
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Alive Solutions - Sistema de Simulados</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .container { background-color: #fff; padding: 30px 40px; border-radius: 8px; color: #45276b; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        .logo { width: 150px; margin-bottom: 20px; }
        .input-group { margin-bottom: 15px; }
        .input-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; font-size: 1em; }
        .botao { background-color: #45276b; color: white; padding: 12px; border: none; border-radius: 6px; font-weight: bold; font-size: 1.1em; width: 100%; cursor: pointer; }
        .link-registro { margin-top: 20px; }
        .link-registro a { color: #45276b; text-decoration: none; font-weight: bold; }
        .mensagem { padding: 10px; border-radius: 5px; margin-top: 15px; display: none; }
	.erro { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <img src="assets/img/logo-alive.png" alt="Logomarca" class="logo">
        <h1>Sistema de Simulados</h1>
        <form id="form-login">
            <div class="input-group">
                <input type="text" name="email" placeholder="Seu E-mail" required>
            </div>
            <div class="input-group">
                <input type="password" name="senha" placeholder="Sua Senha (CPF)" required>
            </div>
            <button type="submit" class="botao">Entrar</button>
        </form>
        <div id="mensagem" class="mensagem"></div>
        <div class="link-registro">
            Não tem uma conta? <a href="registrar.php">Crie uma agora</a>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const formLogin = document.getElementById('form-login');
        if (formLogin) {
            formLogin.addEventListener('submit', async function(event) {
                event.preventDefault(); // Impede o recarregamento da página
                const mensagemDiv = document.getElementById('mensagem');
                const formData = new FormData(this);

                try {
                    const response = await fetch('api/login.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    if (response.ok && result.status === 'success') {
                        window.location.href = result.redirect;
                    } else {
                        mensagemDiv.textContent = result.message;
                        mensagemDiv.className = 'mensagem erro';
                        mensagemDiv.style.display = 'block';
                    }
                } catch (error) {
                    console.error('Erro:', error);
                    mensagemDiv.textContent = 'Ocorreu um erro de comunicação com o servidor.';
                    mensagemDiv.className = 'mensagem erro';
                    mensagemDiv.style.display = 'block';
                }
            });
        }
    });
// Exemplo de uma função de busca
function buscarHistorico() {
    const usuarioId = 123;
    const termoBusca = document.getElementById('campoBusca').value; // Pega o valor do input de busca

    // Se o campo de busca não estiver vazio, envia o parâmetro
    if (termoBusca) {
        fetch(`caminho/para/seu_script.php?usuario_id=${usuarioId}&termo_busca=${termoBusca}`)
            .then(response => response.json())
            .then(data => {
                // 'data' aqui conterá TODOS os resultados que correspondem ao termo buscado
                console.log(data);
                // Renderize os novos resultados na tela
            });
    } else {
        // Se a busca estiver vazia, pode recarregar os 5 últimos
        // ou simplesmente limpar os resultados, dependendo da sua regra de negócio.
    }
}
    </script>
</body>
</html>
