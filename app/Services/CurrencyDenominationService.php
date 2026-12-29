<?php

namespace App\Services;

class CurrencyDenominationService
{
    /**
     * @var array<int, int>
     */
    private const DEFAULT_DENOMINATIONS = [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1];

    /**
     * @param  array<int, int>|null  $denominations
     * @return array{
     */
    public function breakdown(float $amount, ?array $denominations = null): array
    {
        $exactAmount = round(max(0.0, $amount), 2);
        $roundedCash = (int) round($exactAmount, 0, PHP_ROUND_HALF_UP);
        $roundingAdjustment = round($roundedCash - $exactAmount, 2);

        if ($denominations === null) {
            $denominations = (function_exists('app') && app()->bound('config'))
                ? config('store.denominations', self::DEFAULT_DENOMINATIONS)
                : self::DEFAULT_DENOMINATIONS;
        }
        rsort($denominations);

        $remaining = $roundedCash;
        $breakdown = [];
        $parts = [];

        foreach ($denominations as $denomination) {
            if ($denomination <= 0 || $remaining < $denomination) {
                continue;
            }

            $count = intdiv($remaining, $denomination);
            $remaining -= $count * $denomination;

            $breakdown[] = [
                'denomination' => (int) $denomination,
                'count' => $count,
            ];
            $parts[] = "{$count}×{$denomination}";
        }

        return [
            'exact_amount' => $exactAmount,
            'rounded_cash_amount' => $roundedCash,
            'rounding_adjustment' => $roundingAdjustment,
            'breakdown' => $breakdown,
            'formatted' => $parts !== [] ? implode(' + ', $parts) : '0',
        ];
    }
}
