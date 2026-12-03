<?php
// RF12: alertas internos de renovação (o sistema NÃO envia e-mail nem SMS)
require 'verifica_login.php';
require 'conexao.php';
require 'funcoes.php';

// Preferência do perfil: o usuário quer ver alertas?
$consulta = $pdo->prepare('SELECT receber_alertas FROM usuarios WHERE id = ?');
$consulta->execute([$_SESSION['usuario_id']]);
$receber_alertas = $consulta->fetchColumn();

// RN08: assinaturas ATIVAS que renovam entre hoje e daqui a 7 dias
$sql = "SELECT servico, valor, data_renovacao
        FROM assinaturas
        WHERE usuario_id = ?
          AND status = 'ativa'
          AND data_renovacao BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY
        ORDER BY data_renovacao";
$consulta = $pdo->prepare($sql);
$consulta->execute([$_SESSION['usuario_id']]);
$alertas = $consulta->fetchAll();

$titulo = 'Alertas';
$pagina = 'alertas';
require 'partes/topo.php';
?>

<div class="cabecalho-pagina">
    <div>
        <p class="subtitulo">Central de avisos</p>
        <h1>Alertas</h1>
        <p class="item-detalhes">Cobranças previstas para os próximos 7 dias.</p>
    </div>
</div>

<?php if (!$receber_alertas): ?>
    <!-- O usuário desligou os alertas no perfil -->
    <div class="card aviso">
        <p>Os alertas de renovação estão desativados na sua conta.</p>
        <p><a href="perfil.php">Ativar alertas no meu perfil</a></p>
    </div>

<?php elseif (empty($alertas)): ?>
    <div class="card aviso aviso-positivo">
        <p><strong>Tudo tranquilo!</strong> Nenhuma assinatura ativa renova nos próximos 7 dias.</p>
    </div>

<?php else: ?>
    <ul class="lista">
        <?php foreach ($alertas as $alerta): ?>
            <?php
            // "vence hoje", "vence amanhã" ou "vence em X dias"
            $dias = diasAte($alerta['data_renovacao']);
            if ($dias == 0) {
                $texto_dias = 'vence hoje';
            } elseif ($dias == 1) {
                $texto_dias = 'vence amanhã';
            } else {
                $texto_dias = "vence em $dias dias";
            }
            ?>
            <li class="alerta-item">
                <svg class="icone-svg" viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                <div>
                    <p class="alerta-titulo">
                        <?= htmlspecialchars($alerta['servico']) ?> <?= $texto_dias ?>
                    </p>
                    <p class="item-detalhes">
                        Renovação em <?= formatarData($alerta['data_renovacao']) ?> ·
                        <?= formatarDinheiro($alerta['valor']) ?>
                    </p>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<?php require 'partes/rodape.php'; ?>
