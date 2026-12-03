<?php
// Página inicial pública: apresenta o SubControl
session_start();

// Quem já está logado não precisa ver a apresentação: vai direto para o painel
if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$titulo = 'Início';
require 'partes/topo.php';
?>

<header class="topo-inicio">
    <div class="logo">
        <?php if ($tem_logo): ?>
            <img src="img/logo.png" alt="SubControl">
        <?php else: ?>
            SubControl
        <?php endif; ?>
    </div>
    <nav>
        <a href="login.php" class="botao botao-secundario">Entrar</a>
        <a href="cadastro.php" class="botao">Criar conta</a>
    </nav>
</header>

<section class="destaque-inicio">
    <p class="etiqueta-pequena">Controle financeiro</p>
    <h1>Suas assinaturas sempre sob controle.</h1>
    <p>Cadastre seus serviços, descubra quanto você gasta por mês e por ano e saiba antes quando cada cobrança vai renovar.</p>
    <a href="cadastro.php" class="botao botao-claro">Começar agora</a>
</section>

<section class="recursos">
    <div class="card recurso">
        <div class="recurso-icone">
            <svg class="icone-svg" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>
        </div>
        <h3>Tudo em um só lugar</h3>
        <p>Cadastre Netflix, Spotify e todos os outros serviços que você assina em uma única lista.</p>
    </div>

    <div class="card recurso">
        <div class="recurso-icone">
            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M4 20V12M10 20V6M16 20v-9M21 20H3"/></svg>
        </div>
        <h3>Gastos mensais e anuais</h3>
        <p>Veja quanto suas assinaturas custam por mês e a projeção para o ano inteiro.</p>
    </div>

    <div class="card recurso">
        <div class="recurso-icone">
            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/></svg>
        </div>
        <h3>Organizado por categorias</h3>
        <p>Separe por streaming, música, jogos, armazenamento em nuvem, educação e outros.</p>
    </div>

    <div class="card recurso">
        <div class="recurso-icone">
            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
        </div>
        <h3>Alertas de renovação</h3>
        <p>Saiba quais cobranças vão acontecer nos próximos 7 dias e não seja pego de surpresa.</p>
    </div>
</section>

<footer class="rodape-inicio">
    <p>O SubControl não faz pagamentos nem cancela serviços: ele ajuda você a organizar e acompanhar suas assinaturas.</p>
    <p>Projeto acadêmico · Desenvolvimento Web · CEUB</p>
</footer>

<?php require 'partes/rodape.php'; ?>
