<?php
// RF06 e RF09: editar uma assinatura e alterar o status
require 'verifica_login.php';
require 'conexao.php';

$periodicidades = [
    'mensal'     => 'Mensal',
    'trimestral' => 'Trimestral',
    'semestral'  => 'Semestral',
    'anual'      => 'Anual',
];

// RN07: os três status possíveis
$opcoes_status = [
    'ativa'     => 'Ativa',
    'suspensa'  => 'Suspensa',
    'cancelada' => 'Cancelada',
];

$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY id')->fetchAll();

// RN10: busca pelo id E pelo usuário logado.
// Se alguém trocar o id na URL para a assinatura de outra pessoa, não encontra nada.
$id = $_GET['id'] ?? 0;
$consulta = $pdo->prepare('SELECT * FROM assinaturas WHERE id = ? AND usuario_id = ?');
$consulta->execute([$id, $_SESSION['usuario_id']]);
$assinatura = $consulta->fetch();

if (!$assinatura) {
    header('Location: assinaturas.php');
    exit;
}

// Ao abrir, o formulário vem preenchido com os dados do banco
$erros          = [];
$servico        = $assinatura['servico'];
$valor          = $assinatura['valor'];
$periodicidade  = $assinatura['periodicidade'];
$categoria_id   = $assinatura['categoria_id'];
$data_renovacao = $assinatura['data_renovacao'];
$status         = $assinatura['status'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $servico        = trim($_POST['servico'] ?? '');
    $valor          = $_POST['valor'] ?? '';
    $periodicidade  = $_POST['periodicidade'] ?? '';
    $categoria_id   = $_POST['categoria_id'] ?? '';
    $data_renovacao = $_POST['data_renovacao'] ?? '';
    $status         = $_POST['status'] ?? '';

    // Mesmas validações da nova assinatura (RN03, RN04, RN05, RN06, RN12)
    if ($servico == '') {
        $erros[] = 'Informe o nome do serviço.';
    }
    if (!is_numeric($valor) || $valor <= 0) {
        $erros[] = 'O valor deve ser um número maior que zero.';
    }
    if (!isset($periodicidades[$periodicidade])) {
        $erros[] = 'Escolha a periodicidade.';
    }

    $consulta = $pdo->prepare('SELECT id FROM categorias WHERE id = ?');
    $consulta->execute([$categoria_id]);
    if (!$consulta->fetch()) {
        $erros[] = 'Escolha uma categoria.';
    }

    $partes = explode('-', $data_renovacao);
    if (count($partes) != 3 || !checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0])) {
        $erros[] = 'Informe uma data de renovação válida.';
    }

    // RN07: só aceita ativa, suspensa ou cancelada
    if (!isset($opcoes_status[$status])) {
        $erros[] = 'Escolha um status válido.';
    }

    // Atualiza filtrando de novo por id E usuario_id (RN10)
    if (empty($erros)) {
        $sql = 'UPDATE assinaturas
                SET categoria_id = ?, servico = ?, valor = ?, periodicidade = ?, data_renovacao = ?, status = ?
                WHERE id = ? AND usuario_id = ?';
        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            $categoria_id,
            $servico,
            $valor,
            $periodicidade,
            $data_renovacao,
            $status,
            $id,
            $_SESSION['usuario_id'],
        ]);

        header('Location: assinaturas.php?msg=editada');
        exit;
    }
}

$titulo = 'Editar assinatura';
$pagina = 'assinaturas';
require 'partes/topo.php';
?>

<a href="assinaturas.php" class="link-voltar">← Voltar para assinaturas</a>

<div class="cabecalho-pagina">
    <div>
        <p class="subtitulo">Editar registro</p>
        <h1>Editar assinatura</h1>
        <p class="item-detalhes">Atualize os dados do serviço ou mude o status da assinatura.</p>
    </div>
</div>

<div id="erros" class="mensagem mensagem-erro" <?= empty($erros) ? 'hidden' : '' ?>>
    <?php foreach ($erros as $erro): ?>
        <p><?= htmlspecialchars($erro) ?></p>
    <?php endforeach; ?>
</div>

<!-- Mesmo id do formulário de nova assinatura: o script.js reaproveita os cálculos e a validação -->
<form id="form-assinatura" class="card formulario-assinatura" method="post"
      action="editar_assinatura.php?id=<?= $assinatura['id'] ?>"
      novalidate onsubmit="return validarAssinatura()">

    <div class="campo">
        <label for="servico">Serviço</label>
        <input type="text" id="servico" name="servico" maxlength="100"
               value="<?= htmlspecialchars($servico) ?>">
    </div>

    <div class="linha-campos">
        <div class="campo">
            <label for="valor">Valor (R$)</label>
            <input type="number" id="valor" name="valor" step="0.01" min="0.01"
                   value="<?= htmlspecialchars($valor) ?>">
        </div>

        <div class="campo">
            <label for="periodicidade">Periodicidade</label>
            <select id="periodicidade" name="periodicidade">
                <option value="">Selecione</option>
                <?php foreach ($periodicidades as $chave => $texto): ?>
                    <option value="<?= $chave ?>" <?= $periodicidade == $chave ? 'selected' : '' ?>><?= $texto ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="linha-campos">
        <div class="campo">
            <label for="categoria_id">Categoria</label>
            <select id="categoria_id" name="categoria_id">
                <option value="">Selecione</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= $categoria['id'] ?>" <?= $categoria_id == $categoria['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($categoria['nome']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="campo">
            <label for="data_renovacao">Próxima renovação</label>
            <input type="date" id="data_renovacao" name="data_renovacao"
                   value="<?= htmlspecialchars($data_renovacao) ?>">
        </div>
    </div>

    <!-- RF09: alterar o status (substitui a caixa "Assinatura ativa" da tela de cadastro) -->
    <div class="linha-campos">
        <div class="campo">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach ($opcoes_status as $chave => $texto): ?>
                    <option value="<?= $chave ?>" <?= $status == $chave ? 'selected' : '' ?>><?= $texto ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <p class="dica">Só assinaturas ativas entram nos gastos e nos alertas.</p>

    <div class="resumo-custo">
        <h2>Resumo do custo</h2>
        <div class="linha-tres">
            <div class="campo">
                <label for="custo_mensal">Custo mensal equivalente</label>
                <input type="text" id="custo_mensal" readonly>
            </div>
            <div class="campo">
                <label for="custo_anual">Custo anual</label>
                <input type="text" id="custo_anual" readonly>
            </div>
            <div class="campo">
                <label for="dias_renovacao">Dias até a renovação</label>
                <input type="text" id="dias_renovacao" readonly>
            </div>
        </div>
    </div>

    <div class="acoes-formulario">
        <a href="assinaturas.php" class="botao botao-secundario">Cancelar</a>
        <button type="submit" class="botao">Salvar alterações</button>
    </div>
</form>

<?php require 'partes/rodape.php'; ?>
