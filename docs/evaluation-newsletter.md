# Newsletter replies: accuracy check

Run on 2026-12-06 with `scripts/newsletter-eval.py` against the n8n flow *Newsletter replies* in test mode
(nobody unsubscribed, nothing sent). 46 replies from Yasmine's exported inbox, sorted by: rules: 46.

All replies in this export ask to be removed ("Unsubscribe please", "Graag uitschrijven", "STOP", "How do I unsubscribe?? There is no link."),
so every one should be sorted as **unsubscribe**.

**Result: 46 of 46 sorted as unsubscribe (100 %).** Marked as complaint (Yasmine gets a heads-up): 1.

| Sorted as | Replies |
|---|---|
| unsubscribe (rules) | 46 |

Limits: this export has no out-of-office mails or real questions, so it only shows that unsubscribes are found, not that
other mails are left alone. Those two cases are covered by hand tests (an out-of-office reply is ignored, a question about
a discount code is forwarded to Yasmine). Unsubscribing automatically is a deliberate choice: wrongly removing someone
costs little and they can sign up again; missing an unsubscribe breaks the GDPR and annoys people.
