// =====================================================
// SubControl - JavaScript do sistema (um único arquivo)
// O JavaScript AJUDA o usuário mostrando erros antes do envio.
// Quem GARANTE as regras é o PHP, que valida tudo de novo.
// =====================================================


// ---------- Funções de apoio ----------

// Mostra a lista de erros na caixa vermelha acima do formulário.
// Por padrão usa a caixa id="erros"; o perfil tem uma segunda caixa ("erros-senha").
function mostrarErros(erros, idCaixa = 'erros') {
    const caixa = document.getElementById(idCaixa);
    caixa.innerHTML = '';

    erros.forEach(function (erro) {
        const paragrafo = document.createElement('p');
        paragrafo.textContent = erro;
        caixa.appendChild(paragrafo);
    });

    // Sem erros, a caixa fica escondida
    caixa.hidden = erros.length === 0;
    if (erros.length > 0) {
        caixa.scrollIntoView();
    }
}

// RN01: confere o formato "algo@algo.algo"
function emailValido(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
}

// Botão de olho: troca o campo entre senha escondida e texto visível
function alternarSenha(idCampo, botao) {
    const campo = document.getElementById(idCampo);

    if (campo.type === 'password') {
        campo.type = 'text';
        botao.title = 'Ocultar senha';
    } else {
        campo.type = 'password';
        botao.title = 'Mostrar senha';
    }
}


// ---------- Contas de usuário ----------

// Chamada no onsubmit do cadastro.php. Retornar false impede o envio.
function validarCadastro() {
    const nome = document.getElementById('nome').value.trim();
    const email = document.getElementById('email').value.trim();
    const senha = document.getElementById('senha').value;
    const confirmacao = document.getElementById('confirmar_senha').value;
    const erros = [];

    if (nome === '') {
        erros.push('Informe seu nome completo.');
    }
    if (!emailValido(email)) {
        erros.push('Informe um e-mail válido.');
    }
    if (senha.length < 6) {
        erros.push('A senha deve ter pelo menos 6 caracteres.');
    }
    if (senha !== confirmacao) { // RN02
        erros.push('A senha e a confirmação de senha não são iguais.');
    }

    mostrarErros(erros);
    return erros.length === 0;
}

// Chamada no onsubmit do login.php
function validarLogin() {
    const email = document.getElementById('email').value.trim();
    const senha = document.getElementById('senha').value;
    const erros = [];

    if (!emailValido(email)) {
        erros.push('Informe um e-mail válido.');
    }
    if (senha === '') {
        erros.push('Informe sua senha.');
    }

    mostrarErros(erros);
    return erros.length === 0;
}


// ---------- Assinaturas: campos calculados ----------

// RN09: converte o valor de qualquer periodicidade para o custo de 1 mês
// (é a mesma regra da função custoMensal() do funcoes.php)
function custoMensal(valor, periodicidade) {
    if (periodicidade === 'trimestral') {
        return valor / 3;
    } else if (periodicidade === 'semestral') {
        return valor / 6;
    } else if (periodicidade === 'anual') {
        return valor / 12;
    }
    return valor; // mensal
}

// 39.9 -> "R$ 39,90"
function formatarReais(numero) {
    return numero.toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
}

// Preenche o "Resumo do custo" sempre que o usuário muda algum campo
function calcularCustos() {
    // Passo 1: lê o que o usuário digitou
    const valor = parseFloat(document.getElementById('valor').value);
    const periodicidade = document.getElementById('periodicidade').value;
    const data = document.getElementById('data_renovacao').value;

    // Passo 2: calcula o custo mensal (só se o valor e a periodicidade estiverem preenchidos)
    let mensal = 0;
    if (valor > 0 && periodicidade !== '') {
        mensal = custoMensal(valor, periodicidade);
    }

    // Passo 3: o custo anual é o mensal vezes 12 meses
    const anual = mensal * 12;

    // Passo 4: mostra os valores formatados em reais
    document.getElementById('custo_mensal').value = formatarReais(mensal);
    document.getElementById('custo_anual').value = formatarReais(anual);

    // Passo 5: calcula os dias até a renovação
    document.getElementById('dias_renovacao').value = textoDias(data);
}

