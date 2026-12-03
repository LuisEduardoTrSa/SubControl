<?php
// RF03: ver e editar o perfil do usuário
require 'verifica_login.php';
require 'conexao.php';

// Busca os dados do usuário logado (a inicial já vem pronta do banco)
$consulta = $pdo->prepare('SELECT nome, email, senha, receber_alertas, UPPER(LEFT(nome, 1)) AS inicial
                           FROM usuarios WHERE id = ?');
$consulta->execute([$_SESSION['usuario_id']]);
$usuario = $consulta->fetch();

// Valores mostrados no formulário (se der erro, mostram o que foi digitado)
$nome_form    = $usuario['nome'];
$alertas_form = $usuario['receber_alertas'];
$erros_dados  = [];
$erros_senha  = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // A página tem dois formulários; o campo escondido "acao" diz qual foi enviado
    $acao = $_POST['acao'] ?? '';

    // ----- Formulário 1: informações pessoais -----
    if ($acao == 'dados') {
        $nome_form    = trim($_POST['nome'] ?? '');
        $alertas_form = isset($_POST['receber_alertas']) ? 1 : 0;

        if ($nome_form == '') {
            $erros_dados[] = 'Informe seu nome completo.';
        }

        if (empty($erros_dados)) {
            $consulta = $pdo->prepare('UPDATE usuarios SET nome = ?, receber_alertas = ? WHERE id = ?');
            $consulta->execute([$nome_form, $alertas_form, $_SESSION['usuario_id']]);

            // Atualiza a sessão para o novo nome aparecer na barra superior
            $_SESSION['usuario_nome'] = $nome_form;

            header('Location: perfil.php?msg=dados');
            exit;
        }
    }

    // ----- Formulário 2: alterar senha -----
    if ($acao == 'senha') {
        $senha_atual = $_POST['senha_atual'] ?? '';
        $nova_senha  = $_POST['nova_senha'] ?? '';
        $confirmacao = $_POST['confirmar_senha'] ?? '';

        // Confere se a senha atual bate com o hash salvo no banco
        if (!password_verify($senha_atual, $usuario['senha'])) {
            $erros_senha[] = 'A senha atual está incorreta.';
        }
        if (strlen($nova_senha) < 6) {
            $erros_senha[] = 'A nova senha deve ter pelo menos 6 caracteres.';
        }
        if ($nova_senha !== $confirmacao) { // RN02
            $erros_senha[] = 'A nova senha e a confirmação não são iguais.';
        }

        if (empty($erros_senha)) {
            $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $consulta = $pdo->prepare('UPDATE usuarios SET senha = ? WHERE id = ?');
            $consulta->execute([$hash, $_SESSION['usuario_id']]);

            header('Location: perfil.php?msg=senha');
            exit;
        }
    }
}

$msg = $_GET['msg'] ?? '';

$titulo = 'Meu perfil';
$pagina = 'perfil';
require 'partes/topo.php';
?>

<div class="cabecalho-pagina">
    <div>
        <p class="subtitulo">Sua conta</p>
        <h1>Meu perfil</h1>
        <p class="item-detalhes">Gerencie seus dados e preferências de notificação.</p>
    </div>
</div>

<div class="perfil-grid">
    <!-- Card verde-escuro com o resumo da conta -->
    <div class="card card-perfil">
        <div class="avatar"><?= htmlspecialchars($usuario['inicial']) ?></div>
        <p class="perfil-nome"><?= htmlspecialchars($usuario['nome']) ?></p>
        <p class="perfil-email"><?= htmlspecialchars($usuario['email']) ?></p>

        <div class="conta-protegida">
            <svg class="icone-svg" viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            <p><strong>Conta protegida</strong> — seus dados de assinaturas são privados e vinculados exclusivamente à sua conta.</p>
        </div>
    </div>

    <div class="perfil-formularios">
        <!-- Formulário 1: informações pessoais -->
        <form class="card" method="post" action="perfil.php" novalidate onsubmit="return validarPerfil()">
            <input type="hidden" name="acao" value="dados">
            <h2>Informações pessoais</h2>

            <?php if ($msg == 'dados'): ?>
                <div class="mensagem mensagem-sucesso">Alterações salvas com sucesso!</div>
            <?php endif; ?>

            <div id="erros" class="mensagem mensagem-erro" <?= empty($erros_dados) ? 'hidden' : '' ?>>
                <?php foreach ($erros_dados as $erro): ?>
                    <p><?= htmlspecialchars($erro) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="campo">
                <label for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" maxlength="100"
                       value="<?= htmlspecialchars($nome_form) ?>">
            </div>

            <label class="campo-check">
                <input type="checkbox" name="receber_alertas" <?= $alertas_form ? 'checked' : '' ?>>
                Alertas de renovação
            </label>
            <p class="dica">Mostra avisos das assinaturas que renovam nos próximos 7 dias.</p>

            <div class="acoes-formulario">
                <button type="submit" class="botao">Salvar alterações</button>
            </div>
        </form>

        <!-- Formulário 2: alterar senha (opcional) -->
        <form class="card" method="post" action="perfil.php" novalidate onsubmit="return validarSenha()">
            <input type="hidden" name="acao" value="senha">
            <h2>Alterar senha</h2>
            <p class="dica-topo">Preencha só se quiser trocar sua senha.</p>

            <?php if ($msg == 'senha'): ?>
                <div class="mensagem mensagem-sucesso">Senha alterada com sucesso!</div>
            <?php endif; ?>

            <div id="erros-senha" class="mensagem mensagem-erro" <?= empty($erros_senha) ? 'hidden' : '' ?>>
                <?php foreach ($erros_senha as $erro): ?>
                    <p><?= htmlspecialchars($erro) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="campo">
                <label for="senha_atual">Senha atual</label>
                <div class="campo-senha">
                    <input type="password" id="senha_atual" name="senha_atual" autocomplete="current-password">
                    <button type="button" class="botao-olho" title="Mostrar senha" onclick="alternarSenha('senha_atual', this)">
                        <svg class="icone-svg" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    </button>
                </div>
            </div>

            <div class="linha-campos">
                <div class="campo">
                    <label for="nova_senha">Nova senha</label>
                    <div class="campo-senha">
                        <input type="password" id="nova_senha" name="nova_senha" autocomplete="new-password">
                        <button type="button" class="botao-olho" title="Mostrar senha" onclick="alternarSenha('nova_senha', this)">
                            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="campo">
                    <label for="confirmar_senha">Confirmar nova senha</label>
                    <div class="campo-senha">
                        <input type="password" id="confirmar_senha" name="confirmar_senha" autocomplete="new-password">
                        <button type="button" class="botao-olho" title="Mostrar senha" onclick="alternarSenha('confirmar_senha', this)">
                            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="acoes-formulario">
                <button type="submit" class="botao botao-secundario">Alterar senha</button>
            </div>
        </form>
    </div>
</div>

<?php require 'partes/rodape.php'; ?>
