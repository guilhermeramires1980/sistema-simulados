<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta - Sistema de Simulados</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; margin: 0; padding: 20px 0; }
        .container { background-color: #fff; padding: 30px 40px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); width: 100%; max-width: 400px; text-align: center; }
        .logo { width: 150px; margin-bottom: 20px; }
        h1 { color: #1c1e21; font-size: 1.8em; margin-bottom: 15px; }
        .info-text { font-size: 0.9em; color: #606770; margin-bottom: 25px; }
        .input-group { margin-bottom: 15px; text-align: left; }
        .input-group input { width: 100%; padding: 12px; border: 1px solid #ddd; border-radius: 6px; box-sizing: border-box; font-size: 1em; }
        .botao { background-color: #45276b; color: white; padding: 12px; border: none; border-radius: 6px; font-weight: bold; font-size: 1.1em; width: 100%; cursor: pointer; transition: background-color 0.3s; }
        .botao:hover { background-color: #381f5c; }
        .link-login { margin-top: 20px; font-size: 0.9em; }
        .link-login a { color: #45276b; text-decoration: none; font-weight: bold; }
        .mensagem { padding: 10px; border-radius: 5px; margin-top: 15px; display: none; text-align: center; }
        .sucesso { background-color: #d4edda; color: #155724; }
        .erro { background-color: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <img src="assets/img/logo-alive.png" alt="Logomarca" class="logo">
        <h1>Crie sua Conta</h1>
        <p class="info-text">Seu login será seu <strong>E-mail</strong> e sua senha de acesso será o seu <strong>CPF</strong>.</p>
        <form id="form-registro">
            <div class="input-group">
                <input type="text" name="nome" placeholder="Nome Completo" required>
            </div>
            <div class="input-group">
                <input type="text" name="cpf" placeholder="CPF" required>
            </div>
            <div class="input-group">
                <input type="email" name="email" placeholder="E-mail" required>
            </div>
            <button type="submit" class="botao">Registrar</button>
        </form>
        <div id="mensagem" class="mensagem"></div>
        <div class="link-login">
            Já tem uma conta? <a href="index.php">Faça login</a>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const formRegistro = document.getElementById('form-registro');
        
        if(formRegistro) {
            formRegistro.addEventListener('submit', async function(event) {
                event.preventDefault();
                const mensagemDiv = document.getElementById('mensagem');
                const formData = new FormData(this);
                
                try {
                    const response = await fetch('api/usuario/registrar.php', {
                        method: 'POST',
                        body: formData
                    });
                    const result = await response.json();

                    mensagemDiv.textContent = result.message;
                    mensagemDiv.className = response.ok && result.status === 'success' ? 'mensagem sucesso' : 'mensagem erro';
                    mensagemDiv.style.display = 'block';

                    if (response.ok && result.status === 'success') {
                        this.reset();
                        setTimeout(() => { window.location.href = 'index.php'; }, 2500); // Redireciona para o login após 2.5s
                    }

                } catch (error) {
                    console.error('Erro:', error);
                    mensagemDiv.textContent = 'Ocorreu um erro ao se comunicar com o servidor.';
                    mensagemDiv.className = 'mensagem erro';
                    mensagemDiv.style.display = 'block';
                }
            });
        }
    });
    </script>
</body>
</html>
