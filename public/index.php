<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';
$eu = exigirLogin();

if (ehPost()) {
    if (campo('acao') === 'criar') {
        $nome = campo('nome');
        if ($nome === '' || mb_strlen($nome) > 60) {
            avisar('Dá um nome pro grupo, com até 60 letras.');
            redirecionar('/');
        }
        $letras = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $codigo = '';
        for ($i = 0; $i < 8; $i++) {
            $codigo .= $letras[random_int(0, 31)];
        }
        $db = conexao();
        $db->beginTransaction();
        executar('INSERT INTO grupos (nome, codigo, criado_por) VALUES (?, ?, ?)', [$nome, $codigo, $eu['id']]);
        $id = (int) $db->lastInsertId();
        executar('INSERT INTO grupo_membros (grupo_id, usuario_id) VALUES (?, ?)', [$id, $eu['id']]);
        $db->commit();
        redirecionar("/grupo.php?id=$id");
    }
    $g = consultar('SELECT id FROM grupos WHERE codigo = ?', [strtoupper(campo('codigo'))])[0] ?? null;
    if (!$g) {
        avisar('Não achei grupo com esse código.');
        redirecionar('/');
    }
    executar('INSERT IGNORE INTO grupo_membros (grupo_id, usuario_id) VALUES (?, ?)', [$g['id'], $eu['id']]);
    redirecionar('/grupo.php?id=' . $g['id']);
}

$grupos = consultar(
    'SELECT g.id, g.nome, (SELECT COUNT(*) FROM grupo_membros m WHERE m.grupo_id = g.id) pessoas,
        (SELECT COALESCE(SUM(valor_centavos), 0) FROM despesas d WHERE d.grupo_id = g.id AND d.pago_por = :a)
      - (SELECT COALESCE(SUM(p.valor_centavos), 0) FROM despesa_participantes p JOIN despesas d ON d.id = p.despesa_id WHERE d.grupo_id = g.id AND p.usuario_id = :b)
      + (SELECT COALESCE(SUM(valor_centavos), 0) FROM acertos a WHERE a.grupo_id = g.id AND a.de_usuario_id = :c)
      - (SELECT COALESCE(SUM(valor_centavos), 0) FROM acertos a WHERE a.grupo_id = g.id AND a.para_usuario_id = :d) saldo
     FROM grupos g JOIN grupo_membros eu ON eu.grupo_id = g.id AND eu.usuario_id = :e ORDER BY g.id DESC',
    array_fill_keys(['a', 'b', 'c', 'd', 'e'], $eu['id'])
);
topo('Meus grupos', $eu);
?>
<h1>Meus grupos</h1>
<?php if (!$grupos): ?><p class="cartao suave">Nenhum grupo ainda. Cria um aqui embaixo ou entra com o código que te mandaram.</p><?php endif ?>
<ul class="lista">
<?php foreach ($grupos as $g): $s = (int) $g['saldo']; ?>
    <li><a class="cartao linha" href="/grupo.php?id=<?= e($g['id']) ?>">
        <span><strong><?= e($g['nome']) ?></strong><small><?= e($g['pessoas']) ?> <?= $g['pessoas'] == 1 ? 'pessoa' : 'pessoas' ?></small></span>
        <span class="valor <?= $s > 0 ? 'recebe' : ($s < 0 ? 'deve' : '') ?>"><?= $s === 0 ? 'Tudo certo' : ($s > 0 ? 'Recebe ' : 'Deve ') . formatarReais(abs($s)) ?></span>
    </a></li>
<?php endforeach ?>
</ul>
<div class="duas">
    <form method="post" class="cartao pilha"><?= csrf() ?><input type="hidden" name="acao" value="criar">
        <h2>Criar grupo</h2>
        <label>Nome<input name="nome" required maxlength="60" placeholder="Viagem pra praia"></label>
        <button>Criar</button>
    </form>
    <form method="post" class="cartao pilha"><?= csrf() ?><input type="hidden" name="acao" value="entrar">
        <h2>Entrar num grupo</h2>
        <label>Código<input name="codigo" required maxlength="8" class="codigo" autocomplete="off" autocapitalize="characters"></label>
        <button class="leve">Entrar</button>
    </form>
</div>
<?php rodape();
