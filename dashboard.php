<?php
session_name('SIMULADOS_SESSION');
session_start();
// Se o usuário não estiver logado ou não for um usuário comum, redireciona para o login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'usuario') {
    header('Location: index.php');
    exit;
}
// Pega o nome do usuário da sessão para uma saudação personalizada
$nome_usuario = htmlspecialchars($_SESSION['user_nome'] ?? 'Usuário');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel - Sistema de Simulados</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; margin: 0; }
	.header { background-color: #45276b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
	.header .logo-img { height: 40px; width: auto; }
        .header nav a { color: white; text-decoration: none; margin-left: 20px; font-weight: bold; }
        .container { max-width: 1200px; margin: 40px auto; padding: 20px; }
        .titulo { font-size: 2em; color: #1c1e21; margin-bottom: 25px; }
        .simulados-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; }
        .simulado-card { background-color: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 25px; display: flex; flex-direction: column; justify-content: space-between; text-align: center; transition: transform 0.2s ease, box-shadow 0.2s ease; }
        .simulado-card:hover { transform: translateY(-5px); box-shadow: 0 8px 16px rgba(0,0,0,0.1); }
        .simulado-card h2 { margin-top: 0; color: #45276b; }
        .simulado-card p { color: #555; flex-grow: 1; }
        .botao { background-color: #28a745; color: white; padding: 12px 25px; border-radius: 6px; text-decoration: none; font-weight: 600; display: inline-block; transition: background-color 0.3s ease; border: none; cursor: pointer; text-align: center; }
        .botao:hover { background-color: #218838; }
        .botao.solicitar { background-color: #007bff; }
        .botao.solicitar:hover { background-color: #0056b3; }
        .botao:disabled { background-color: #6c757d; cursor: not-allowed; opacity: 0.7; }
    </style>
</head>
<body>

    <header class="header">
	<img src="assets/img/logo-alive.png" alt="Alive Solutions" class="logo-img" style="max-height:60px; width:auto;">
	<div class="logo">Sistema de Simulados - Alive Solutions</div>
	<nav>
            <span>Olá, <?php echo $nome_usuario; ?>!</span>
            <a href="historico.php">Meu Histórico</a>
            <a href="api/logout.php">Sair</a>
        </nav>
    </header>

    <div class="container">
        <h1 class="titulo">Simulados Disponíveis</h1>
        <div id="simulados-disponiveis" class="simulados-grid">
            <p>Carregando...</p>
        </div>
        
        <hr style="margin: 50px 0; border: 1px solid #ddd; border-top: none;">
        
        <h1 class="titulo">Outros Simulados</h1>
        <div id="simulados-nao-disponiveis" class="simulados-grid">
            <p>Carregando...</p>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const containerDisponiveis = document.getElementById('simulados-disponiveis');
        const containerNaoDisponiveis = document.getElementById('simulados-nao-disponiveis');

        async function carregarSimulados() {
            containerDisponiveis.innerHTML = '<p>Carregando...</p>';
            containerNaoDisponiveis.innerHTML = '<p>Carregando...</p>';
            try {
                const response = await fetch('api/simulado/listar.php');
                if (!response.ok) {
                    if (response.status === 403) window.location.href = 'index.php';
                    throw new Error('Não foi possível carregar os simulados.');
                }
                const data = await response.json();
                const { disponiveis, nao_disponiveis, possui_solicitacao_global } = data;

                // Renderiza Simulados Disponíveis
                containerDisponiveis.innerHTML = '';
                if (disponiveis.length === 0) {
                    containerDisponiveis.innerHTML = '<p>Nenhum simulado liberado para você no momento. Solicite o acesso na seção "Outros Simulados" abaixo.</p>';
                } else {
                    disponiveis.forEach(simulado => {
                        containerDisponiveis.innerHTML += `
                            <div class="simulado-card">
                                <div>
                                    <h2>${simulado.titulo}</h2>
                                    <p>${simulado.descricao || 'Prepare-se para o exame com 15 perguntas desafiadoras.'}</p>
                                </div>
                                <a href="simulado.php?id=${simulado.id}" class="botao">Iniciar Simulado</a>
                            </div>`;
                    });
                }

                // Renderiza Simulados Não Disponíveis
                containerNaoDisponiveis.innerHTML = '';
                if (nao_disponiveis.length === 0) {
                    containerNaoDisponiveis.innerHTML = '<p>Ótimo! Você já tem acesso a todos os simulados disponíveis.</p>';
                } else {
                    nao_disponiveis.forEach(simulado => {
                        let botaoHTML;
                        if (possui_solicitacao_global) {
                            // Se já existe QUALQUER solicitação pendente, desabilita TODOS os botões
                            const textoBotao = simulado.solicitacao_pendente ? 'Solicitação Pendente' : 'Aguardando Liberação';
                            botaoHTML = `<button class="botao" disabled title="Aguarde a resposta da sua solicitação pendente.">${textoBotao}</button>`;
                        } else {
                            // Se não há nenhuma solicitação, o botão fica ativo
                            botaoHTML = `<button class="botao solicitar botao-solicitar" data-id="${simulado.id}">Solicitar Acesso</button>`;
                        }
                        
                        containerNaoDisponiveis.innerHTML += `
                            <div class="simulado-card">
                                <div>
                                    <h2>${simulado.titulo}</h2>
                                    <p>${simulado.descricao || 'Solicite o acesso para realizar este simulado.'}</p>
                                </div>
                                ${botaoHTML}
                            </div>`;
                    });
                }
            } catch (error) {
                console.error(error);
                containerDisponiveis.innerHTML = '<p style="color:red;">Ocorreu um erro ao carregar.</p>';
                containerNaoDisponiveis.innerHTML = '<p style="color:red;">Ocorreu um erro ao carregar.</p>';
            }
        }

        // Adiciona um listener para os botões de solicitar acesso
        if(containerNaoDisponiveis) {
            containerNaoDisponiveis.addEventListener('click', async function(event) {
                if (event.target.classList.contains('botao-solicitar')) {
                    const botao = event.target;
                    const simuladoId = botao.dataset.id;
                    
                    botao.disabled = true;
                    botao.textContent = 'Enviando...';

                    const formData = new FormData();
                    formData.append('simulado_id', simuladoId);

                    try {
                        const response = await fetch('api/usuario/solicitar_acesso.php', {
                            method: 'POST',
                            body: formData
                        });
                        const result = await response.json();
                        alert(result.message);
                        // Recarrega a lista para atualizar o status de todos os botões
                        carregarSimulados();
                    } catch (error) {
                        console.error(error);
                        alert('Erro de comunicação com o servidor.');
                        // Recarrega para voltar ao estado original
                        carregarSimulados();
                    }
                }
            });
        }
        
        // Carrega os simulados ao iniciar a página
        carregarSimulados();
    });
    </script>

</body>
</html>
