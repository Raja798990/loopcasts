<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c1c1a; line-height: 1.5;">
    <p>Hello{{ $subscription->user->name ? ' '.$subscription->user->name : '' }},</p>

    <p>Your {{ strtolower($subscription->product->name) }} ended on {{ $subscription->ends_on->format('j F Y') }}
       and has now been closed. Thank you for learning with us.</p>

    <p>Your account, your invoices and any course you bought on its own stay available.
       You can come back at any time:</p>

    <p><a href="{{ route('pricing') }}" style="background:#e8590c;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">See the subscriptions</a></p>

    <p>Greetings,<br>The LoopCasts team</p>
</body>
</html>
