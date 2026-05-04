<?php

namespace App\Services;

use App\Models\BankStatementLine;
use App\Models\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ReconciliationService
{
    /** Tolerance for amount matching (TZS). */
    public const AMOUNT_TOLERANCE = 1.00;

    /** Days a payment can predate or post-date a statement line and still match. */
    public const DATE_WINDOW_DAYS = 5;

    /**
     * Parse a CSV string and insert unmatched lines.
     * Auto-detects common header names (date, amount/credit, debit, reference, description, balance).
     *
     * @return array{imported:int, skipped:int, errors:array}
     */
    public function importCsv(string $csv, ?int $brandId, ?int $userId): array
    {
        $rows = $this->parseCsv($csv);
        if (empty($rows)) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['CSV had no rows.']];
        }

        $headers = array_map(fn ($h) => strtolower(trim($h)), array_keys($rows[0]));
        $colMap  = $this->detectColumns($headers);

        $imported = 0; $skipped = 0; $errors = [];
        foreach ($rows as $i => $r) {
            $r = array_combine($headers, array_values($r));

            $date = $this->parseDate($r[$colMap['date']] ?? null);
            if (! $date) { $errors[] = "Row " . ($i + 2) . ": invalid date"; continue; }

            $credit = $this->parseAmount($r[$colMap['credit']] ?? null);
            $debit  = $this->parseAmount($r[$colMap['debit']]  ?? null);
            $amount = $colMap['amount'] !== null ? $this->parseAmount($r[$colMap['amount']]) : ($credit ?: -1 * ($debit ?? 0));

            $direction = ($amount >= 0) ? 'in' : 'out';
            $absAmt    = round(abs((float) $amount), 2);
            if ($absAmt <= 0) { $skipped++; continue; }

            $reference   = (string) ($r[$colMap['reference']] ?? '');
            $description = (string) ($r[$colMap['description']] ?? '');
            $balance     = $colMap['balance'] !== null ? $this->parseAmount($r[$colMap['balance']]) : null;
            $counterparty= (string) ($r[$colMap['counterparty']] ?? '');

            $hash = hash('sha256', json_encode([
                $brandId, $date->toDateString(), $absAmt, $direction, trim($reference), trim($description),
            ]));

            $existing = BankStatementLine::withoutGlobalScopes()->where('row_hash', $hash)->exists();
            if ($existing) { $skipped++; continue; }

            BankStatementLine::create([
                'brand_id'        => $brandId,
                'uploaded_by_id'  => $userId,
                'statement_date'  => $date->toDateString(),
                'direction'       => $direction,
                'amount'          => $absAmt,
                'balance'         => $balance,
                'reference'       => Str::limit(trim($reference), 250) ?: null,
                'counterparty'    => Str::limit(trim($counterparty), 250) ?: null,
                'description'     => $description ?: null,
                'raw_row'         => $r,
                'row_hash'        => $hash,
                'status'          => 'unmatched',
            ]);
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped, 'errors' => $errors];
    }

    /**
     * For an inbound (credit) statement line, return a ranked list of candidate payments.
     * Score: amount-equal=50, ±0.01=40; reference contains=20; method-matches=10;
     * within ±N days=20 (closer = more); brand match=10.
     *
     * @return array<int, array{payment: Payment, score: int, reasons: array}>
     */
    public function suggestMatches(BankStatementLine $line, int $limit = 5): array
    {
        if ($line->direction !== 'in') return [];

        $window = self::DATE_WINDOW_DAYS;
        $start = $line->statement_date->copy()->subDays($window);
        $end   = $line->statement_date->copy()->addDays($window);
        $tolerance = self::AMOUNT_TOLERANCE;
        $low  = (float) $line->amount - $tolerance;
        $high = (float) $line->amount + $tolerance;

        $candidates = Payment::query()
            ->whereDoesntHave('bankLine')
            ->whereNull('reconciled_at')
            ->whereBetween('payment_date', [$start->toDateString(), $end->toDateString()])
            ->whereBetween('amount', [$low, $high])
            ->with(['invoice:id,number', 'client:id,name', 'brand:id,name'])
            ->limit(50)
            ->get();

        $ranked = [];
        foreach ($candidates as $p) {
            $score   = 0;
            $reasons = [];

            if ((float) $p->amount === (float) $line->amount) { $score += 50; $reasons[] = 'amount exact'; }
            elseif (abs((float) $p->amount - (float) $line->amount) < 0.02) { $score += 40; $reasons[] = 'amount ±0.01'; }

            if ($p->reference && $line->reference && stripos($line->reference, $p->reference) !== false) {
                $score += 20; $reasons[] = 'reference matches';
            } elseif ($p->reference && $line->description && stripos($line->description, $p->reference) !== false) {
                $score += 15; $reasons[] = 'reference in description';
            }

            $methodAliases = $this->methodAliases($p->method);
            foreach ($methodAliases as $alias) {
                if (stripos($line->reference . ' ' . $line->description, $alias) !== false) {
                    $score += 10; $reasons[] = "method ({$p->method}) keyword"; break;
                }
            }

            $daysOff = abs($p->payment_date->diffInDays($line->statement_date));
            $score  += max(0, 20 - $daysOff * 4);
            if ($daysOff === 0) $reasons[] = 'same day';
            else $reasons[] = "{$daysOff} days off";

            if ($p->brand_id && $line->brand_id && $p->brand_id === $line->brand_id) { $score += 10; $reasons[] = 'brand match'; }

            $ranked[] = ['payment' => $p, 'score' => $score, 'reasons' => $reasons];
        }

        usort($ranked, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($ranked, 0, $limit);
    }

    public function confirmMatch(BankStatementLine $line, Payment $payment, ?int $userId): void
    {
        \DB::transaction(function () use ($line, $payment, $userId) {
            $payment->forceFill([
                'bank_statement_line_id' => $line->id,
                'reconciled_at'          => now(),
            ])->save();

            $line->forceFill([
                'status'             => 'matched',
                'matched_payment_id' => $payment->id,
                'matched_at'         => now(),
                'matched_by_id'      => $userId,
            ])->save();
        });
    }

    public function unmatch(BankStatementLine $line): void
    {
        \DB::transaction(function () use ($line) {
            if ($line->matched_payment_id) {
                $p = Payment::find($line->matched_payment_id);
                if ($p) {
                    $p->forceFill(['bank_statement_line_id' => null, 'reconciled_at' => null])->save();
                }
            }
            $line->forceFill([
                'status'             => 'unmatched',
                'matched_payment_id' => null,
                'matched_at'         => null,
                'matched_by_id'      => null,
            ])->save();
        });
    }

    private function detectColumns(array $headers): array
    {
        $find = function (array $candidates) use ($headers) {
            foreach ($candidates as $c) {
                $key = array_search($c, $headers, true);
                if ($key !== false) return $headers[$key];
            }
            foreach ($headers as $h) {
                foreach ($candidates as $c) {
                    if (str_contains($h, $c)) return $h;
                }
            }
            return null;
        };

        return [
            'date'         => $find(['date','statement date','transaction date','txn date','posting date']),
            'value_date'   => $find(['value date','val date']),
            'amount'       => $find(['amount']),
            'credit'       => $find(['credit','deposit','cr']),
            'debit'        => $find(['debit','withdrawal','dr']),
            'balance'      => $find(['balance','running balance']),
            'reference'    => $find(['reference','ref','transaction ref','customer ref']),
            'description'  => $find(['description','narrative','particulars','details','memo']),
            'counterparty' => $find(['counterparty','from','to','sender','beneficiary','payer']),
        ];
    }

    private function parseCsv(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv); // strip BOM
        $lines = preg_split('/\r\n|\r|\n/', trim($csv));
        if (! $lines) return [];

        $rows = [];
        $head = null;
        foreach ($lines as $row) {
            if ($row === '') continue;
            $cells = str_getcsv($row);
            if ($head === null) { $head = $cells; continue; }
            // Pad/truncate to header length
            $cells = array_pad($cells, count($head), '');
            $rows[] = array_combine($head, array_slice($cells, 0, count($head)));
        }
        return $rows;
    }

    private function parseAmount($v): ?float
    {
        if ($v === null || $v === '') return null;
        $clean = preg_replace('/[^\d\.\-]/', '', (string) $v);
        if ($clean === '' || $clean === '-' || $clean === '.') return null;
        return (float) $clean;
    }

    private function parseDate($v): ?Carbon
    {
        if (! $v) return null;
        try { return Carbon::parse((string) $v); }
        catch (\Throwable) { return null; }
    }

    private function methodAliases(string $method): array
    {
        return match ($method) {
            'mpesa'    => ['mpesa','m-pesa','vodacom'],
            'airtel'   => ['airtel','airtel money'],
            'halopesa' => ['halopesa','halo'],
            'yas'      => ['yas','tigopesa','tigo','mixx'],
            'selcom'   => ['selcom','selcompay'],
            'nmb'      => ['nmb'],
            'crdb'     => ['crdb'],
            'nbc'      => ['nbc'],
            'transfer' => ['transfer','rtgs','swift','tisss','eft'],
            'cheque'   => ['cheque','chq','check'],
            default    => [$method],
        };
    }
}
