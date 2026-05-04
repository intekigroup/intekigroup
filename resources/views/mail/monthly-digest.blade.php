<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $d['month_label'] }} digest</title>
</head>
<body style="font-family: Inter, Arial, sans-serif; background:#f8fafc; margin:0; padding:24px; color:#0f172a;">
    <table cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:680px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:12px;">
        <tr>
            <td style="padding:24px 28px; border-bottom:1px solid #e2e8f0;">
                <strong style="font-size:18px;">{{ $d['month_label'] }} performance digest</strong>
                <div style="color:#64748b; font-size:12px;">{{ $d['from'] }} → {{ $d['to'] }} · {{ config('app.name') }}</div>
            </td>
        </tr>

        @php $p = $d['pnl']['totals']; $net = $d['pnl']['net_total']; @endphp
        <tr>
            <td style="padding:18px 28px;">
                <strong>P&amp;L summary</strong>
                <table cellpadding="6" cellspacing="0" border="0" width="100%" style="margin-top:8px; font-size:13px;">
                    <tr>
                        <td>Revenue</td>
                        <td align="right" style="color:#047857; font-weight:600;">TZS {{ number_format($p['revenue']) }}</td>
                    </tr>
                    <tr><td>Expenses</td><td align="right" style="color:#b45309;">({{ number_format($p['expenses']) }})</td></tr>
                    <tr><td>Payroll</td><td align="right" style="color:#7c3aed;">({{ number_format($p['payroll']) }})</td></tr>
                    <tr><td>Loan interest</td><td align="right" style="color:#dc2626;">({{ number_format($p['loan_interest']) }})</td></tr>
                    <tr style="border-top:2px solid #0f172a;">
                        <td style="font-weight:700; padding-top:8px;">Net profit</td>
                        <td align="right" style="font-weight:700; padding-top:8px; color:{{ $net >= 0 ? '#047857' : '#dc2626' }};">TZS {{ number_format($net) }}</td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td style="padding:0 28px 18px;">
                <strong>Activity</strong>
                <table cellpadding="6" cellspacing="0" border="0" width="100%" style="margin-top:8px; font-size:13px;">
                    <tr><td>Invoices issued</td><td align="right">{{ number_format($d['kpis']['invoices_issued']) }}</td></tr>
                    <tr><td>Payments received</td><td align="right">{{ number_format($d['kpis']['payments_received']) }} · TZS {{ number_format($d['kpis']['cash_in']) }}</td></tr>
                    <tr><td>Invoices overdue (now)</td><td align="right" style="color:#dc2626;">{{ number_format($d['kpis']['overdue_count']) }} · TZS {{ number_format($d['kpis']['overdue_amount']) }}</td></tr>
                </table>
            </td>
        </tr>

        @if (! empty($d['top_clients']))
            <tr>
                <td style="padding:0 28px 18px;">
                    <strong>Top clients (by revenue)</strong>
                    <table cellpadding="6" cellspacing="0" border="0" width="100%" style="margin-top:8px; font-size:13px; border-top:1px solid #e2e8f0;">
                        @foreach ($d['top_clients'] as $c)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td>{{ $c['client'] }}</td>
                                <td align="right">{{ $c['count'] }} invoice{{ $c['count'] === 1 ? '' : 's' }}</td>
                                <td align="right" style="font-weight:600;">TZS {{ number_format($c['revenue']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        @endif

        @if (! empty($d['top_expense_groups']))
            <tr>
                <td style="padding:0 28px 18px;">
                    <strong>Top expense categories</strong>
                    <table cellpadding="6" cellspacing="0" border="0" width="100%" style="margin-top:8px; font-size:13px; border-top:1px solid #e2e8f0;">
                        @foreach ($d['top_expense_groups'] as $e)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td>{{ ucwords(str_replace('_', ' ', $e['group'])) }}</td>
                                <td align="right" style="font-weight:600; color:#b45309;">TZS {{ number_format($e['total']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        @endif

        @if (! empty($d['overdue_ar']))
            <tr>
                <td style="padding:0 28px 18px;">
                    <strong>Overdue AR (top 10)</strong>
                    <table cellpadding="6" cellspacing="0" border="0" width="100%" style="margin-top:8px; font-size:13px; border-top:1px solid #e2e8f0;">
                        @foreach ($d['overdue_ar'] as $r)
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="font-family:monospace; font-size:11px;">{{ $r['number'] }}</td>
                                <td>{{ $r['client'] }} · {{ $r['brand'] }}</td>
                                <td align="right" style="color:#dc2626;">due {{ $r['due'] }}</td>
                                <td align="right" style="font-weight:600;">TZS {{ number_format($r['balance']) }}</td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        @endif

        <tr>
            <td style="padding:16px 28px; border-top:1px solid #e2e8f0; color:#64748b; font-size:11px;">
                Auto-generated on the 1st of each month from {{ config('app.name') }}.
            </td>
        </tr>
    </table>
</body>
</html>
