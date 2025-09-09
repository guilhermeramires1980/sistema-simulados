<?php
session_name('SIMULADOS_SESSION');
session_start();
// Se o usuário não estiver logado, redireciona para o login
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'usuario') {
    header('Location: index.php');
    exit;
}
// Pega o ID do simulado da URL
$simulado_id = $_GET['id'] ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulado em Andamento</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f0f2f5; margin: 0; }
        .header { background-color: #45276b; color: white; padding: 15px 30px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .header .titulo-simulado { font-size: 1.5em; font-weight: bold; }
        .container { max-width: 800px; margin: 40px auto; padding: 30px; background-color: #fff; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        #loading { text-align: center; font-size: 1.2em; }
        #quiz-box { display: none; }
        .contador-pergunta { font-size: 1.2em; font-weight: bold; color: #45276b; margin-bottom: 10px; }
        .tipo-pergunta-aviso { font-size: 0.9em; color: #6c757d; margin-bottom: 20px; font-style: italic; }
        .texto-pergunta { font-size: 1.4em; margin-bottom: 25px; line-height: 1.5; }
        .respostas-lista { list-style: none; padding: 0; margin: 0; }
        .respostas-lista li { margin-bottom: 15px; }
        .respostas-lista label { display: block; padding: 15px; border: 1px solid #ddd; border-radius: 6px; cursor: pointer; transition: background-color 0.2s, border-color 0.2s; }
        .respostas-lista label:hover { background-color: #f0f2f5; }
        .respostas-lista input { margin-right: 10px; transform: scale(1.2); }
        .navegacao { margin-top: 30px; display: flex; justify-content: space-between; }
        .botao { background-color: #6c757d; color: white; padding: 12px 25px; border: none; border-radius: 6px; font-weight: bold; font-size: 1em; cursor: pointer; transition: background-color 0.3s; }
        .botao:disabled { background-color: #ccc; cursor: not-allowed; }
        .botao-finalizar { background-color: #28a745; }
        .botao-finalizar:hover { background-color: #218838; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); }
        .modal-content { background-color: #fff; margin: 5% auto; padding: 30px; border-radius: 8px; width: 80%; max-width: 700px; position: relative; }
        .close-button { color: #aaa; position: absolute; top: 10px; right: 20px; font-size: 28px; font-weight: bold; cursor: pointer; }
        .botao.secundario { background-color: #6c757d; }
        .resumo-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; border-bottom: 1px solid #eee; }
        .resumo-texto span { display: block; font-size: 0.9em; color: #6c757d; }
        .resumo-texto span.nao-respondida { color: #dc3545; font-weight: bold; }
        .botao-editar-resposta { background-color: #007bff; font-size: 0.8em; padding: 5px 10px; }
    </style>
</head>
<body>

    <header class="header">
        <div id="titulo-simulado" class="titulo-simulado">Carregando Simulado...</div>
        <a href="dashboard.php" style="color:white; text-decoration:none;">Voltar ao Painel</a>
    </header>

    <div class="container">
        <div id="loading">Carregando questões, por favor aguarde...</div>
        
        <div id="quiz-box">
            <div id="contador-pergunta" class="contador-pergunta"></div>
            <div id="tipo-pergunta-aviso" class="tipo-pergunta-aviso"></div>
            <p id="texto-pergunta" class="texto-pergunta"></p>
            <ul id="respostas-lista" class="respostas-lista"></ul>
            <div class="navegacao">
                <button id="btn-anterior" class="botao">Anterior</button>
                <button id="btn-proxima" class="botao">Próxima</button>
                <button id="btn-finalizar" class="botao botao-finalizar" style="display: none;">Finalizar Simulado</button>
            </div>
        </div>
    </div>

    <div id="modal-resumo" class="modal">
        <div class="modal-content">
            <span id="close-modal-resumo" class="close-button">&times;</span>
            <h2>Resumo de Suas Respostas</h2>
            <p>Verifique suas respostas abaixo. Você pode clicar em "Editar" para voltar a uma pergunta específica.</p>
            <div id="resumo-conteudo"></div>
            <div class="navegacao">
                <button id="btn-voltar-edicao" class="botao secundario">Voltar e Editar</button>
                <button id="btn-enviar-final" class="botao botao-finalizar">Enviar Definitivamente</button>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', async function() {
        // Mapeamento de Elementos
        const loadingDiv = document.getElementById('loading');
        const quizBox = document.getElementById('quiz-box');
        const tituloSimulado = document.getElementById('titulo-simulado');
        const contadorPergunta = document.getElementById('contador-pergunta');
        const tipoPerguntaAviso = document.getElementById('tipo-pergunta-aviso');
        const textoPergunta = document.getElementById('texto-pergunta');
        const respostasLista = document.getElementById('respostas-lista');
        const btnAnterior = document.getElementById('btn-anterior');
        const btnProxima = document.getElementById('btn-proxima');
        const btnFinalizar = document.getElementById('btn-finalizar');
        const modalResumo = document.getElementById('modal-resumo');
        const closeModalResumo = document.getElementById('close-modal-resumo');
        const resumoConteudo = document.getElementById('resumo-conteudo');
        const btnVoltarEdicao = document.getElementById('btn-voltar-edicao');
        const btnEnviarFinal = document.getElementById('btn-enviar-final');
        const simuladoId = <?php echo json_encode($simulado_id); ?>;
        
        let perguntas = [];
        let perguntaAtualIndex = 0;
        let respostasUsuario = {}; // Objeto: { perguntaId: [respostaId1, respostaId2, ...] }

        function renderizarPergunta() {
            const pergunta = perguntas[perguntaAtualIndex];
            const inputType = pergunta.tipo === 'multipla_escolha' ? 'checkbox' : 'radio';
            const inputName = `resposta-${pergunta.id}`;
            
            contadorPergunta.textContent = `Pergunta ${perguntaAtualIndex + 1} de ${perguntas.length}`;
            tipoPerguntaAviso.textContent = pergunta.tipo === 'multipla_escolha' ? 'Esta pergunta pode ter mais de uma resposta correta.' : 'Esta pergunta tem apenas uma resposta correta.';
            textoPergunta.textContent = pergunta.texto_pergunta;
            respostasLista.innerHTML = '';

            pergunta.respostas.forEach(resposta => {
                const li = document.createElement('li');
                const inputId = `resp-${resposta.id}`;
                const respostasSalvas = respostasUsuario[pergunta.id] || [];
                const isChecked = respostasSalvas.includes(resposta.id.toString());
                
                li.innerHTML = `
                    <label for="${inputId}">
                        <input type="${inputType}" name="${inputName}" id="${inputId}" value="${resposta.id}" ${isChecked ? 'checked' : ''}>
                        ${resposta.texto_resposta}
                    </label>
                `;
                respostasLista.appendChild(li);
            });
            
            btnAnterior.disabled = perguntaAtualIndex === 0;
            const isLastQuestion = perguntaAtualIndex === perguntas.length - 1;
            btnProxima.style.display = isLastQuestion ? 'none' : 'block';
            btnFinalizar.style.display = isLastQuestion ? 'block' : 'none';
        }

        function abrirModalResumo() {
            resumoConteudo.innerHTML = '';
            perguntas.forEach((pergunta, index) => {
                const respostasIds = respostasUsuario[pergunta.id] || [];
                let textoResposta = '<span class="nao-respondida">Não respondida</span>';
                if (respostasIds.length > 0) {
                    textoResposta = '<span>Suas respostas:<ul>';
                    respostasIds.forEach(respId => {
                        const resposta = pergunta.respostas.find(r => r.id == respId);
                        if(resposta) textoResposta += `<li>${resposta.texto_resposta}</li>`;
                    });
                    textoResposta += '</ul></span>';
                }
                const textoPerguntaCurto = pergunta.texto_pergunta.length > 80 ? pergunta.texto_pergunta.substring(0, 80) + '...' : pergunta.texto_pergunta;
                resumoConteudo.innerHTML += `<div class="resumo-item"><div class="resumo-texto"><strong>${index + 1}. ${textoPerguntaCurto}</strong>${textoResposta}</div><button class="botao botao-editar-resposta" data-index="${index}">Editar</button></div>`;
            });
            modalResumo.style.display = 'block';
        }
        function fecharModalResumo() { modalResumo.style.display = 'none'; }

        async function submeterTeste() {
            if (!confirm('Tem certeza que deseja enviar suas respostas? Esta ação é definitiva.')) return;
            const submissao = { simulado_id: simuladoId, respostas_usuario: respostasUsuario };
            try {
                btnEnviarFinal.disabled = true; btnEnviarFinal.textContent = 'Enviando...';
                const response = await fetch('api/simulado/submeter.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(submissao) });
                const result = await response.json();
                if (response.ok && result.status === 'success') {
                    window.location.href = `resultado.php?id=${result.historico_id}`;
                } else {
                    alert('Erro: ' + result.message);
                    btnEnviarFinal.disabled = false; btnEnviarFinal.textContent = 'Enviar Definitivamente';
                }
            } catch (error) {
                alert('Falha na comunicação com o servidor.');
                btnEnviarFinal.disabled = false; btnEnviarFinal.textContent = 'Enviar Definitivamente';
            }
        }

        // --- EVENT LISTENERS ---
        btnProxima.addEventListener('click', () => { if (perguntaAtualIndex < perguntas.length - 1) { perguntaAtualIndex++; renderizarPergunta(); } });
        btnAnterior.addEventListener('click', () => { if (perguntaAtualIndex > 0) { perguntaAtualIndex--; renderizarPergunta(); } });
        respostasLista.addEventListener('change', (event) => {
            const pergunta = perguntas[perguntaAtualIndex];
            const respostaId = event.target.value;
            if (pergunta.tipo === 'multipla_escolha') {
                if (!respostasUsuario[pergunta.id]) respostasUsuario[pergunta.id] = [];
                if (event.target.checked) {
                    respostasUsuario[pergunta.id].push(respostaId);
                } else {
                    respostasUsuario[pergunta.id] = respostasUsuario[pergunta.id].filter(id => id !== respostaId);
                }
            } else {
                respostasUsuario[pergunta.id] = [respostaId];
            }
        });
        btnFinalizar.addEventListener('click', abrirModalResumo);
        closeModalResumo.onclick = fecharModalResumo;
        btnVoltarEdicao.onclick = fecharModalResumo;
        btnEnviarFinal.onclick = submeterTeste;
        resumoConteudo.addEventListener('click', (event) => {
            if (event.target.classList.contains('botao-editar-resposta')) {
                perguntaAtualIndex = parseInt(event.target.dataset.index, 10);
                renderizarPergunta();
                fecharModalResumo();
            }
        });

        // --- INICIALIZAÇÃO DO SIMULADO ---
        (async function iniciarSimulado() {
            try {
                const response = await fetch(`api/simulado/questoes.php?id=${simuladoId}`);
                if (!response.ok) {
                    if (response.status === 403) window.location.href = 'index.php';
                    throw new Error('Falha ao carregar as questões.');
                }
                const data = await response.json();
                perguntas = data.perguntas;
                tituloSimulado.textContent = `Simulado: ${data.titulo}`;
                if (perguntas.length > 0) {
                    loadingDiv.style.display = 'none';
                    quizBox.style.display = 'block';
                    renderizarPergunta();
                } else {
                    loadingDiv.innerHTML = 'Não há perguntas cadastradas para este simulado.';
                }
            } catch (error) {
                console.error(error);
                loadingDiv.innerHTML = '<p style="color:red;">Ocorreu um erro ao carregar o simulado.</p>';
            }
        })();
    });
    </script>
</body>
</html>
