<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$eu = exigirLogin();

$id = (int) filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$grupo = consultar('SELECT g.* FROM grupos g JOIN grupo_membros m ON m.grupo_id = g.id WHERE g.id = ? AND m.usuario_id = ?', [$id, $eu['id']])[0] ?? null;
if (!$grupo) {
    http_response_code(404);
    topo('Grupo não encontrado', $eu);
    echo '<p class="cartao">Esse grupo não existe ou tu não participa dele. <a href="/">Voltar</a></p>';
    rodape();
    exit;
}
$nomes = array_column(consultar('SELECT u.id, u.nome FROM usuarios u JOIN grupo_membros m ON m.usuario_id = u.id WHERE m.grupo_id = ? ORDER BY m.entrou_em, u.id', [$id]), 'nome', 'id');

if (ehPost()) {
    $acao = campo('acao');
    $valor = lerValor(campo('valor'));
    if ($acao === 'despesa') {
        $descricao = campo('descricao');
        $pagou = (int) campo('pago_por');
        $quem = is_array($_POST['quem'] ?? null) ? array_filter($_POST['quem'], 'is_string') : [];
        $quem = array_values(array_intersect(array_keys($nomes), array_map('intval', $quem)));
        if ($descricao === '' || mb_strlen($descricao) > 100) {
            avisar('Diz o que foi a despesa, com até 100 letras.');
        } elseif ($valor === null) {
            avisar('Valor inválido. Usa o formato 49,90.');
        } elseif (!isset($nomes[$pagou]) || !$quem) {
            avisar('Escolhe quem pagou e quem divide.');
        } else {
            $db = conexao();
            $db->beginTransaction();
            executar('INSERT INTO despesas (grupo_id, descricao, valor_centavos, pago_por, criado_por) VALUES (?, ?, ?, ?, ?)', [$id, $descricao, $valor, $pagou, $eu['id']]);
            $despesa = (int) $db->lastInsertId();
            foreach (dividirIgual($valor, $quem) as $u => $parte) {
                executar('INSERT INTO despesa_participantes (despesa_id, usuario_id, valor_centavos) VALUES (?, ?, ?)', [$despesa, $u, $parte]);
            }
            $db->commit();
            avisar('Despesa lançada.', 'ok');
        }
    } elseif ($acao === 'acerto') {
        $de = (int) campo('de');
        $para = (int) campo('para');
        if ($valor === null || $de === $para || !isset($nomes[$de], $nomes[$para]) || !in_array($eu['id'], [$de, $para], true)) {
            avisar('Só quem paga ou quem recebe pode registrar o acerto.');
        } else {
            executar('INSERT INTO acertos (grupo_id, de_usuario_id, para_usuario_id, valor_centavos) VALUES (?, ?, ?, ?)', [$id, $de, $para, $valor]);
            avisar('Pagamento registrado.', 'ok');
        }
    } elseif ($acao === 'apagar_despesa') {
        $n = executar('DELETE FROM despesas WHERE id = ? AND grupo_id = ? AND (criado_por = ? OR pago_por = ?)', [(int) campo('item'), $id, $eu['id'], $eu['id']]);
        avisar($n ? 'Despesa apagada.' : 'Só quem lançou ou pagou pode apagar.', $n ? 'ok' : 'erro');
    } elseif ($acao === 'apagar_acerto') {
        $n = executar('DELETE FROM acertos WHERE id = ? AND grupo_id = ? AND (de_usuario_id = ? OR para_usuario_id = ?)', [(int) campo('item'), $id, $eu['id'], $eu['id']]);
        avisar($n ? 'Pagamento desfeito.' : 'Só quem pagou ou recebeu pode desfazer.', $n ? 'ok' : 'erro');
    }
    redirecionar("/grupo.php?id=$id");
}

$despesas = consultar('SELECT d.*, (SELECT COUNT(*) FROM despesa_participantes p WHERE p.despesa_id = d.id) pessoas FROM despesas d WHERE d.grupo_id = ? ORDER BY d.id DESC', [$id]);
$acertos = consultar('SELECT id, de_usuario_id de, para_usuario_id para, valor_centavos valor, criado_em FROM acertos WHERE grupo_id = ? ORDER BY id DESC', [$id]);
$partes = consultar('SELECT p.usuario_id, p.valor_centavos valor FROM despesa_participantes p JOIN despesas d ON d.id = p.despesa_id WHERE d.grupo_id = ?', [$id]);
$pagos = array_map(fn($d) => ['usuario_id' => $d['pago_por'], 'valor' => $d['valor_centavos']], $despesas);
$saldos = calcularSaldos(array_keys($nomes), $pagos, $partes, $acertos);
$dividas = simplificarDividas($saldos);
topo($grupo['nome'], $eu);
?>
<p><a href="/">← Meus grupos</a></p>
<div class="linha titulo"><h1><?= e($grupo['nome']) ?></h1><p class="convite">Código pra convidar <strong><?= e($grupo['codigo']) ?></strong></p></div>

