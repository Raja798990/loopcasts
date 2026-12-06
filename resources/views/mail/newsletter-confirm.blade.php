<!DOCTYPE html>
<html lang="en">
<body style="font-family: Arial, sans-serif; color: #1c1c1a; line-height: 1.5;">
    <p>Hello{{ $subscriber->first_name ? ' '.$subscriber->first_name : '' }},</p>

    <p>Somebody (hopefully you) signed up for LoopCasts weekly with this address. Click to confirm:</p>

    <p><a href="{{ $subscriber->confirmUrl() }}" style="background:#e8590c;color:#fff;padding:10px 16px;border-radius:6px;text-decoration:none;">Yes, send me the newsletter</a></p>

    <p>Not you? Then ignore this mail: without a click you will not receive anything.</p>

    <p>Greetings,<br>Yasmine and the LoopCasts team</p>
</body>
</html>
