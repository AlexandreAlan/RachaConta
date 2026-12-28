<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';

if (usuarioAtual()) {
    redirecionar('/');
}
if (ehPost()) {
    $email = mb_strtolower(campo('email'));
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    $chave = hash('sha256', $_SERVER['REMOTE_ADDR'] . '|' . $email);
    executar('DELETE FROM tentativas_login WHERE criado_em < NOW() - INTERVAL 15 MINUTE');
    if ((int) consultar('SELECT COUNT(*) n FROM tentativas_login WHERE chave = ?', [$chave])[0]['n'] >= 8) {
        avisar('Muitas tentativas. Espera 15 minutos e tenta de novo.');
        redirecionar('/login.php');
    }
    $u = consultar('SELECT id, senha_hash FROM usuarios WHERE email = ?', [$email])[0] ?? null;
    if ($u && password_verify($senha, $u['senha_hash'])) {
        executar('DELETE FROM tentativas_login WHERE chave = ?', [$chave]);
        entrar((int) $u['id']);
    }
    executar('INSERT INTO tentativas_login (chave) VALUES (?)', [$chave]);
    avisar('E-mail ou senha errados.');
    redirecionar('/login.php');
}
topo('Entrar');
?>
<section class="cartao estreito">
    <h1>Entrar</h1>
    <p class="suave">Divide a conta da casa, da viagem ou do churrasco, sem planilha.</p>
    <form method="post" class="pilha"><?= csrf() ?>
        <label>E-mail<input type="email" name="email" required autocomplete="email"></label>
        <label>Senha<input type="password" name="senha" required autocomplete="current-password"></label>
        <button>Entrar</button>
    </form>
    <p class="centro"><a href="/cadastro.php">Criar conta</a></p>
</section>
<?php rodape();
