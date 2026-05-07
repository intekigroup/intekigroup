<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Expense;
use App\Models\Invoice;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tanzanian VAT report.
 *
 * Output VAT  = SUM(invoices.tax_total)  for invoices.invoice_date in period (excl. cancelled / refunded / written_off / proforma)
 * Input VAT   = SUM(expenses.tax_amount) for expenses.expense_date in period where tax_included = true (excl. cancelled / rejected)
 * Net payable = Output VAT - Input VAT (positive = owed to TRA, negative = credit)
 *
 * Per-brand because each brand carries its own VRN.
 */
class VatReportService
{
    public function build(Carbon $from, Carbon $to, ?int $brandId = null): array
    {
        $output = Invoice::query()
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotIn('status', ['cancelled', 'refunded', 'written_off'])
            ->where(function ($q) {
                $q->whereNull('invoice_type')->orWhere('invoice_type', '!=', 'proforma');
            })
            ->when($brandId, fn ($q, $b) => $q->where('brand_id', $b))
            ->select('brand_id',
                DB::raw('SUM(grand_total) as gross_sales'),
                DB::raw('SUM(subtotal)    as net_sales'),
                DB::raw('SUM(tax_total)   as output_vat'),
                DB::raw('COUNT(*)         as invoice_count'))
            ->groupBy('brand_id')
            ->get()
            ->keyBy('brand_id');

        $input = Expense::query()
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotIn('status', ['cancelled', 'rejected', 'draft'])
            ->where('tax_included', true)
            ->when($brandId, fn ($q, $b) => $q->where('brand_id', $b))
            ->select('brand_id',
                DB::raw('SUM(amount)     as gross_purchases'),
                DB::raw('SUM(tax_amount) as input_vat'),
                DB::raw('COUNT(*)        as expense_count'))
            ->groupBy('brand_id')
            ->get()
            ->keyBy('brand_id');

        $brandIds = $output->keys()->merge($input->keys())->unique()->values();
        $brands = Brand::whereIn('id', $brandIds)
            ->when($brandId, fn ($q, $b) => $q->where('id', $b))
            ->orderBy('sort_order')
            ->get(['id', 'name', 'color', 'vrn', 'tin'])
            ->keyBy('id');

        $rows = [];
        $totals = ['output_vat' => 0.0, 'input_vat' => 0.0, 'net' => 0.0,
                   'gross_sales' => 0.0, 'gross_purchases' => 0.0,
                   'invoice_count' => 0, 'expense_count' => 0];

        foreach ($brandIds as $bid) {
            $brand = $brands->get($bid);
            if (! $brand) continue;
            $o = $output->get($bid);
            $i = $input->get($bid);

            $outVat = (float) ($o->output_vat ?? 0);
            $inVat  = (float) ($i->input_vat  ?? 0);
            $net    = $outVat - $inVat;

            $rows[] = [
                'brand'           => $brand,
                'gross_sales'     => (float) ($o->gross_sales ?? 0),
                'net_sales'       => (float) ($o->net_sales   ?? 0),
                'output_vat'      => $outVat,
                'invoice_count'   => (int)   ($o->invoice_count ?? 0),
                'gross_purchases' => (float) ($i->gross_purchases ?? 0),
                'input_vat'       => $inVat,
                'expense_count'   => (int)   ($i->expense_count ?? 0),
                'net_payable'     => $net,
            ];

            $totals['output_vat']      += $outVat;
            $totals['input_vat']       += $inVat;
            $totals['net']             += $net;
            $totals['gross_sales']     += (float) ($o->gross_sales ?? 0);
            $totals['gross_purchases'] += (float) ($i->gross_purchases ?? 0);
            $totals['invoice_count']   += (int)   ($o->invoice_count ?? 0);
            $totals['expense_count']   += (int)   ($i->expense_count  ?? 0);
        }

        // Per-month time series across all brands in scope (single line for chart context)
        $monthly = Invoice::query()
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotIn('status', ['cancelled', 'refunded', 'written_off'])
            ->where(function ($q) {
                $q->whereNull('invoice_type')->orWhere('invoice_type', '!=', 'proforma');
            })
            ->when($brandId, fn ($q, $b) => $q->where('brand_id', $b))
            ->select(
                $this->monthSelect('invoice_date', 'month'),
                DB::raw('SUM(tax_total) as output_vat'))
            ->groupBy('month')->orderBy('month')->get();

        return [
            'from'    => $from->toDateString(),
            'to'      => $to->toDateString(),
            'rows'    => $rows,
            'totals'  => $totals,
            'monthly' => $monthly,
        ];
    }

    private function monthSelect(string $column, string $alias): \Illuminate\Contracts\Database\Query\Expression
    {
        $wrapped = DB::getQueryGrammar()->wrap($column);
        $expr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$wrapped})"
            : "DATE_FORMAT({$wrapped}, '%Y-%m')";

        return DB::raw("{$expr} as {$alias}");
    }
}
