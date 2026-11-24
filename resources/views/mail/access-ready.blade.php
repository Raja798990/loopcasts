<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c1c1a; line-height: 1.5;">
    <p>Hello{{ $order->user->name ? ' '.$order->user->name : '' }},</p>

    <p>Thank you for your order. Your payment is confirmed and your access is ready now.</p>

    <table cellpadding="6" style="border-collapse: collapse;">
        <tr><td>Invoice number</td><td><strong>{{ $order->invoice_nr }}</strong></td></tr>
        <tr><td>Product</td><td>{{ $order->product->name }}{{ $order->course ? ': '.$order->course->title : '' }}</td></tr>
        <tr><td>Price excl. VAT</td><td>€ {{ number_format($order->price_excl_cents / 100, 2, ',', '.') }}</td></tr>
        <tr><td>VAT ({{ $order->vat_rate }}%)</td><td>€ {{ number_format($order->vat_cents / 100, 2, ',', '.') }}</td></tr>
        <tr><td>Total paid</td><td><strong>€ {{ number_format($order->total_cents / 100, 2, ',', '.') }}</strong></td></tr>
        @if ($order->vat_rule === 'reverse_charge')
            <tr><td colspan="2">VAT reverse charged ({{ $order->vat_number }})</td></tr>
        @endif
    </table>

    <p><a href="{{ route('members.index') }}" style="background:#e8590c;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">Go to my courses</a></p>

    <p>Log in with {{ $order->user->email }}.</p>

    <p>Greetings,<br>The LoopCasts team</p>
</body>
</html>
