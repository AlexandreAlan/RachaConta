<?php
declare(strict_types=1);
require_once __DIR__ . '/contas.php';

$https = ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !empty($_SERVER['HTTPS']);
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.gc_maxlifetime', (string) (60 * 60 * 24 * 30));
ini_set('session.use_strict_mode', '1');
session_start();

header("Content-Security-Policy: default-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function conexao(): PDO
{
    static $pdo = null;
    return $pdo ??= new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST'), getenv('DB_NAME')),
        getenv('DB_USER'),
        getenv('DB_PASS'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
}

function consultar(string $sql, array $params = []): array
{
    $stmt = conexao()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function executar(string $sql, array $params = []): int
{
    $stmt = conexao()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function usuarioAtual(): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }
    return consultar('SELECT id, nome, email FROM usuarios WHERE id = ?', [$_SESSION['usuario_id']])[0] ?? null;
}

function exigirLogin(): array
{
    return usuarioAtual() ?? redirecionar('/login.php');
}

function entrar(int $id): never
{
    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $id;
    redirecionar('/');
}

function redirecionar(string $destino): never
{
    header("Location: $destino");
    exit;
}

function avisar(string $texto, string $tipo = 'erro'): void
{
    $_SESSION['aviso'] = [$tipo, $texto];
}

function e(string|int $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/** Campo de formulário como texto; array ou UTF-8 inválido viram string vazia. */
function campo(string $nome): string
{
    $v = $_POST[$nome] ?? '';
    return is_string($v) && mb_check_encoding($v, 'UTF-8') ? trim($v) : '';
}

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function ehPost(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!hash_equals($_SESSION['csrf'] ?? '', campo('csrf')) || campo('csrf') === '') {
        http_response_code(403);
        exit('Formulário expirado. Volta, atualiza a página e tenta de novo.');
    }
    return true;
}
