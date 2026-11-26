<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c1c1a; line-height: 1.5;">
    <p>Hello,</p>

    <p>This morning's check found {{ $subscriptions->count() }} {{ str('subscription')->plural($subscriptions->count()) }}
       that ended without a renewal. <strong>Nothing has been removed yet</strong>: the customers keep access until you decide.</p>

    <table cellpadding="6" style="border-collapse: collapse;">
        <tr style="text-align:left;"><th>Customer</th><th>Product</th><th>Ended on</th><th>Reason</th></tr>
        @foreach ($subscriptions as $subscription)
            <tr>
                <td>{{ $subscription->user->email }}</td>
                <td>{{ $subscription->product->name }}</td>
                <td>{{ $subscription->ends_on->format('j M Y') }}</td>
                <td>{{ $subscription->removalReasonLabel() }}</td>
            </tr>
        @endforeach
    </table>

    <p><a href="{{ route('admin.subscriptions.index') }}" style="background:#e8590c;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">Approve or keep</a></p>

    <p>Approve = the subscription ends and the customer gets a mail. Keep = {{ \App\Support\SubscriptionCheck::EXTRA_DAYS }} extra days.</p>

    <p>LoopCasts portal</p>
</body>
</html>
