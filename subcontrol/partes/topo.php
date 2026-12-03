<?php
// Início de TODAS as páginas.
// Antes de incluir este arquivo, a página define:
//   $titulo -> texto que aparece na aba do navegador
//   $pagina -> só nas páginas internas: qual item do menu fica destacado
//              (quando $pagina existe, monta o menu lateral e a barra superior)

// Se o grupo colocar o arquivo img/logo.png, ele aparece; senão, mostramos o texto
$tem_logo = file_exists('img/logo.png');

// Nas páginas internas, conta os alertas para o sino (RN08):
// assinaturas ATIVAS que renovam entre hoje e daqui a 7 dias.
// O JOIN com usuarios faz o contador ficar 0 se o usuário desligou os alertas no perfil.
if (isset($pagina)) {
    $sql = "SELECT COUNT(*) FROM assinaturas a
            JOIN usuarios u ON u.id = a.usuario_id
            WHERE a.usuario_id = ?
              AND u.receber_alertas = 1
              AND a.status = 'ativa'
              AND a.data_renovacao BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY";
    $consulta = $pdo->prepare($sql);
    $consulta->execute([$_SESSION['usuario_id']]);
    $total_alertas = $consulta->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titulo) ?> | SubControl</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php if (isset($pagina)): ?>
    <?php require 'partes/menu.php'; ?>

    <div class="area-principal">
        <header class="barra-superior">
            <a href="alertas.php" class="sino" title="Alertas de renovação">
                <svg class="icone-svg" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                <?php if ($total_alertas > 0): ?>
                    <span class="contador"><?= $total_alertas ?></span>
                <?php endif; ?>
            </a>
            <div class="usuario-topo">
                <strong><?= htmlspecialchars($_SESSION['usuario_nome']) ?></strong>
                <span><?= htmlspecialchars($_SESSION['usuario_email']) ?></span>
            </div>
        </header>

        <main class="conteudo">
<?php endif; ?>