<section class="cartao">
    <h2>Quem paga quem</h2>
    <?php if (!$dividas): ?><p class="suave">Ninguém deve nada.</p><?php endif ?>
    <ul class="lista">
    <?php foreach ($dividas as $d): ?>
        <li class="linha"><span><strong><?= e($nomes[$d['de']]) ?></strong> paga <strong><?= e($nomes[$d['para']]) ?></strong></span>
            <span class="linha"><span class="valor"><?= formatarReais($d['valor']) ?></span>
            <?php if (in_array($eu['id'], [$d['de'], $d['para']], true)): ?>
            <form method="post"><?= csrf() ?><input type="hidden" name="acao" value="acerto"><input type="hidden" name="de" value="<?= $d['de'] ?>"><input type="hidden" name="para" value="<?= $d['para'] ?>"><input type="hidden" name="valor" value="<?= number_format($d['valor'] / 100, 2, ',', '') ?>"><button class="leve">Já pagou</button></form>
            <?php endif ?></span></li>
    <?php endforeach ?>
    </ul>
    <h3>Saldo de cada um</h3>
    <ul class="lista">
    <?php foreach ($saldos as $u => $s): ?>
        <li class="linha"><span><?= e($nomes[$u]) ?></span><span class="valor <?= $s > 0 ? 'recebe' : ($s < 0 ? 'deve' : '') ?>"><?= $s === 0 ? 'Em dia' : ($s > 0 ? 'Recebe ' : 'Deve ') . formatarReais(abs($s)) ?></span></li>
    <?php endforeach ?>
    </ul>
</section>

<form method="post" class="cartao pilha"><?= csrf() ?><input type="hidden" name="acao" value="despesa">
    <h2>Lançar despesa</h2>
    <label>O que foi<input name="descricao" required maxlength="100" placeholder="Mercado"></label>
    <div class="duas">
        <label>Valor (R$)<input name="valor" required inputmode="decimal" placeholder="49,90" autocomplete="off"></label>
        <label>Quem pagou<select name="pago_por"><?php foreach ($nomes as $u => $n): ?><option value="<?= $u ?>"<?= $u === $eu['id'] ? ' selected' : '' ?>><?= e($n) ?></option><?php endforeach ?></select></label>
    </div>
    <fieldset><legend>Divide entre</legend><?php foreach ($nomes as $u => $n): ?><label class="marcar"><input type="checkbox" name="quem[]" value="<?= $u ?>" checked><?= e($n) ?></label><?php endforeach ?></fieldset>
    <button>Lançar</button>
</form>

<section class="cartao">
    <h2>Despesas</h2>
    <?php if (!$despesas): ?><p class="suave">Nenhuma despesa ainda.</p><?php endif ?>
    <ul class="lista">
    <?php foreach ($despesas as $d): ?>
        <li class="linha"><span><strong><?= e($d['descricao']) ?></strong><small><?= e($nomes[$d['pago_por']]) ?> pagou, dividido por <?= e($d['pessoas']) ?> · <?= date('d/m/Y', strtotime($d['criado_em'])) ?></small></span>
            <span class="linha"><span class="valor"><?= formatarReais($d['valor_centavos']) ?></span>
            <?php if (in_array($eu['id'], [$d['criado_por'], $d['pago_por']], true)): ?>
            <form method="post"><?= csrf() ?><input type="hidden" name="acao" value="apagar_despesa"><input type="hidden" name="item" value="<?= $d['id'] ?>"><button class="leve" aria-label="Apagar <?= e($d['descricao']) ?>">Apagar</button></form>
            <?php endif ?></span></li>
    <?php endforeach ?>
    </ul>
    <?php if ($acertos): ?><h3>Pagamentos feitos</h3>
    <ul class="lista">
    <?php foreach ($acertos as $a): ?>
        <li class="linha"><span><?= e($nomes[$a['de']]) ?> pagou <?= e($nomes[$a['para']]) ?><small><?= date('d/m/Y', strtotime($a['criado_em'])) ?></small></span>
            <span class="linha"><span class="valor"><?= formatarReais($a['valor']) ?></span>
            <?php if (in_array($eu['id'], [$a['de'], $a['para']], true)): ?>
            <form method="post"><?= csrf() ?><input type="hidden" name="acao" value="apagar_acerto"><input type="hidden" name="item" value="<?= $a['id'] ?>"><button class="leve">Desfazer</button></form>
            <?php endif ?></span></li>
    <?php endforeach ?>
    </ul><?php endif ?>
</section>
<?php rodape();
