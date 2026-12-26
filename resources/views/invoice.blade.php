{{-- Printable invoice of a successful payment (see InvoiceController). Self-contained so it prints the same everywhere. --}}
@php
    $money = fn (int $amount): string => 'BDT '.number_format($amount);
    $address = implode(', ', (array) ($contact['address'] ?? []));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Invoice {{ $payment->invoice_number }} · {{ $brand['name'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f7f3; color: #3f3f46; font: 14px/1.55 ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .toolbar { display: flex; justify-content: flex-end; gap: 8px; max-width: 820px; margin: 24px auto 12px; padding: 0 16px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 10px; padding: 10px 18px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #16904a; color: #fff; }
        .btn-primary:hover { background: #12783e; }
        .sheet { max-width: 820px; margin: 0 auto 40px; background: #fff; border: 1px solid #e4e4e7; border-top: 5px solid #16904a; border-radius: 14px; padding: 40px; }
        .top { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 24px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 52px; height: 52px; object-fit: contain; }
        .brand-name { font-size: 20px; font-weight: 700; color: #0f5c30; }
        .muted { color: #71717a; }
        .small { font-size: 12px; }
        .title { text-align: right; }
        .title h1 { margin: 0; font-size: 28px; letter-spacing: 2px; color: #18181b; }
        .stamp { display: inline-block; margin-top: 6px; padding: 3px 12px; border: 2px solid #16904a; border-radius: 999px; color: #16904a; font-size: 12px; font-weight: 700; letter-spacing: 1px; }
        .meta { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 32px 0 28px; padding: 20px; background: #f6faf7; border-radius: 10px; }
        .label { font-size: 11px; font-weight: 700; letter-spacing: .6px; text-transform: uppercase; color: #71717a; margin-bottom: 4px; }
        .value { color: #18181b; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; letter-spacing: .6px; text-transform: uppercase; color: #71717a; padding: 10px 8px; border-bottom: 2px solid #e4e4e7; }
        td { padding: 14px 8px; border-bottom: 1px solid #f0f0f2; vertical-align: top; }
        .num { text-align: right; white-space: nowrap; }
        .item { color: #18181b; font-weight: 600; }
        .totals { margin-left: auto; width: 100%; max-width: 320px; margin-top: 16px; }
        .totals td { border: 0; padding: 6px 8px; }
        .totals .grand td { border-top: 2px solid #18181b; padding-top: 12px; font-size: 17px; font-weight: 700; color: #18181b; }
        .paid td { color: #16904a; font-weight: 600; }
        .footer { margin-top: 36px; padding-top: 20px; border-top: 1px solid #e4e4e7; text-align: center; }
        @media (max-width: 560px) {
            .sheet { padding: 24px 18px; border-radius: 0; }
            .title { text-align: left; }
            th.hide-sm, td.hide-sm { display: none; }
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; max-width: none; border: 0; border-top: 5px solid #16904a; border-radius: 0; padding: 24px 0; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="btn btn-primary" onclick="window.print()">Print / Save as PDF</button>
    </div>

    <main class="sheet">
        <div class="top">
            <div>
                <div class="brand">
                    @if (! empty($brand['logo']))
                        <img src="{{ $brand['logo'] }}" alt="">
                    @endif
                    <div>
                        <div class="brand-name">{{ $brand['name'] }}</div>
                        @if (! empty($brand['tagline']))
                            <div class="muted small">{{ $brand['tagline'] }}</div>
                        @endif
                    </div>
                </div>
                <div class="muted small" style="margin-top: 12px">
                    @if ($address !== '')
                        {{ $address }}<br>
                    @endif
                    @if (! empty($contact['phone']))
                        Phone: {{ $contact['phone'] }}
                    @endif
                    @if (! empty($contact['email']))
                        · {{ $contact['email'] }}
                    @endif
                </div>
            </div>
            <div class="title">
                <h1>INVOICE</h1>
                <div class="value">{{ $payment->invoice_number }}</div>
                <span class="stamp">PAID</span>
            </div>
        </div>

        <div class="meta">
            <div>
                <div class="label">Billed to</div>
                <div class="value">{{ $payer['name'] }}</div>
                @if ($payer['email'])
                    <div class="muted">{{ $payer['email'] }}</div>
                @endif
                @if ($payer['phone'])
                    <div class="muted">{{ $payer['phone'] }}</div>
                @endif
            </div>
            <div>
                <div class="label">Invoice date</div>
                <div class="value">{{ $payment->paid_at->format('j F Y') }}</div>
                <div class="muted small">{{ $payment->paid_at->format('g:i A') }}</div>
                @if ($reference)
                    <div class="label" style="margin-top: 10px">Reference</div>
                    <div class="value">{{ $reference }}</div>
                @endif
            </div>
            <div>
                <div class="label">Payment</div>
                <div class="value">{{ $payment->methodName() ?? 'Online payment' }}</div>
                <div class="muted small">Transaction {{ $payment->tran_id }}</div>
                @if ($payment->bank_tran_id)
                    <div class="muted small">Bank transaction {{ $payment->bank_tran_id }}</div>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th class="num hide-sm">Unit price</th>
                    <th class="num">Qty</th>
                    <th class="num">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $line)
                    <tr>
                        <td>
                            <div class="item">{{ $line['description'] }}</div>
                            @if ($line['detail'])
                                <div class="muted small">{{ $line['detail'] }}</div>
                            @endif
                        </td>
                        <td class="num hide-sm">{{ $money($line['unit_price']) }}</td>
                        <td class="num">{{ $line['quantity'] }}</td>
                        <td class="num">{{ $money($line['amount']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            <tr>
                <td>Subtotal</td>
                <td class="num">{{ $money($payment->amount) }}</td>
            </tr>
            <tr class="grand">
                <td>Total</td>
                <td class="num">{{ $money($payment->amount) }}</td>
            </tr>
            <tr class="paid">
                <td>Paid on {{ $payment->paid_at->format('j M Y') }}</td>
                <td class="num">{{ $money($payment->amount) }}</td>
            </tr>
            <tr>
                <td>Balance due</td>
                <td class="num">{{ $money(0) }}</td>
            </tr>
        </table>

        <div class="footer muted small">
            Thank you for travelling with {{ $brand['name'] }}.<br>
            This invoice was generated electronically and is valid without a signature.
        </div>
    </main>
</body>
</html>
