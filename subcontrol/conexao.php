<?php
// Dados de acesso ao MySQL. Se der erro de conexão, confira estas 4 variáveis.
$host    = 'localhost';
$banco   = 'subcontrol';
$usuario = 'root';
$senha   = '';

try {
    // PDO é a forma do PHP conversar com o banco de dados
    $pdo = new PDO("mysql:host=$host;dbname=$banco;charset=utf8mb4", $usuario, $senha);

    // Se uma consulta falhar, o PHP lança um erro em vez de falhar em silêncio
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Os resultados vêm como array com o nome das colunas: $linha['servico']
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo '<h2>Erro ao conectar ao banco de dados</h2>';
    echo '<p>Confira as variáveis $host, $banco, $usuario e $senha no arquivo conexao.php ';
    echo 'e se o MySQL está ligado e o banco.sql foi importado.</p>';
    echo '<p><small>Detalhe: ' . htmlspecialchars($e->getMessage()) . '</small></p>';
    exit;
}
