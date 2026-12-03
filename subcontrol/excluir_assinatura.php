<?php
// RF07: excluir uma assinatura (RN11: DELETE real, ela some da listagem)
require 'verifica_login.php';
require 'conexao.php';

// Só aceita POST (vindo do botão "Excluir"); abrir pela URL não apaga nada
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id'] ?? 0;

    // RN10: apaga só se a assinatura pertencer ao usuário logado
    $consulta = $pdo->prepare('DELETE FROM assinaturas WHERE id = ? AND usuario_id = ?');
    $consulta->execute([$id, $_SESSION['usuario_id']]);

    // rowCount() diz quantas linhas foram apagadas
    if ($consulta->rowCount() > 0) {
        header('Location: assinaturas.php?msg=excluida');
        exit;
    }
}

header('Location: assinaturas.php');
exit;
