<?php
// RF13: encerra a sessão do usuário
session_start();

$_SESSION = [];     // apaga os dados guardados (id, nome, e-mail)
session_destroy();  // destrói a sessão no servidor

header('Location: login.php');
exit;
