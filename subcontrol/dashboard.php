<?php
// RF10 e RF11: painel principal com o resumo dos gastos
require 'verifica_login.php';
require 'conexao.php';
require 'funcoes.php';

// "Usuário Teste" -> "Usuário"
$primeiro_nome = explode(' ', $_SESSION['usuario_nome'])[0];

// RN09: os gastos consideram só as assinaturas ATIVAS do usuário logado
$sql = "SELECT a.valor, a.periodicidade, c.nome AS categoria
        FROM assinaturas a
        JOIN categorias c ON c.id = a.categoria_id
        WHERE a.usuario_id = ? AND a.status = 'ativa'";
$consulta = $pdo->prepare($sql);
$consulta->execute([$_SESSION['usuario_id']]);
$ativas = $consulta->fetchAll();

// Soma o custo mensal equivalente de cada assinatura,
// no total e separado por categoria
$gasto_mensal  = 0;
$por_categoria = [];

foreach ($ativas as $assinatura) {
    $mensal = custoMensal($assinatura['valor'], $assinatura['periodicidade']);
    $gasto_mensal += $mensal;

    $nome = $assinatura['categoria'];
    if (!isset($por_categoria[$nome])) {
        $por_categoria[$nome] = 0;
    }
    $por_categoria[$nome] += $mensal;
}

$total_ativas   = count($ativas);
$projecao_anual = $gasto_mensal * 12;

arsort($por_categoria); // categoria que mais gasta aparece primeiro

// Próxima renovação: a assinatura ativa com a data mais próxima, a partir de hoje
$sql = "SELECT servico, valor, periodicidade, data_renovacao, UPPER(LEFT(servico, 1)) AS inicial
        FROM assinaturas
        WHERE usuario_id = ? AND status = 'ativa' AND data_renovacao >= CURDATE()
        ORDER BY data_renovacao
        LIMIT 1";
$consulta = $pdo->prepare($sql);
$consulta->execute([$_SESSION['usuario_id']]);
$proxima = $consulta->fetch();

$titulo = 'Início';
$pagina = 'inicio';
require 'partes/topo.php';
?>

<div class="cabecalho-pagina">
    <div>
        <p class="subtitulo">Visão geral</p>
        <h1>Olá, <?= htmlspecialchars($primeiro_nome) ?>!</h1>
        <p class="item-detalhes">Aqui está o resumo das suas assinaturas.</p>
    </div>
    <a href="nova_assinatura.php" class="botao">Nova assinatura →</a>
</div>

<!-- Três cards com os números principais -->
<div class="resumo-cards">
    <div class="card">
        <p class="card-rotulo">Assinaturas ativas</p>
        <p class="card-numero"><?= $total_ativas ?></p>
    </div>
    <div class="card">
        <p class="card-rotulo">Gasto mensal</p>
        <p class="card-numero valor-verde"><?= formatarDinheiro($gasto_mensal) ?></p>
    </div>
    <div class="card">
        <p class="card-rotulo">Projeção anual</p>
        <p class="card-numero valor-verde"><?= formatarDinheiro($projecao_anual) ?></p>
    </div>
</div>

<div class="painel-grid">
    <div class="card">
        <h2>Próxima renovação</h2>

        <?php if ($proxima): ?>
            <?php
            // Texto da etiqueta: "Hoje", "Amanhã" ou "Em X dias"
            $dias = diasAte($proxima['data_renovacao']);
            if ($dias == 0) {
                $texto_dias = 'Hoje';
            } elseif ($dias == 1) {
                $texto_dias = 'Amanhã';
            } else {
                $texto_dias = "Em $dias dias";
            }
            ?>
            <div class="proxima">
                <div class="inicial"><?= htmlspecialchars($proxima['inicial']) ?></div>
                <div>
                    <p class="proxima-nome"><?= htmlspecialchars($proxima['servico']) ?></p>
                    <p class="item-detalhes"><?= formatarData($proxima['data_renovacao']) ?></p>
                </div>
            </div>
            <p class="proxima-valor">
                <?= formatarDinheiro($proxima['valor']) ?>
                <span class="item-detalhes"><?= $proxima['periodicidade'] ?></span>
            </p>
            <span class="etiqueta etiqueta-suspensa"><?= $texto_dias ?></span>
        <?php else: ?>
            <p class="item-detalhes">Nenhuma renovação prevista entre as assinaturas ativas.</p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h2>Gastos por categoria</h2>
        <p class="item-detalhes">Custo mensal das assinaturas ativas.</p>

        <?php if (empty($por_categoria)): ?>
            <p class="vazio">Cadastre assinaturas ativas para ver seus gastos por categoria.</p>
        <?php else: ?>
            <?php foreach ($por_categoria as $nome => $valor): ?>
                <?php
                // Largura da barra = quanto a categoria representa do gasto mensal (em %)
                $porcentagem = round($valor / $gasto_mensal * 100);
                ?>
                <div class="categoria-linha">
                    <div class="categoria-texto">
                        <span><?= htmlspecialchars($nome) ?></span>
                        <strong><?= formatarDinheiro($valor) ?></strong>
                    </div>
                    <div class="barra-fundo">
                        <div class="barra-preenchida" style="width: <?= $porcentagem ?>%"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require 'partes/rodape.php'; ?>
