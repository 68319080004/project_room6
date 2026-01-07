<?php
class TaxService {

    public static function calculate(array $items, float $whtRate = 0) {
        $subtotal = 0;
        $vat = 0;

        foreach ($items as $item) {
            $subtotal += $item['amount'];
            if ($item['vat_flag']) {
                $vat += $item['amount'] * 0.07;
            }
        }

        $wht = $subtotal * ($whtRate / 100);

        return [
            'subtotal' => round($subtotal, 2),
            'vat' => round($vat, 2),
            'wht' => round($wht, 2),
            'total' => round($subtotal + $vat - $wht, 2)
        ];
    }
}
