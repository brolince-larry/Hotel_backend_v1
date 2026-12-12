<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; color: #3E2723; }
        .receipt-box { width: 100%; border: 1px solid #eee; padding: 20px; }
        .header { text-align: center; border-bottom: 3px solid #FF7A1A; padding-bottom: 10px; }
        .qr-code { text-align: center; margin: 30px 0; }
        .items-table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        .items-table th { text-align: left; background: #fff5ed; padding: 8px; }
        .items-table td { padding: 8px; border-bottom: 1px solid #f0f0f0; }
        .total { text-align: right; font-weight: bold; font-size: 20px; margin-top: 20px; color: #FF7A1A; }
    </style>
</head>
<body>
<div class="receipt-box">
    <div class="header">
        <h1 style="margin:0;">SAVORY ELITE</h1>
        <p>Official Digital Receipt: #{{ $order->order_number }}</p>
    </div>

    <table class="items-table">
        <thead>
        <tr>
            <th>Item</th>
            <th>Qty</th>
            <th>Subtotal</th>
        </tr>
        </thead>
        <tbody>
        @foreach($order->items as $item)
            <tr>
                <td>{{ $item->food->name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>KSh {{ number_format($item->price * $item->quantity) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="total">Total: KSh {{ number_format($order->total_price) }}</div>

    <div class="qr-code">
        <img src="data:image/svg+xml;base64, {!! $qrcode !!}" width="150">
        <p style="font-size: 10px; color: #888;">SCAN TO VERIFY AUTHENTICITY</p>
    </div>

    <p style="text-align: center; font-size: 12px; font-style: italic;">
        Thank you for dining with Savory Elite!
    </p>
</div>
</body>
</html>
