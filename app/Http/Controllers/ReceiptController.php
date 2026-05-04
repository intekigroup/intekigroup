<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use Illuminate\View\View;

class ReceiptController extends Controller
{
    public function print(Receipt $receipt): View
    {
        $receipt->load(['brand', 'client', 'invoice', 'payment']);

        return view('receipts.print', [
            'receipt'        => $receipt,
            'amountInWords'  => $this->numberToWords((float) $receipt->amount),
        ]);
    }

    /** Tanzanian-shilling friendly amount-in-words. Whole-number focus, ignores cents. */
    private function numberToWords(float $amount): string
    {
        $whole = (int) floor($amount);
        $words = $this->intToWords($whole);
        return $words . ' Tanzanian shillings';
    }

    private function intToWords(int $n): string
    {
        if ($n === 0) return 'zero';

        $units    = ['','one','two','three','four','five','six','seven','eight','nine','ten',
                     'eleven','twelve','thirteen','fourteen','fifteen','sixteen','seventeen','eighteen','nineteen'];
        $tens     = ['','','twenty','thirty','forty','fifty','sixty','seventy','eighty','ninety'];
        $scales   = ['','thousand','million','billion','trillion'];

        $chunks = [];
        while ($n > 0) {
            $chunks[] = $n % 1000;
            $n = intdiv($n, 1000);
        }

        $parts = [];
        foreach ($chunks as $i => $chunk) {
            if ($chunk === 0) continue;
            $parts[$i] = trim($this->under1000($chunk, $units, $tens) . ($scales[$i] ? ' ' . $scales[$i] : ''));
        }
        krsort($parts);
        return implode(' ', $parts);
    }

    private function under1000(int $n, array $units, array $tens): string
    {
        $out = '';
        if ($n >= 100) {
            $out .= $units[intdiv($n, 100)] . ' hundred';
            $n %= 100;
            if ($n > 0) $out .= ' and ';
        }
        if ($n >= 20) {
            $out .= $tens[intdiv($n, 10)];
            if ($n % 10) $out .= '-' . $units[$n % 10];
        } elseif ($n > 0) {
            $out .= $units[$n];
        }
        return $out;
    }
}
