<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $receipt->number }} · {{ $receipt->brand?->name ?? config('app.name') }}</title>
    <style>
        @page { size: A4; margin: 18mm 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #0f172a; font-size: 12px; line-height: 1.45; margin: 0;
            background: #f8fafc;
        }
        .sheet {
            max-width: 700px; margin: 24px auto; padding: 28px 32px; background: #fff;
            box-shadow: 0 0 0 1px #e2e8f0;
        }
        h1 { font-size: 22px; margin: 0; }
        .muted { color: #64748b; }
        .right { text-align: right; }
        .small { font-size: 11px; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 18px; }
        .brand-block { display: flex; align-items: flex-start; gap: 10px; }
        .brand-dot { width: 36px; height: 36px; border-radius: 8px; }
        .meta { font-size: 11px; color: #475569; }
        .doc-title {
            text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700;
            color: #1e293b; font-size: 13px;
        }
        .num { font-family: ui-monospace, "SFMono-Regular", Menlo, Consolas, monospace; font-size: 14px; }
        .grid {
            border-top: 1px solid #e2e8f0; border-bottom: 1px solid #e2e8f0;
            margin: 14px 0 18px; padding: 10px 0;
        }
        .row { display: flex; gap: 16px; padding: 6px 0; }
        .row .label { color: #64748b; width: 140px; }
        .amount-box {
            border: 2px dashed #1a3fe6; border-radius: 8px; padding: 18px 22px;
            margin: 18px 0; text-align: center; background: #eff6ff;
        }
        .amount-box .label { color: #1e40af; text-transform: uppercase; letter-spacing: 0.08em; font-size: 10px; font-weight: 600; }
        .amount-box .amount { font-size: 28px; font-weight: 700; font-variant-numeric: tabular-nums; color: #0f172a; margin-top: 6px; }
        .amount-box .words { color: #475569; font-style: italic; margin-top: 4px; font-size: 11px; }
        .stamp {
            display: inline-block; padding: 6px 14px; border: 2px solid;
            border-radius: 8px; font-weight: 700; letter-spacing: 0.08em;
            transform: rotate(-6deg); font-size: 14px; opacity: 0.85;
        }
        .stamp-issued { color: #059669; border-color: #059669; }
        .stamp-reversed { color: #dc2626; border-color: #dc2626; }
        .footer-block { margin-top: 22px; padding-top: 12px; border-top: 1px solid #e2e8f0; font-size: 11px; color: #334155; }
        .actions { max-width: 700px; margin: 12px auto -12px; text-align: right; }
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
        <a href="{{ route('payments.show', $receipt->payment_id) }}" class="btn btn-secondary">Back</a>
        <button onclick="window.print()" class="btn">Print / Save as PDF</button>
    </div>

    <div class="sheet">
        @php $b = $receipt->brand; @endphp

        <div class="head">
            <div class="brand-block">
                <div class="brand-dot" style="background-color:{{ $b->color ?? '#1a3fe6' }}"></div>
                <div>
                    <h1>{{ $b->name ?? config('app.name') }}</h1>
                    <div class="meta">
                        @if ($b?->address) {{ $b->address }}<br> @endif
                        @if ($b?->phone)   {{ $b->phone }}      @endif
                        @if ($b?->email)   · {{ $b->email }}    @endif
                        @if ($b?->tin)     <br>TIN: {{ $b->tin }} @endif
                        @if ($b?->vrn)     · VRN: {{ $b->vrn }}  @endif
                    </div>
                </div>
            </div>
            <div class="right">
                <div class="doc-title">Official Receipt</div>
                <div class="num">{{ $receipt->number }}</div>
                <div class="meta">Date: {{ $receipt->receipt_date?->format('d M Y') }}</div>
                @if ($receipt->status === 'reversed')
                    <div style="margin-top:10px;"><span class="stamp stamp-reversed">REVERSED</span></div>
                @else
                    <div style="margin-top:10px;"><span class="stamp stamp-issued">PAID</span></div>
                @endif
            </div>
        </div>

        <div class="grid">
            <div class="row"><div class="label">Received from</div><div><strong>{{ $receipt->client?->name }}</strong>@if ($receipt->client?->phone) · {{ $receipt->client->phone }} @endif</div></div>
            <div class="row"><div class="label">For invoice</div><div class="num">{{ $receipt->invoice?->number ?? '—' }}</div></div>
            @if ($receipt->payment)
                <div class="row"><div class="label">Payment method</div><div>{{ ucfirst($receipt->payment->method) }}@if ($receipt->payment->reference) · ref <span class="num">{{ $receipt->payment->reference }}</span>@endif</div></div>
                <div class="row"><div class="label">Payment number</div><div class="num">{{ $receipt->payment->number }}</div></div>
            @endif
        </div>

        <div class="amount-box">
            <div class="label">Amount received</div>
            <div class="amount">TZS {{ number_format((float) $receipt->amount, 2) }}</div>
            <div class="words">({{ \Illuminate\Support\Str::title($amountInWords) }} only.)</div>
        </div>

        @if ($receipt->invoice && (float) $receipt->invoice->balance > 0)
            <div class="muted small">After this receipt, outstanding balance on invoice {{ $receipt->invoice->number }}: <strong>{{ $receipt->invoice->currency }} {{ number_format((float) $receipt->invoice->balance, 2) }}</strong>.</div>
        @elseif ($receipt->invoice)
            <div class="muted small">Invoice {{ $receipt->invoice->number }} is now <strong>fully settled</strong>.</div>
        @endif

        @php
            $verifyUrl = route('public.receipt', ['token' => $receipt->public_token]);
            $qrUri     = \App\Support\Qr::dataUri($verifyUrl, 180);
        @endphp
        <table style="width:100%; margin-top:18px;">
            <tr>
                <td style="vertical-align:bottom;">
                    <div class="small muted">
                        Issued on behalf of {{ $b?->name ?? config('app.name') }}.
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
