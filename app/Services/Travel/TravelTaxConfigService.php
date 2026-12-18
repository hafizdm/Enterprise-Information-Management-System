<?php

namespace App\Services\Travel;

class TravelTaxConfigService
{
    /**
     * Get the active VAT rate as float.
     * Managed by Finance through system configuration (config/travel.php).
     */
    public function getActiveVatRate(): float
    {
        return (float) config('travel.vat.rate', 0.011);
    }

    /**
     * Calculate VAT and Total Expenses from Total DPP using accurate decimal precision.
     *
     * @param float|int|string $dpp
     * @return array{
     *     total_dpp: string,
     *     vat_rate: float,
     *     vat_amount: string,
     *     total_expenses: string,
     *     tax_config_snapshot: array<string, mixed>
     * }
     */
    public function calculateVat(float|int|string $dpp): array
    {
        $rate = $this->getActiveVatRate();
        $dppRounded = round((float) $dpp, 2);
        $vatAmount = round($dppRounded * $rate, 2);
        $totalExpenses = round($dppRounded + $vatAmount, 2);

        return [
            'total_dpp' => number_format($dppRounded, 2, '.', ''),
            'vat_rate' => $rate,
            'vat_amount' => number_format($vatAmount, 2, '.', ''),
            'total_expenses' => number_format($totalExpenses, 2, '.', ''),
            'tax_config_snapshot' => [
                'tax_code' => (string) config('travel.vat.code', 'PPN_TRAVEL'),
                'tax_name' => (string) config('travel.vat.name', 'Pajak Pertambahan Nilai (PPN)'),
                'description' => (string) config('travel.vat.description', 'PPN Jasa Perjalanan Dinas Sesuai Ketentuan Pajak'),
                'rate' => $rate,
                'rate_percentage' => ($rate * 100) . '%',
                'formula' => 'round(total_dpp * vat_rate, 2)',
                'calculated_at' => now()->toIso8601String(),
            ],
        ];
    }
}
