<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class Orcamento
{
    public static function reais(int $centavos): string
    {
        return 'R$ '.number_format(intdiv($centavos, 100), 0, ',', '.').','.sprintf('%02d', $centavos % 100);
    }

    public static function centavos(string $valor): int
    {
        if (! preg_match('/^([0-9]{1,7})(?:[,.]([0-9]{1,2}))?$/D', $valor, $partes)) {
            throw ValidationException::withMessages(['itens' => 'Use valores como 1250,90, sem separador de milhar.']);
        }

        return (int) $partes[1] * 100 + (int) str_pad($partes[2] ?? '', 2, '0');
    }

    /** Os preços chegam como texto decimal. O banco guarda centavos inteiros. */
    public function calcular(array $linhas, string $abatimento): array
    {
        $itens = [];
        $subtotal = 0;
        foreach ($linhas as $linha) {
            $preco = self::centavos($linha['preco']);
            if ($preco === 0) {
                throw ValidationException::withMessages(['itens' => 'Cada serviço precisa ter um preço positivo.']);
            }
            $quantidade = (int) $linha['quantidade'];
            $itens[] = ['descricao' => $linha['descricao'], 'quantidade' => $quantidade, 'preco' => $preco];
            $subtotal += $quantidade * $preco;
        }
        $desconto = self::centavos($abatimento);
        if ($desconto >= $subtotal) {
            throw ValidationException::withMessages(['desconto' => 'O desconto precisa ser menor que o subtotal.']);
        }

        return ['itens' => $itens, 'desconto' => $desconto, 'total' => $subtotal - $desconto];
    }
}
