<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order Confirmation — {{ $order->order_number }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #0f172a; line-height: 1.5; max-width: 640px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #1e3a5f; margin-bottom: 4px;">{{ $storeName }}</h2>
    <p style="margin-top: 0; color: #64748b;">Order Confirmation &mdash; {{ $order->order_number }}</p>

    <p>Hi {{ $order->customer->name }},</p>
    <p>Thank you for your purchase! Here is a summary of your order placed on {{ $order->created_at?->format('d M Y, h:i A') }} at {{ $order->counter_name }}.</p>

    <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse: collapse; border: 1px solid #e2e8f0; margin-top: 16px;">
        <thead>
            <tr style="background: #f8fafc;">
                <th align="left" style="border-bottom: 1px solid #e2e8f0;">Product</th>
                <th align="right" style="border-bottom: 1px solid #e2e8f0;">Qty</th>
                <th align="right" style="border-bottom: 1px solid #e2e8f0;">Price</th>
                <th align="right" style="border-bottom: 1px solid #e2e8f0;">Tax</th>
                <th align="right" style="border-bottom: 1px solid #e2e8f0;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td style="border-bottom: 1px solid #e2e8f0;">{{ $item->product_name }} ({{ $item->product_code }})</td>
                    <td align="right" style="border-bottom: 1px solid #e2e8f0;">{{ $item->quantity }}</td>
                    <td align="right" style="border-bottom: 1px solid #e2e8f0;">{{ $currency }}{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td align="right" style="border-bottom: 1px solid #e2e8f0;">{{ number_format((float) $item->tax_percentage, 2) }}%</td>
                    <td align="right" style="border-bottom: 1px solid #e2e8f0;">{{ $currency }}{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table width="100%" cellpadding="6" cellspacing="0" style="margin-top: 12px;">
        <tr>
            <td align="right">Subtotal:</td>
            <td align="right" width="120">{{ $currency }}{{ number_format((float) $order->subtotal, 2) }}</td>
        </tr>
        <tr>
            <td align="right">Tax:</td>
            <td align="right">{{ $currency }}{{ number_format((float) $order->tax_total, 2) }}</td>
        </tr>
        <tr>
            <td align="right"><strong>Grand Total:</strong></td>
            <td align="right"><strong>{{ $currency }}{{ number_format((float) $order->grand_total, 2) }}</strong></td>
        </tr>
    </table>

    <p style="margin-top: 24px; color: #64748b; font-size: 13px;">
        Regards,<br>{{ $storeName }} Team
    </p>
</body>
</html>