// Transforma a data escolhida em um texto como "Renova em 12 dias"
function textoDias(data) {
    if (data === '') {
        return 'Informe a data';
    }

    // "hoje" à meia-noite, para contar só dias inteiros
    const hoje = new Date();
    hoje.setHours(0, 0, 0, 0);

    // O "T00:00:00" faz a data ser lida no horário do Brasil (sem ele, o dia pode vir errado)
    const renovacao = new Date(data + 'T00:00:00');

    // Subtrair datas dá milissegundos; 86400000 ms = 1 dia
    const dias = Math.round((renovacao - hoje) / 86400000);

    if (dias < 0) {
        return 'Data já passou';
    } else if (dias === 0) {
        return 'Renova hoje';
    } else if (dias === 1) {
        return 'Renova amanhã';
    }
    return 'Renova em ' + dias + ' dias';
}


// ---------- Assinaturas: validação ----------

// Chamada no onsubmit do formulário de assinatura (nova e editar)
function validarAssinatura() {
    const servico = document.getElementById('servico').value.trim();
    const valor = parseFloat(document.getElementById('valor').value);
    const periodicidade = document.getElementById('periodicidade').value;
    const categoria = document.getElementById('categoria_id').value;
    const data = document.getElementById('data_renovacao').value;
    const erros = [];

    // RN03: campos obrigatórios
    if (servico === '') {
        erros.push('Informe o nome do serviço.');
    }
    // RN04: valor numérico e maior que zero (parseFloat de campo vazio dá NaN, que não é > 0)
    if (!(valor > 0)) {
        erros.push('O valor deve ser um número maior que zero.');
    }
    if (periodicidade === '') {
        erros.push('Escolha a periodicidade.');
    }
    if (categoria === '') {
        erros.push('Escolha uma categoria.');
    }
    // RN12: data preenchida e válida
    if (data === '' || isNaN(new Date(data + 'T00:00:00').getTime())) {
        erros.push('Informe uma data de renovação válida.');
    }

    mostrarErros(erros);
    return erros.length === 0;
}


// ---------- Assinaturas: exclusão ----------

// Chamada no onsubmit do botão "Excluir": se o usuário clicar em "Cancelar", nada é enviado
function confirmarExclusao() {
    return confirm('Deseja excluir esta assinatura?');
}


// ---------- Perfil ----------

// Formulário "Informações pessoais"
function validarPerfil() {
    const nome = document.getElementById('nome').value.trim();
    const erros = [];

    if (nome === '') {
        erros.push('Informe seu nome completo.');
    }

    mostrarErros(erros);
    return erros.length === 0;
}

// Formulário "Alterar senha" (a senha atual é conferida no PHP, com password_verify)
function validarSenha() {
    const atual = document.getElementById('senha_atual').value;
    const nova = document.getElementById('nova_senha').value;
    const confirmacao = document.getElementById('confirmar_senha').value;
    const erros = [];

    if (atual === '') {
        erros.push('Informe sua senha atual.');
    }
    if (nova.length < 6) {
        erros.push('A nova senha deve ter pelo menos 6 caracteres.');
    }
    if (nova !== confirmacao) { // RN02
        erros.push('A nova senha e a confirmação não são iguais.');
    }

    mostrarErros(erros, 'erros-senha');
    return erros.length === 0;
}


// ---------- Ligando os cálculos ao formulário ----------

// Só existe nas páginas de nova assinatura e editar assinatura
const formAssinatura = document.getElementById('form-assinatura');

if (formAssinatura) {
    // "input" dispara a cada tecla; "change" ao trocar select, data e checkbox
    formAssinatura.addEventListener('input', calcularCustos);
    formAssinatura.addEventListener('change', calcularCustos);

    // Calcula logo ao abrir a página (na edição, os campos já vêm preenchidos)
    calcularCustos();
}
