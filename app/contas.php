<?php
declare(strict_types=1);

const VALOR_MAXIMO_CENTAVOS = 100_000_000;

function lerValor(string $texto): ?int
{
    $v = str_replace(['R$', ' ', "\u{00A0}"], '', $texto);
    if (str_contains($v, ',')) {
        $v = str_replace(',', '.', str_replace('.', '', $v));
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $v)) {
        $v = str_replace('.', '', $v);
    }
    if (!preg_match('/^(\d{1,9})(?:\.(\d{1,2}))?$/D', $v, $m)) {
        return null;
    }
    $centavos = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    return $centavos > 0 && $centavos <= VALOR_MAXIMO_CENTAVOS ? $centavos : null;
}

/** @return array<int,int> usuario => centavos; os centavos que sobram vão um pra cada, na ordem recebida */
function dividirIgual(int $total, array $usuarios): array
{
    $n = count($usuarios);
    $base = intdiv($total, $n);
    $sobra = $total % $n;
    $partes = [];
    foreach (array_values($usuarios) as $i => $id) {
        $partes[$id] = $base + ($i < $sobra ? 1 : 0);
    }
    return $partes;
}

/** Saldo positivo: tem a receber. Negativo: deve. */
function calcularSaldos(array $membros, array $pagos, array $partes, array $acertos): array
{
    $saldos = array_fill_keys($membros, 0);
    foreach ($pagos as $p) {
        $saldos[$p['usuario_id']] += (int) $p['valor'];
    }
    foreach ($partes as $p) {
        $saldos[$p['usuario_id']] -= (int) $p['valor'];
    }
    foreach ($acertos as $a) {
        $saldos[$a['de']] += (int) $a['valor'];
        $saldos[$a['para']] -= (int) $a['valor'];
    }
    return $saldos;
}

/** @return list<array{de:int,para:int,valor:int}> no máximo (pessoas - 1) pagamentos */
function simplificarDividas(array $saldos): array
{
    $pagamentos = [];
    while (true) {
        $credor = array_search(max($saldos ?: [0]), $saldos, true);
        $devedor = array_search(min($saldos ?: [0]), $saldos, true);
        if ($credor === false || $saldos[$credor] <= 0 || $saldos[$devedor] >= 0) {
            return $pagamentos;
        }
        $valor = min($saldos[$credor], -$saldos[$devedor]);
        $pagamentos[] = ['de' => $devedor, 'para' => $credor, 'valor' => $valor];
        $saldos[$credor] -= $valor;
        $saldos[$devedor] += $valor;
    }
}

function formatarReais(int $centavos): string
{
    return ($centavos < 0 ? '-' : '') . 'R$ ' . number_format(abs($centavos) / 100, 2, ',', '.');
}
