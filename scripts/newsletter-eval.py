#!/usr/bin/env python3
"""
Accuracy check of the n8n "Newsletter replies" flow on Yasmine's exported inbox (46 replies).

Test mode (dry_run): the flow sorts each reply but unsubscribes nobody and sends nothing.
Every reply in this export is an unsubscribe request (that is why Tom exported this folder),
so the expected category is "unsubscribe" for all of them. Counts only in the report.

Usage:
  python3 scripts/newsletter-eval.py "<path to Mail exports>"
"""
import email
import json
import os
import sys
import urllib.request
from collections import Counter
from datetime import date
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
FOLDER = "yasmine-inbox (unsubscribe replies)"


def env(key):
    for line in (ROOT / ".env").read_text().splitlines():
        if line.startswith(key + "="):
            return line.split("=", 1)[1].strip().strip('"')
    return ""


def read(path):
    msg = email.message_from_file(open(path, encoding="utf-8", errors="replace"))
    part = msg.get_payload(0) if msg.is_multipart() else msg
    body = part.get_payload(decode=True).decode("utf-8", "replace")
    return email.utils.parseaddr(msg["From"])[1], msg["Subject"] or "", body


def main():
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    folder = Path(sys.argv[1]) / FOLDER
    token = env("N8N_WEBHOOK_TOKEN")
    got, complaints = Counter(), 0

    for name in sorted(os.listdir(folder)):
        sender, subject, body = read(folder / name)
        payload = json.dumps({"from": sender, "subject": subject, "body": body, "dry_run": True}).encode()
        request = urllib.request.Request("http://localhost:5678/webhook/newsletter-reply", data=payload, method="POST",
                                         headers={"Content-Type": "application/json", "X-LoopCasts-Token": token})
        answer = json.load(urllib.request.urlopen(request, timeout=90))
        got[(answer["category"], answer["source"])] += 1
        complaints += 1 if answer.get("complaint") else 0
        print(f"{name[:4]}  {answer['category']:<14} complaint={answer.get('complaint')}  ({answer['source']})")

    total = sum(got.values())
    correct = sum(n for (cat, _), n in got.items() if cat == "unsubscribe")
    sources = Counter()
    for (_, src), n in got.items():
        sources[src] += n
    report = f"""# Newsletter replies: accuracy check

Run on {date.today().isoformat()} with `scripts/newsletter-eval.py` against the n8n flow *Newsletter replies* in test mode
(nobody unsubscribed, nothing sent). {total} replies from Yasmine's exported inbox, sorted by: {', '.join(f'{k}: {v}' for k, v in sources.items())}.

All replies in this export ask to be removed ("Unsubscribe please", "Graag uitschrijven", "STOP", "How do I unsubscribe?? There is no link."),
so every one should be sorted as **unsubscribe**.

**Result: {correct} of {total} sorted as unsubscribe ({100 * correct / total:.0f} %).** Marked as complaint (Yasmine gets a heads-up): {complaints}.

| Sorted as | Replies |
|---|---|
""" + "\n".join(f"| {cat} ({src}) | {n} |" for (cat, src), n in sorted(got.items())) + """

Limits: this export has no out-of-office mails or real questions, so it only shows that unsubscribes are found, not that
other mails are left alone. Those two cases are covered by hand tests (an out-of-office reply is ignored, a question about
a discount code is forwarded to Yasmine). Unsubscribing automatically is a deliberate choice: wrongly removing someone
costs little and they can sign up again; missing an unsubscribe breaks the GDPR and annoys people.
"""
    (ROOT / "docs" / "evaluation-newsletter.md").write_text(report)
    print(f"\n{correct}/{total}. Written docs/evaluation-newsletter.md")


if __name__ == "__main__":
    main()
