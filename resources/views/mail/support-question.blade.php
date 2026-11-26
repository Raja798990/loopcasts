Question from the website (the support flow in n8n was not reachable, so it came straight here).

From: {{ $question['name'] ? $question['name'].' <'.$question['from'].'>' : $question['from'] }}
Sent: {{ $question['sent_at'] }}
Subject: {{ $question['subject'] }}

{{ $question['body'] }}
