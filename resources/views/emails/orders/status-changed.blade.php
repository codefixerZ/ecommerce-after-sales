<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order Status Update</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: 0 auto; }
        .header { background: #1e40af; color: white; padding: 20px; text-align: center; }
        .content { padding: 30px; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 4px; font-weight: bold; }
        .footer { background: #f3f4f6; padding: 15px; text-align: center; font-size: 12px; color: #6b7280; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { padding: 10px; border: 1px solid #e5e7eb; text-align: left; }
        th { background: #f9fafb; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Order Update</h1>
        <p>{{ config('app.name') }}</p>
    </div>
    <div class="content">
        <p>Hello {{ $order->customer->name }},</p>
        <p>Your order <strong>{{ $order->order_number }}</strong> has been updated.</p>

        <table>
            <tr><th>Order Number</th><td>{{ $order->order_number }}</td></tr>
            <tr><th>Previous Status</th><td>{{ $previousStatus->label() }}</td></tr>
            <tr><th>New Status</th><td>{{ $newStatus->label() }}</td></tr>
            <tr><th>Total Amount</th><td>{{ number_format($order->total_amount, 2) }} {{ $order->currency }}</td></tr>
            @if($order->tracking_number)
            <tr><th>Tracking Number</th><td>{{ $order->tracking_number }}</td></tr>
            @endif
        </table>

        <h3>Order Items</h3>
        <table>
            <tr><th>Product</th><th>Qty</th><th>Price</th></tr>
            @foreach($order->items as $item)
            <tr>
                <td>{{ $item->name }} ({{ $item->sku }})</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ number_format($item->subtotal, 2) }} {{ $order->currency }}</td>
            </tr>
            @endforeach
        </table>

        <p>Thank you for your order!</p>
    </div>
    <div class="footer">
        <p>© {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>
</body>
</html>
