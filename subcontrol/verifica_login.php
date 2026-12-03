<?php
// Incluído no topo de TODAS as páginas internas (RNF01).
// Se não existir usuário na sessão, a pessoa não está logada: volta para o login.
session_start();

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}
