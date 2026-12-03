<?php
// RF01: criar conta de usuário
session_start();
require 'conexao.php';

// Quem já está logado não precisa criar conta
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$erros = [];
$nome  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nome           = trim($_POST['nome'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $senha_digitada = $_POST['senha'] ?? '';
    $confirmacao    = $_POST['confirmar_senha'] ?? '';

    // Validação no servidor: garante a regra mesmo se o JavaScript for desligado
    if ($nome == '') {
        $erros[] = 'Informe seu nome completo.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { // RN01: formato do e-mail
        $erros[] = 'Informe um e-mail válido.';
    }
    if (strlen($senha_digitada) < 6) {
        $erros[] = 'A senha deve ter pelo menos 6 caracteres.';
    }
    if ($senha_digitada !== $confirmacao) { // RN02
        $erros[] = 'A senha e a confirmação de senha não são iguais.';
    }

    // RN01: o e-mail não pode estar cadastrado por outra pessoa
    if (empty($erros)) {
        $consulta = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $consulta->execute([$email]);
        if ($consulta->fetch()) {
            $erros[] = 'Este e-mail já está cadastrado.';
        }
    }

    // Tudo certo: grava o usuário com a senha criptografada (hash)
    if (empty($erros)) {
        $hash = password_hash($senha_digitada, PASSWORD_DEFAULT);
        $consulta = $pdo->prepare('INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)');
        $consulta->execute([$nome, $email, $hash]);

        header('Location: login.php?cadastro=ok');
        exit;
    }
}

$titulo = 'Criar conta';
require 'partes/topo.php';
?>

<div class="tela-dividida">
    <div class="lado-marca">
        <a href="index.php" class="logo">
            <?php if ($tem_logo): ?>
                <img src="img/logo.png" alt="SubControl">
            <?php else: ?>
                SubControl
            <?php endif; ?>
        </a>
        <p class="frase">Suas assinaturas sempre sob controle.</p>
        <p class="rodape-marca">Organize seus serviços, acompanhe seus gastos e receba alertas de renovação.</p>
    </div>

    <div class="lado-formulario">
        <div class="caixa-formulario">
            <p class="etiqueta-pequena">Controle financeiro</p>
            <h1>Crie sua conta</h1>
            <p class="descricao">Crie sua conta gratuitamente e comece a organizar suas assinaturas hoje.</p>

            <!-- Caixa de erros: o PHP preenche ao enviar, e o JavaScript reaproveita a mesma caixa -->
            <div id="erros" class="mensagem mensagem-erro" <?= empty($erros) ? 'hidden' : '' ?>>
                <?php foreach ($erros as $erro): ?>
                    <p><?= htmlspecialchars($erro) ?></p>
                <?php endforeach; ?>
            </div>

            <!-- novalidate: desliga os balões do navegador para mostrar as nossas mensagens -->
            <form method="post" action="cadastro.php" novalidate onsubmit="return validarCadastro()">
                <div class="campo">
                    <label for="nome">Nome completo</label>
                    <input type="text" id="nome" name="nome" maxlength="100" autocomplete="name"
                           value="<?= htmlspecialchars($nome) ?>">
                </div>

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" maxlength="150" autocomplete="email"
                           value="<?= htmlspecialchars($email) ?>">
                </div>

                <div class="campo">
                    <label for="senha">Senha</label>
                    <div class="campo-senha">
                        <input type="password" id="senha" name="senha" autocomplete="new-password">
                        <button type="button" class="botao-olho" title="Mostrar senha" onclick="alternarSenha('senha', this)">
                            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <div class="campo">
                    <label for="confirmar_senha">Confirmar senha</label>
                    <div class="campo-senha">
                        <input type="password" id="confirmar_senha" name="confirmar_senha" autocomplete="new-password">
                        <button type="button" class="botao-olho" title="Mostrar senha" onclick="alternarSenha('confirmar_senha', this)">
                            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="botao">Criar minha conta</button>
            </form>

            <p class="troca-tela">Já tem uma conta? <a href="login.php">Fazer login</a></p>
        </div>
    </div>
</div>

<?php require 'partes/rodape.php'; ?>
