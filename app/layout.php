<?php
declare(strict_types=1);

function topo(string $titulo, ?array $usuario = null): void
{
    [$tipo, $aviso] = $_SESSION['aviso'] ?? [null, null];
    unset($_SESSION['aviso']);
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0f766e">
<title><?= e($titulo) ?> · RachaConta</title>
<link rel="icon" href="/assets/icone.svg" type="image/svg+xml">
<link rel="manifest" href="/manifest.json">
<link rel="stylesheet" href="/assets/style.css">
</head>
<body>
<header class="barra">
    <a class="marca" href="/"><img src="/assets/icone.svg" alt="" width="28" height="28">RachaConta</a>
    <?php if ($usuario): ?>
    <form method="post" action="/logout.php"><?= csrf() ?><span><?= e($usuario['nome']) ?></span><button class="leve">Sair</button></form>
    <?php endif ?>
</header>
<main>
<?php if ($aviso): ?><p class="aviso <?= e($tipo) ?>" role="status"><?= e($aviso) ?></p><?php endif;
}

function rodape(): void
{
    echo "</main>\n</body>\n</html>\n";
}
