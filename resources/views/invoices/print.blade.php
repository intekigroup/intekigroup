<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }} · {{ $invoice->brand?->name ?? config('app.name') }}</title>
    <style>
        @page { size: A4; margin: 18mm 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a; font-size: 12px; line-height: 1.45; margin: 0;
            background: #f8fafc;
        }
        .sheet {
            max-width: 800px; margin: 24px auto; padding: 28px 32px; background: #fff;
            box-shadow: 0 0 0 1px #e2e8f0;
        }
        h1 { font-size: 22px; margin: 0; }
        .muted { color: #64748b; }
        .small { font-size: 11px; }
        .right { text-align: right; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 18px; }
        .brand-block { display: flex; align-items: flex-start; gap: 10px; }
        .brand-dot { width: 36px; height: 36px; border-radius: 8px; }
        .meta { font-size: 11px; color: #475569; }
        .doc-title {
            text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700;
            color: #1e293b; font-size: 13px;
        }
        .num { font-family: ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        .meta-grid { width: 100%; margin: 12px 0 18px; border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0; }
        .meta-grid td { padding: 8px 6px; vertical-align: top; }
        .meta-grid td.label { color: #64748b; width: 110px; font-size: 11px; }
        .items th, .items td { padding: 8px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .items th { text-align: left; font-size: 10px; text-transform: uppercase; letter-spacing: 0.06em; color: #64748b; background: #f8fafc; }
        .items td.qty, .items td.price, .items td.amt { text-align: right; font-variant-numeric: tabular-nums; }
        .totals { width: 280px; margin-left: auto; margin-top: 10px; }
        .totals td { padding: 5px 6px; }
        .totals td.label { color: #64748b; }
        .totals td.val { text-align: right; font-variant-numeric: tabular-nums; }
        .grand { border-top: 2px solid #0f172a; font-weight: 700; font-size: 14px; }
        .balance-pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-weight: 600; font-size: 10px; }
        .pill-paid { background: #d1fae5; color: #065f46; }
        .pill-due  { background: #fef3c7; color: #92400e; }
        .footer-block { margin-top: 22px; padding-top: 12px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #334155; }
        .pay-instructions { white-space: pre-wrap; }
        .actions { max-width: 800px; margin: 12px auto -12px; text-align: right; }
        .btn {
            display: inline-block; padding: 8px 14px; background: #1a3fe6; color: #fff;
            border-radius: 6px; text-decoration: none; font-size: 12px; border: 0;
            font-family: inherit; cursor: pointer;
        }
        .btn-secondary { background: #fff; color: #1a3fe6; border: 1px solid #c7d2fe; margin-right: 8px; }

        @media print {
            body { background: #fff; }
            .sheet { box-shadow: none; margin: 0 auto; }
            .actions, .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="actions no-print">
        <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-secondary">Back</a>
        <button onclick="window.print()" class="btn">Print / Save as PDF</button>
    </div>

    <div class="sheet">
        @php
            $b = $invoice->brand;
            $type = match ($invoice->invoice_type) {
                'proforma'    => 'Proforma Invoice',
                'tax_invoice' => 'Tax Invoice',
                default       => 'Invoice',
            };
            $balance = (float) $invoice->balance;
        @endphp

        <div class="head">
            <div class="brand-block">
                <div class="brand-dot" style="background-color:{{ $b->color ?? '#1a3fe6' }}"></div>
                <div>
                    <h1>{{ $b->name ?? config('app.name') }}</h1>
                    <div class="meta">
                        @if ($b?->address)   {{ $b->address }}<br> @endif
                        @if ($b?->phone)     {{ $b->phone }}      @endif
                        @if ($b?->email)     · {{ $b->email }}    @endif
                        @if ($b?->website)   · {{ $b->website }}  @endif
                        @if ($b?->tin)       <br>TIN: {{ $b->tin }} @endif
                        @if ($b?->vrn)       · VRN: {{ $b->vrn }}  @endif
                    </div>
                </div>
            </div>
            <div class="right">
                <div class="doc-title">{{ $type }}</div>
                <div class="num">{{ $invoice->number }}</div>
                <div class="meta">
                    Date: {{ $invoice->invoice_date?->format('d M Y') }}<br>
                    Due:  {{ $invoice->due_date?->format('d M Y') ?? '—' }}<br>
                    @if ($balance <= 0 && $invoice->grand_total > 0)
                        <span class="balance-pill pill-paid">PAID</span>
                    @elseif ($balance > 0)
                        <span class="balance-pill pill-due">{{ $invoice->currency }} {{ number_format($balance, 2) }} due</span>
                    @endif
                </div>
            </div>
        </div>

        <table class="meta-grid">
            <tr>
                <td class="label">Bill to</td>
                <td>
                    <strong>{{ $invoice->client?->name }}</strong><br>
                    @if ($invoice->client?->company_name && $invoice->client->company_name !== $invoice->client->name)
                        {{ $invoice->client->company_name }}<br>
                    @endif
                    @if ($invoice->client?->phone)   {{ $invoice->client->phone }}<br> @endif
                    @if ($invoice->client?->email)   {{ $invoice->client->email }}<br> @endif
                    @if ($invoice->client?->address) {{ $invoice->client->address }}   @endif
                </td>
                <td class="label">Currency</td>
                <td>{{ $invoice->currency }}</td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th style="width:42%">Item</th>
                    <th>Unit</th>
                    <th class="right">Qty</th>
                    <th class="right">Price</th>
                    <th class="right">Disc</th>
                    <th class="right">Tax %</th>
                    <th class="right">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($invoice->items as $it)
                    <tr>
                        <td>
                            <strong>{{ $it->name }}</strong>
                            @if ($it->description) <br><span class="muted small">{{ $it->description }}</span> @endif
                        </td>
                        <td>{{ $it->unit }}</td>
                        <td class="qty">{{ rtrim(rtrim(number_format((float) $it->quantity, 2), '0'), '.') }}</td>
                        <td class="price">{{ number_format((float) $it->unit_price, 2) }}</td>
                        <td class="price">{{ number_format((float) $it->discount, 2) }}</td>
                        <td class="price">{{ rtrim(rtrim(number_format((float) $it->tax_rate, 2), '0'), '.') }}</td>
                        <td class="amt">{{ number_format((float) $it->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr><td class="label">Subtotal</td><td class="val">{{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
            <tr><td class="label">Discount</td><td class="val">{{ number_format((float) $invoice->discount_total, 2) }}</td></tr>
            <tr><td class="label">Tax</td><td class="val">{{ number_format((float) $invoice->tax_total, 2) }}</td></tr>
            <tr class="grand"><td>Total</td><td class="val">{{ $invoice->currency }} {{ number_format((float) $invoice->grand_total, 2) }}</td></tr>
            @if ((float) $invoice->paid_total > 0)
                <tr><td class="label">Paid</td><td class="val">({{ number_format((float) $invoice->paid_total, 2) }})</td></tr>
                <tr><td class="label"><strong>Balance</strong></td><td class="val"><strong>{{ number_format((float) $invoice->balance, 2) }}</strong></td></tr>
            @endif
        </table>

        @if ($invoice->payment_instructions || $invoice->terms || $invoice->notes)
            <div class="footer-block">
                @if ($invoice->payment_instructions)
                    <div><strong>Payment instructions</strong></div>
                    <div class="pay-instructions">{{ $invoice->payment_instructions }}</div>
                @endif
                @if ($b && (! empty($b->bank_accounts) || ! empty($b->mobile_money)))
                    <table style="width:100%; margin-top:8px;">
                        <tr>
                            @if (! empty($b->bank_accounts))
                                <td style="vertical-align:top; padding-right:12px;">
                                    <div class="muted small">Bank accounts</div>
                                    @foreach ($b->bank_accounts as $row)
                                        <div>{{ $row['bank'] ?? '' }} · <span class="num">{{ $row['account_no'] ?? '' }}</span> · {{ $row['account_name'] ?? '' }}</div>
                                    @endforeach
                                </td>
                            @endif
                            @if (! empty($b->mobile_money))
                                <td style="vertical-align:top;">
                                    <div class="muted small">Mobile money</div>
                                    @foreach ($b->mobile_money as $row)
                                        <div>{{ $row['provider'] ?? '' }} · {{ $row['number'] ?? '' }}</div>
                                    @endforeach
                                </td>
                            @endif
                        </tr>
                    </table>
                @endif
                @if ($invoice->terms)
                    <div style="margin-top:10px;"><strong>Terms</strong><br>{{ $invoice->terms }}</div>
                @endif
                @if ($invoice->notes)
                    <div style="margin-top:10px;"><strong>Notes</strong><br>{{ $invoice->notes }}</div>
                @endif
            </div>
        @endif

        @php
            $verifyUrl = route('public.invoice', ['token' => $invoice->public_token]);
            $qrUri     = \App\Support\Qr::dataUri($verifyUrl, 180);
        @endphp
        <table style="width:100%; margin-top:18px;">
            <tr>
                <td style="vertical-align:bottom;">
                    <div class="small muted">
                        Thank you for choosing {{ $b?->name ?? config('app.name') }}.
                    </div>
                </td>
                <td style="width:120px; text-align:right; vertical-align:bottom;">
                    <img src="{{ $qrUri }}" alt="Verify" style="width:96px; height:96px;">
                    <div class="small muted" style="margin-top:4px;">Scan to verify</div>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>
