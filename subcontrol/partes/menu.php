<?php
// Menu lateral das páginas internas.
// A variável $pagina (definida na página) diz qual item recebe a classe "ativo".
?>
<aside class="menu-lateral">
    <div class="logo">
        <?php if ($tem_logo): ?>
            <img src="img/logo.png" alt="SubControl">
        <?php else: ?>
            SubControl
        <?php endif; ?>
    </div>

    <nav>
        <a href="dashboard.php" class="<?= $pagina == 'inicio' ? 'ativo' : '' ?>">
            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z"/></svg>
            Início
        </a>
        <a href="assinaturas.php" class="<?= $pagina == 'assinaturas' ? 'ativo' : '' ?>">
            <svg class="icone-svg" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/></svg>
            Assinaturas
        </a>
        <a href="alertas.php" class="<?= $pagina == 'alertas' ? 'ativo' : '' ?>">
            <svg class="icone-svg" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
            Alertas
        </a>
        <a href="perfil.php" class="<?= $pagina == 'perfil' ? 'ativo' : '' ?>">
            <svg class="icone-svg" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
            Perfil
        </a>
    </nav>

    <a href="logout.php" class="sair">
        <svg class="icone-svg" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
        Sair
    </a>
</aside>
