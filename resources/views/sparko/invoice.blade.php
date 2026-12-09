<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice {{ $payment->payment_id }}</title>
    <style>
        @page {
            margin: 56px;
        }

        body {
            margin: 0;
            color: #191f28;
            font-family: 'DejaVu Sans', Helvetica, Arial, sans-serif;
            font-size: 12px;
        }

        .head {
            margin-bottom: 28px;
        }

        .title {
            margin: 0 0 4px;
            font-size: 20px;
            letter-spacing: 0.04em;
        }

        .subtitle {
            margin: 0;
            color: #6b7684;
            font-size: 11px;
        }

        .amount {
            margin: 0 0 28px;
            padding: 18px 20px;
            border: 1px solid #e5e8eb;
            border-radius: 10px;
        }

        .amount-label {
            margin: 0 0 4px;
            color: #6b7684;
            font-size: 11px;
        }

        .amount-value {
            margin: 0;
            font-size: 22px;
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 9px 0;
            border-bottom: 1px solid #e5e8eb;
            text-align: left;
            vertical-align: top;
        }

        th {
            width: 34%;
            color: #6b7684;
            font-weight: normal;
        }

        td {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="head">
        <h1 class="title">INVOICE</h1>
        <p class="subtitle">{{ $payment->payment_id }}</p>
    </div>

    <div class="amount">
        <p class="amount-label">Amount paid</p>
        <p class="amount-value">₩{{ number_format((int) $payment->amount) }}</p>
    </div>

    <table>
        <tr><th>Order</th><td>{{ $payment->order_name }}</td></tr>
        <tr><th>Paid at</th><td>{{ $payment->paid_at?->toIso8601String() ?? '' }}</td></tr>
        <tr><th>Status</th><td>{{ $payment->status }}</td></tr>
    </table>
</body>
</html>
