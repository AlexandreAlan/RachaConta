<?php
declare(strict_types=1);
require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/layout.php';

if (usuarioAtual()) {
    redirecionar('/');
}
$nome = $email = '';
if (ehPost()) {
    $nome = campo('nome');
    $email = mb_strtolower(campo('email'));
    $senha = is_string($_POST['senha'] ?? null) ? $_POST['senha'] : '';
    if ($nome === '' || mb_strlen($nome) > 60 || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        avisar('Confere o nome e o e-mail.');
    } elseif (strlen($senha) < 8 || strlen($senha) > 72) {
        avisar('A senha precisa ter de 8 a 72 caracteres.');
    } else {
        try {
            executar('INSERT INTO usuarios (nome, email, senha_hash) VALUES (?, ?, ?)', [$nome, $email, password_hash($senha, PASSWORD_BCRYPT)]);
            entrar((int) conexao()->lastInsertId());
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? 0) !== 1062) {
                throw $ex;
            }
            avisar('Já existe conta com esse e-mail.');
        }
    }
}
topo('Criar conta');
?>
<section class="cartao estreito">
    <h1>Criar conta</h1>
    <form method="post" class="pilha"><?= csrf() ?>
        <label>Nome<input name="nome" required maxlength="60" autocomplete="name" value="<?= e($nome) ?>"></label>
        <label>E-mail<input type="email" name="email" required maxlength="150" autocomplete="email" value="<?= e($email) ?>"></label>
        <label>Senha (8 caracteres ou mais)<input type="password" name="senha" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <button>Criar conta</button>
    </form>
    <p class="centro"><a href="/login.php">Já tenho conta</a></p>
</section>
<?php rodape();
