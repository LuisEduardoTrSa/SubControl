<?php
// RF04: cadastrar uma nova assinatura
require 'verifica_login.php';
require 'conexao.php';

// Opções de periodicidade (RN06): valor salvo no banco => texto mostrado na tela
$periodicidades = [
    'mensal'     => 'Mensal',
    'trimestral' => 'Trimestral',
    'semestral'  => 'Semestral',
    'anual'      => 'Anual',
];

// Categorias vêm do banco para montar o select (RN05)
$categorias = $pdo->query('SELECT id, nome FROM categorias ORDER BY id')->fetchAll();

// Valores iniciais do formulário (vazios, com "ativa" marcada)
$erros          = [];
$servico        = '';
$valor          = '';
$periodicidade  = '';
$categoria_id   = '';
$data_renovacao = '';
$ativa          = true;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $servico        = trim($_POST['servico'] ?? '');
    $valor          = $_POST['valor'] ?? '';
    $periodicidade  = $_POST['periodicidade'] ?? '';
    $categoria_id   = $_POST['categoria_id'] ?? '';
    $data_renovacao = $_POST['data_renovacao'] ?? '';
    $ativa          = isset($_POST['ativa']); // checkbox só é enviado quando está marcado

    // RN03: campos obrigatórios
    if ($servico == '') {
        $erros[] = 'Informe o nome do serviço.';
    }

    // RN04: valor numérico e maior que zero
    if (!is_numeric($valor) || $valor <= 0) {
        $erros[] = 'O valor deve ser um número maior que zero.';
    }

    // RN06: só aceita uma das 4 periodicidades da lista
    if (!isset($periodicidades[$periodicidade])) {
        $erros[] = 'Escolha a periodicidade.';
    }

    // RN05: a categoria escolhida precisa existir no banco
    $consulta = $pdo->prepare('SELECT id FROM categorias WHERE id = ?');
    $consulta->execute([$categoria_id]);
    if (!$consulta->fetch()) {
        $erros[] = 'Escolha uma categoria.';
    }

    // RN12: a data chega como "2026-05-12"; checkdate confere se o dia existe (mês, dia, ano)
    $partes = explode('-', $data_renovacao);
    if (count($partes) != 3 || !checkdate((int) $partes[1], (int) $partes[2], (int) $partes[0])) {
        $erros[] = 'Informe uma data de renovação válida.';
    }

    // Tudo certo: grava a assinatura ligada ao usuário logado (RN10)
    if (empty($erros)) {
        $status = $ativa ? 'ativa' : 'suspensa';

        $sql = 'INSERT INTO assinaturas
                    (usuario_id, categoria_id, servico, valor, periodicidade, data_renovacao, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)';
        $consulta = $pdo->prepare($sql);
        $consulta->execute([
            $_SESSION['usuario_id'],
            $categoria_id,
            $servico,
            $valor,
            $periodicidade,
            $data_renovacao,
            $status,
        ]);

        header('Location: assinaturas.php?msg=criada');
        exit;
    }
}

$titulo = 'Nova assinatura';
$pagina = 'assinaturas';
require 'partes/topo.php';
?>

<a href="assinaturas.php" class="link-voltar">← Voltar para assinaturas</a>

<div class="cabecalho-pagina">
    <div>
        <p class="subtitulo">Novo registro</p>
        <h1>Nova assinatura</h1>
        <p class="item-detalhes">Adicione os dados do serviço e da próxima cobrança.</p>
    </div>
</div>

<div id="erros" class="mensagem mensagem-erro" <?= empty($erros) ? 'hidden' : '' ?>>
    <?php foreach ($erros as $erro): ?>
        <p><?= htmlspecialchars($erro) ?></p>
    <?php endforeach; ?>
</div>

<!-- id="form-assinatura" faz o script.js ligar os cálculos automáticos neste formulário -->
<form id="form-assinatura" class="card formulario-assinatura" method="post" action="nova_assinatura.php"
      novalidate onsubmit="return validarAssinatura()">

    <div class="campo">
        <label for="servico">Serviço</label>
        <input type="text" id="servico" name="servico" maxlength="100" placeholder="Ex.: Netflix"
               value="<?= htmlspecialchars($servico) ?>">
    </div>

    <div class="linha-campos">
        <div class="campo">
            <label for="valor">Valor (R$)</label>
            <input type="number" id="valor" name="valor" step="0.01" min="0.01" placeholder="0,00"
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

    <label class="campo-check">
        <input type="checkbox" name="ativa" <?= $ativa ? 'checked' : '' ?>>
        Assinatura ativa
    </label>
    <p class="dica">Desmarcada, a assinatura é salva como suspensa e não entra nos gastos.</p>

    <!-- Campos SOMENTE LEITURA: o JavaScript calcula enquanto o usuário digita.
         Eles não têm "name", então não são enviados: o PHP calcula por conta própria. -->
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
        <button type="submit" class="botao">Salvar assinatura</button>
    </div>
</form>

<?php require 'partes/rodape.php'; ?>
