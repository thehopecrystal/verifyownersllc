<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $invoice->invoice_number }} — VerifyOwners</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Arial', sans-serif; font-size: 13px; color: #1f2937; padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; }
        .logo { font-size: 22px; font-weight: 800; color: #1D4ED8; }
        .logo-sub { font-size: 11px; color: #6b7280; }
        .invoice-meta { text-align: right; }
        .invoice-meta h1 { font-size: 28px; font-weight: 700; color: #1f2937; }
        .invoice-meta p { font-size: 12px; color: #6b7280; margin-top: 3px; }
        .parties { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 35px; }
        .party-label { font-size: 10px; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; font-weight: 600; margin-bottom: 5px; }
        .party-name { font-weight: 700; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 25px; }
        thead th { background: #f3f4f6; padding: 10px 12px; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #374151; border-bottom: 2px solid #e5e7eb; }
        tbody td { padding: 10px 12px; border-bottom: 1px solid #f3f4f6; }
        .text-right { text-align: right; }
        .totals { display: flex; justify-content: flex-end; margin-bottom: 30px; }
        .totals-box { width: 240px; }
        .totals-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; }
        .totals-row.grand { font-weight: 700; font-size: 15px; border-top: 2px solid #e5e7eb; padding-top: 10px; margin-top: 5px; }
        .status-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600; margin-left: 8px; }
        .status-paid { background: #d1fae5; color: #065f46; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #e5e7eb; font-size: 11px; color: #9ca3af; text-align: center; }
        .watermark { position: fixed; top: 45%; left: 50%; transform: translate(-50%,-50%) rotate(-30deg); font-size: 80px; font-weight: 900; color: rgba(16,185,129,0.08); z-index: -1; white-space: nowrap; }
        @media print {
            body { padding: 20px; }
            @page { margin: 10mm; }
        }
    </style>
</head>
<body>
    @if($invoice->status === 'paid')
    <div class="watermark">PAID</div>
    @endif

    <div class="header">
        <div>
            <div class="logo">VerifyOwners</div>
            <div class="logo-sub">Africa's Trusted Asset Verification Network</div>
            @if(\App\Models\Setting::get('app_address'))
            <div style="font-size:11px;color:#6b7280;margin-top:5px;">{{ \App\Models\Setting::get('app_address') }}</div>
            @endif
        </div>
        <div class="invoice-meta">
            <h1>INVOICE <span class="status-badge {{ $invoice->status === 'paid' ? 'status-paid' : 'status-pending' }}">{{ strtoupper($invoice->status) }}</span></h1>
            <p>{{ $invoice->invoice_number }}</p>
            <p>Date: {{ $invoice->created_at->format('d M Y') }}</p>
            @if($invoice->due_at)<p>Due: {{ $invoice->due_at->format('d M Y') }}</p>@endif
        </div>
    </div>

    <div class="parties">
        <div>
            <div class="party-label">From</div>
            <div class="party-name">VerifyOwners</div>
            <div style="font-size:12px;color:#6b7280;">{{ \App\Models\Setting::get('app_email','support@verifyowners.com') }}</div>
        </div>
        <div>
            <div class="party-label">Bill To</div>
            <div class="party-name">{{ $invoice->user->name }}</div>
            <div style="font-size:12px;color:#6b7280;">{{ $invoice->user->email }}</div>
            @if($invoice->user->phone)<div style="font-size:12px;color:#6b7280;">{{ $invoice->user->phone }}</div>@endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Description</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->items ?? [] as $item)
            <tr>
                <td>{{ $item['description'] ?? '' }}</td>
                <td class="text-right">{{ $item['qty'] ?? 1 }}</td>
                <td class="text-right">₦{{ number_format($item['unit_price'] ?? 0, 2) }}</td>
                <td class="text-right">₦{{ number_format(($item['qty'] ?? 1) * ($item['unit_price'] ?? 0), 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals">
        <div class="totals-box">
            <div class="totals-row"><span>Subtotal</span><span>₦{{ number_format($invoice->subtotal, 2) }}</span></div>
            @if($invoice->tax > 0)
            <div class="totals-row"><span>Tax (7.5% VAT)</span><span>₦{{ number_format($invoice->tax, 2) }}</span></div>
            @endif
            <div class="totals-row grand"><span>Total</span><span>₦{{ number_format($invoice->total, 2) }}</span></div>
        </div>
    </div>

    @if($invoice->notes)
    <div style="background:#f9fafb;padding:12px 16px;border-radius:8px;font-size:12px;color:#4b5563;margin-bottom:20px;">
        <strong>Notes:</strong> {{ $invoice->notes }}
    </div>
    @endif

    <div class="footer">
        <p>Thank you for your business. This invoice was generated by VerifyOwners.</p>
        <p style="margin-top:4px;">For support: {{ \App\Models\Setting::get('app_email','support@verifyowners.com') }} &nbsp;|&nbsp; {{ \App\Models\Setting::get('app_phone','+234 000 000 0000') }}</p>
    </div>

    <script>window.onload = () => window.print();</script>
</body>
</html>
