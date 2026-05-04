<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verify {{ $invoice->number }} · {{ $invoice->brand?->name ?? config('app.name') }}</title>
    <meta name="robots" content="noindex,nofollow">
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; color:#0f172a; background:#f1f5f9; margin:0; padding:24px; line-height:1.45; }
        .card { max-width: 520px; margin: 24px auto; background:#fff; border-radius:14px; padding:24px 28px; box-shadow:0 1px 3px rgba(15,23,42,0.08); }
        .head { display:flex; align-items:center; gap:12px; margin-bottom:18px; }
        .dot { width:32px; height:32px; border-radius:8px; }
        h1 { margin:0; font-size:18px; }
        .muted { color:#64748b; font-size:12px; }
        .doc-title { text-transform:uppercase; letter-spacing:0.08em; color:#1e293b; font-size:11px; font-weight:700; margin-top:14px; }
        .num { font-family: ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace; font-size:18px; }
        .row { display:flex; justify-content:space-between; padding:8px 0; border-bottom:1px solid #e2e8f0; font-size:14px; }
        .row:last-child { border-bottom:0; }
        .row .label { color:#64748b; }
        .pill { display:inline-block; padding:2px 10px; border-radius:999px; font-size:11px; font-weight:600; }
        .pill-paid { background:#d1fae5; color:#065f46; }
        .pill-due  { background:#fef3c7; color:#92400e; }
        .pill-cancel { background:#fee2e2; color:#991b1b; }
        .total { margin:18px 0; padding:16px; background:#eff6ff; border:1px dashed #1a3fe6; border-radius:10px; text-align:center; }
        .total .label { color:#1e40af; font-size:11px; text-transform:uppercase; letter-spacing:0.08em; font-weight:600; }
        .total .amount { font-size:24px; font-weight:700; margin-top:4px; }
        .verified { background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0; padding:8px 12px; border-radius:8px; font-size:12px; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
        .check { width:18px; height:18px; border-radius:50%; background:#10b981; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-weight:700; font-size:11px; }
        .footer { text-align:center; color:#94a3b8; font-size:11px; margin-top:18px; }
    </style>
</head>
<body>
    @php
        $b = $invoice->brand;
        $balance = (float) $invoice->balance;
        $type = match ($invoice->invoice_type) {
            'proforma'    => 'Proforma Invoice',
            'tax_invoice' => 'Tax Invoice',
            default       => 'Invoice',
        };
    @endphp
    <div class="card">
        <div class="verified">
            <span class="check">&#10003;</span>
            <span>Verified document issued by {{ $b?->name ?? config('app.name') }}.</span>
        </div>

        <div class="head">
            <div class="dot" style="background-color:{{ $b->color ?? '#1a3fe6' }}"></div>
            <div>
                <h1>{{ $b?->name ?? config('app.name') }}</h1>
                <div class="muted">
                    @if ($b?->phone)   {{ $b->phone }} @endif
                    @if ($b?->email)   · {{ $b->email }} @endif
                    @if ($b?->tin)     · TIN {{ $b->tin }} @endif
                </div>
            </div>
        </div>

        <div class="doc-title">{{ $type }}</div>
        <div class="num">{{ $invoice->number }}</div>

        <div class="total">
            <div class="label">Total</div>
            <div class="amount">{{ $invoice->currency }} {{ number_format((float) $invoice->grand_total, 2) }}</div>
        </div>

        <div class="row">
            <span class="label">Bill to</span>
            <span>{{ $invoice->client?->name }}</span>
        </div>
        <div class="row">
            <span class="label">Date</span>
            <span>{{ $invoice->invoice_date?->format('d M Y') }}</span>
        </div>
        @if ($invoice->due_date)
            <div class="row">
                <span class="label">Due</span>
                <span>{{ $invoice->due_date->format('d M Y') }}</span>
            </div>
        @endif
        <div class="row">
            <span class="label">Status</span>
            <span>
                @if ($invoice->status === 'cancelled')
                    <span class="pill pill-cancel">Cancelled</span>
                @elseif ($balance <= 0 && (float) $invoice->grand_total > 0)
                    <span class="pill pill-paid">Paid</span>
                @else
                    <span class="pill pill-due">{{ $invoice->currency }} {{ number_format($balance, 2) }} due</span>
                @endif
            </span>
        </div>

        <div class="footer">
            Document reference: <span style="font-family:ui-monospace,monospace">{{ $invoice->public_token }}</span>
        </div>
    </div>
</body>
</html>
