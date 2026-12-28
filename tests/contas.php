<?php
declare(strict_types=1);
require __DIR__ . '/../app/contas.php';
$n = 0;
function igual(mixed $esperado, mixed $obtido, string $caso): void {
    global $n; $n++;
    if ($esperado !== $obtido) { fwrite(STDERR, "FALHOU $caso: " . var_export($obtido, true) . "\n"); exit(1); }
}
foreach (['49,90' => 4990, '12,5' => 1250, '1.234,56' => 123456, '1.234' => 123400, '10.50' => 1050, 'R$ 7' => 700, '0' => null, '-5' => null, '1,234' => null, 'abc' => null, '' => null, '9999999' => null] as $t => $v) igual($v, lerValor((string) $t), "lerValor $t");
igual([1 => 334, 2 => 333, 3 => 333], dividirIgual(1000, [1, 2, 3]), 'sobra de centavo');
mt_srand(1);
for ($i = 0; $i < 2000; $i++) {
    $m = range(1, mt_rand(1, 8)); $pagos = $partes = [];
    for ($j = mt_rand(1, 10); $j > 0; $j--) {
        $v = mt_rand(1, 99999); $q = $m; shuffle($q); $q = array_slice($q, 0, mt_rand(1, count($m)));
        $pagos[] = ['usuario_id' => $m[array_rand($m)], 'valor' => $v];
        foreach (dividirIgual($v, $q) as $u => $p) $partes[] = ['usuario_id' => $u, 'valor' => $p];
    }
    $s = calcularSaldos($m, $pagos, $partes, []); igual(0, array_sum($s), 'soma zero');
    $d = simplificarDividas($s); igual(true, count($d) < count($m), 'menos pagamentos que pessoas');
    igual([0], array_values(array_unique(calcularSaldos($m, $pagos, $partes, $d))), 'pagando tudo zera');
}
echo "OK: $n verificacoes\n";
