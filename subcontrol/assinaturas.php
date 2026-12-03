<?php
// RF05 e RF08: listar, pesquisar e filtrar as assinaturas do usuário
require 'verifica_login.php';
require 'conexao.php';
require 'funcoes.php';

$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY id')->fetchAll();

// Filtros vêm pela URL (formulário GET). Vazio = sem filtro.
$busca            = trim($_GET['busca'] ?? '');
$filtro_categoria = $_GET['categoria'] ?? '';
$filtro_status    = $_GET['status'] ?? '';

// A consulta começa SEMPRE filtrando pelo usuário logado (RN10)
// e recebe um pedaço a mais para cada filtro preenchido.
// UPPER(LEFT(...)) já devolve a primeira letra do serviço em maiúscula (ex.: "N").
$sql = 'SELECT a.*, c.nome AS categoria, UPPER(LEFT(a.servico, 1)) AS inicial
        FROM assinaturas a
        JOIN categorias c ON c.id = a.categoria_id
        WHERE a.usuario_id = ?';
$parametros = [$_SESSION['usuario_id']];

if ($busca != '') {
    $sql .= ' AND a.servico LIKE ?';
    $parametros[] = '%' . $busca . '%'; // % = qualquer texto antes ou depois
}
if ($filtro_categoria != '') {
    $sql .= ' AND a.categoria_id = ?';
    $parametros[] = $filtro_categoria;
}
if ($filtro_status != '') {
    $sql .= ' AND a.status = ?';
    $parametros[] = $filtro_status;
}

// Ativas primeiro (o ENUM ordena na ordem em que foi criado), depois pela data mais próxima
$sql .= ' ORDER BY a.status, a.data_renovacao';

$consulta = $pdo->prepare($sql);
$consulta->execute($parametros);
$assinaturas = $consulta->fetchAll();

$filtrando = ($busca != '' || $filtro_categoria != '' || $filtro_status != '');

// Mensagens de sucesso que chegam pela URL depois de salvar ou excluir
$mensagens = [
    'criada'   => 'Assinatura cadastrada com sucesso!',
    'editada'  => 'Assinatura atualizada com sucesso!',
    'excluida' => 'Assinatura excluída com sucesso!',
];
$msg = $_GET['msg'] ?? '';

$titulo = 'Assinaturas';
$pagina = 'assinaturas';
require 'partes/topo.php';
?>

<div class="cabecalho-pagina">
    <div>
        <p class="subtitulo">Seus serviços</p>
        <h1>Minhas assinaturas</h1>
        <p class="item-detalhes">Consulte, edite e organize seus pagamentos recorrentes.</p>
    </div>
    <a href="nova_assinatura.php" class="botao">+ Nova assinatura</a>
</div>

<?php if (isset($mensagens[$msg])): ?>
    <div class="mensagem mensagem-sucesso"><?= $mensagens[$msg] ?></div>
<?php endif; ?>

<form method="get" action="assinaturas.php" class="card filtros">
    <div class="campo">
        <label for="busca">Buscar</label>
        <input type="text" id="busca" name="busca" placeholder="Nome do serviço"
               value="<?= htmlspecialchars($busca) ?>">
    </div>

    <div class="campo">
        <label for="categoria">Categoria</label>
        <select id="categoria" name="categoria">
            <option value="">Todas</option>
            <?php foreach ($categorias as $categoria): ?>
                <option value="<?= $categoria['id'] ?>" <?= $filtro_categoria == $categoria['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($categoria['nome']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="campo">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Todos</option>
            <option value="ativa" <?= $filtro_status == 'ativa' ? 'selected' : '' ?>>Ativa</option>
            <option value="suspensa" <?= $filtro_status == 'suspensa' ? 'selected' : '' ?>>Suspensa</option>
            <option value="cancelada" <?= $filtro_status == 'cancelada' ? 'selected' : '' ?>>Cancelada</option>
        </select>
    </div>

    <button type="submit" class="botao">Filtrar</button>
    <a href="assinaturas.php" class="botao botao-secundario">Limpar</a>
</form>

<?php if (empty($assinaturas)): ?>
    <div class="card vazio">
        <?php if ($filtrando): ?>
            <p>Nenhuma assinatura encontrada com esses filtros.</p>
            <p><a href="assinaturas.php">Ver todas as assinaturas</a></p>
        <?php else: ?>
            <p>Você ainda não cadastrou nenhuma assinatura.</p>
            <p><a href="nova_assinatura.php">Cadastrar minha primeira assinatura</a></p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <ul class="lista">
        <?php foreach ($assinaturas as $assinatura): ?>
            <li class="item-assinatura">
                <div class="inicial"><?= htmlspecialchars($assinatura['inicial']) ?></div>

                <div class="item-info">
                    <div class="item-nome">
                        <?= htmlspecialchars($assinatura['servico']) ?>
                        <span class="etiqueta etiqueta-<?= $assinatura['status'] ?>"><?= ucfirst($assinatura['status']) ?></span>
                    </div>
                    <div class="item-detalhes">
                        <?= htmlspecialchars($assinatura['categoria']) ?> ·
                        Renovação em <?= formatarData($assinatura['data_renovacao']) ?>
                    </div>
                </div>

                <div class="item-valor">
                    <?= formatarDinheiro($assinatura['valor']) ?>
                    <span><?= $assinatura['periodicidade'] ?></span>
                </div>

                <div class="item-acoes">
                    <a href="editar_assinatura.php?id=<?= $assinatura['id'] ?>" class="botao botao-secundario botao-pequeno">Editar</a>

                    <!-- Exclusão por POST, com confirmação no JavaScript antes de enviar -->
                    <form method="post" action="excluir_assinatura.php" onsubmit="return confirmarExclusao()">
                        <input type="hidden" name="id" value="<?= $assinatura['id'] ?>">
                        <button type="submit" class="botao botao-perigo botao-pequeno">Excluir</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require 'partes/rodape.php'; ?>
