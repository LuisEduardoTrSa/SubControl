<?php
// RF02: autenticar o usuário
session_start();
require 'conexao.php';

// Quem já está logado vai direto para o painel
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$erro  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email          = trim($_POST['email'] ?? '');
    $senha_digitada = $_POST['senha'] ?? '';

    // Busca o usuário pelo e-mail (prepared statement evita SQL Injection)
    $consulta = $pdo->prepare('SELECT id, nome, email, senha FROM usuarios WHERE email = ?');
    $consulta->execute([$email]);
    $usuario = $consulta->fetch();

    // password_verify compara a senha digitada com o hash salvo no banco
    if ($usuario && password_verify($senha_digitada, $usuario['senha'])) {
        // Gera um novo id de sessão ao logar (protege contra roubo de sessão)
        session_regenerate_id(true);

        $_SESSION['usuario_id']    = $usuario['id'];
        $_SESSION['usuario_nome']  = $usuario['nome'];
        $_SESSION['usuario_email'] = $usuario['email'];

        header('Location: dashboard.php');
        exit;
    }

    // Mensagem genérica: não revela se o erro foi no e-mail ou na senha
    $erro = 'E-mail ou senha incorretos.';
}

$titulo = 'Entrar';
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
            <h1>Bem-vindo de volta</h1>
            <p class="descricao">Acesse seu painel e acompanhe todos os seus gastos recorrentes em um só lugar.</p>

            <?php if (isset($_GET['cadastro']) && $_GET['cadastro'] == 'ok'): ?>
                <div class="mensagem mensagem-sucesso">Conta criada com sucesso! Faça login para continuar.</div>
            <?php endif; ?>

            <div id="erros" class="mensagem mensagem-erro" <?= $erro == '' ? 'hidden' : '' ?>>
                <p><?= htmlspecialchars($erro) ?></p>
            </div>

            <form method="post" action="login.php" novalidate onsubmit="return validarLogin()">
                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" autocomplete="email"
                           value="<?= htmlspecialchars($email) ?>">
                </div>

                <div class="campo">
                    <label for="senha">Senha</label>
                    <div class="campo-senha">
                        <input type="password" id="senha" name="senha" autocomplete="current-password">
                        <button type="button" class="botao-olho" title="Mostrar senha" onclick="alternarSenha('senha', this)">
                            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="botao">Entrar na minha conta</button>
            </form>

            <p class="troca-tela">Ainda não tem conta? <a href="cadastro.php">Cadastre-se</a></p>
        </div>
    </div>
</div>

<?php require 'partes/rodape.php'; ?>
