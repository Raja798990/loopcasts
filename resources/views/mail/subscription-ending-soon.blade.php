<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c1c1a; line-height: 1.5;">
    <p>Hello{{ $subscription->user->name ? ' '.$subscription->user->name : '' }},</p>

    <p>Your {{ strtolower($subscription->product->name) }} ends on <strong>{{ $subscription->ends_on->format('j F Y') }}</strong>.
       After that date the course videos are no longer available.</p>

    <p>Want to keep learning? Renew in one minute:</p>

    <p><a href="{{ route('orders.create', $subscription->product) }}" style="background:#e8590c;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">Renew my subscription</a></p>

    <p>Not renewing? Then you don't have to do anything.</p>

    <p>Greetings,<br>The LoopCasts team</p>
</body>
</html>
