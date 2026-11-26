#!/usr/bin/env python3
"""
Writes the LoopCasts process diagrams to docs/bpmn/:
  *.bpmn  BPMN 2.0 with layout, opens in bpmn.io / Camunda Modeler
  *.svg   the same diagram as a picture, shown on GitHub and in the README

Usage: python3 scripts/bpmn-diagrams.py
Each process is a list of lanes, nodes (lane, row, column) and flows; positions follow from that.
"""
from pathlib import Path
from xml.sax.saxutils import escape

OUT = Path(__file__).resolve().parent.parent / "docs" / "bpmn"

COL_W, ROW_H, X0, LABEL_W = 165, 130, 70, 30
SIZE = {"task": (124, 72), "event": (36, 36), "gateway": (50, 50)}
KIND = {  # our type -> (bpmn element, size group)
    "start": ("startEvent", "event"), "timer": ("startEvent", "event"), "end": ("endEvent", "event"),
    "task": ("task", "task"), "manual": ("manualTask", "task"), "user": ("userTask", "task"),
    "service": ("serviceTask", "task"), "send": ("sendTask", "task"),
    "xor": ("exclusiveGateway", "gateway"), "and": ("parallelGateway", "gateway"),
}

PROCESSES = [
    {
        "file": "as-is-ordering", "name": "AS-IS: ordering a course (Excel and email)",
        "lanes": [("Customer", 1), ("Office (owner / support)", 1), ("Finance (Marieke)", 1)],
        "nodes": [
            ("s", "start", "Wants a course", 0, 0, 0),
            ("c1", "manual", "Mails to ask for access", 0, 0, 1),
            ("o1", "manual", "Reads mail, looks customer up in Excel", 1, 0, 2),
            ("o2", "manual", "Calculates VAT by hand", 1, 0, 3),
            ("o3", "manual", "Types invoice number, mails invoice", 1, 0, 4),
            ("c2", "manual", "Pays by bank transfer", 0, 0, 5),
            ("f1", "manual", "Checks bank account (weekly)", 2, 0, 6),
            ("g1", "xor", "Payment found?", 2, 0, 7),
            ("f2", "manual", "Updates register in Excel", 2, 0, 8),
            ("o4", "manual", "Creates login (on Friday)", 1, 0, 9),
            ("e", "end", "Access days later", 0, 0, 10),
        ],
        "flows": [
            ("s", "c1", ""), ("c1", "o1", ""), ("o1", "o2", ""), ("o2", "o3", ""), ("o3", "c2", "invoice"),
            ("c2", "f1", ""), ("f1", "g1", ""), ("g1", "f1", "no: next week"), ("g1", "f2", "yes"),
            ("f2", "o4", ""), ("o4", "e", "login by mail"),
        ],
    },
    {
        "file": "to-be-ordering", "name": "TO-BE: ordering a course (portal, Mollie, n8n)",
        "lanes": [("Customer", 1), ("LoopCasts portal (Laravel)", 1), ("Mollie", 1), ("n8n", 1), ("Finance (Marieke)", 1)],
        "nodes": [
            ("s", "start", "Wants a course", 0, 0, 0),
            ("c1", "user", "Chooses product, fills in country + VAT nr", 0, 0, 1),
            ("p1", "service", "Calculates VAT (VatCalculator)", 1, 0, 2),
            ("p2", "service", "Creates order + payment", 1, 0, 3),
            ("m1", "user", "Customer pays (Bancontact, iDEAL, card)", 2, 0, 4),
            ("p3", "service", "Asks Mollie for the real status", 1, 0, 5),
            ("g1", "xor", "Paid?", 1, 0, 6),
            ("e1", "end", "Payment failed: can try again", 0, 0, 7),
            ("p4", "service", "Invoice number (locked counter) + access", 1, 0, 8),
            ("g2", "and", "", 1, 0, 9),
            ("p5", "send", "Sends access mail", 1, 0, 10),
            ("e2", "end", "Watches the videos right away", 0, 0, 11),
            ("n1", "service", "Writes invoice register (CSV)", 3, 0, 10),
            ("n2", "send", "Mails finance", 3, 0, 11),
            ("e3", "end", "Marieke has the invoice", 4, 0, 12),
        ],
        "flows": [
            ("s", "c1", ""), ("c1", "p1", ""), ("p1", "p2", ""), ("p2", "m1", "checkout"), ("m1", "p3", "webhook"),
            ("p3", "g1", ""), ("g1", "e1", "no"), ("g1", "p4", "yes"), ("p4", "g2", ""),
            ("g2", "p5", ""), ("p5", "e2", ""), ("g2", "n1", "webhook + secret token"), ("n1", "n2", ""), ("n2", "e3", ""),
        ],
    },
    {
        "file": "to-be-subscription-check", "name": "TO-BE: daily subscription check (with staff approval)",
        "lanes": [("Customer", 1), ("LoopCasts portal (daily check)", 3), ("Staff", 1)],
        "nodes": [
            ("s", "timer", "Every morning 07:00", 1, 1, 0),
            ("p1", "service", "Checks all subscriptions", 1, 1, 1),
            ("g1", "xor", "Which case?", 1, 1, 2),
            ("p2", "send", "Sends reminder with renew link", 1, 0, 3),
            ("e1", "end", "Gets reminder, can renew", 0, 0, 4),
            ("p3", "service", "Renewed: closes old one quietly", 1, 1, 3),
            ("e2", "end", "Done", 1, 1, 4),
            ("p4", "service", "Marks 'waiting for approval' (access stays)", 1, 2, 3),
            ("p5", "send", "Mails staff", 1, 2, 4),
            ("u1", "user", "Approve or keep? (/admin/subscriptions)", 2, 0, 5),
            ("g2", "xor", "Approve?", 2, 0, 6),
            ("p6", "service", "Ends the subscription", 1, 2, 7),
            ("p7", "send", "Sends 'has ended' mail", 1, 2, 8),
            ("e3", "end", "Gets mail, can come back", 0, 0, 9),
            ("p8", "service", "Gives 14 extra days", 1, 1, 7),
            ("e4", "end", "Checked again later", 1, 1, 8),
        ],
        "flows": [
            ("s", "p1", ""), ("p1", "g1", ""),
            ("g1", "p2", "ends within 7 days"), ("p2", "e1", ""),
            ("g1", "p3", "ended, renewed"), ("p3", "e2", ""),
            ("g1", "p4", "ended, not renewed or payment failed"), ("p4", "p5", ""), ("p5", "u1", ""),
            ("u1", "g2", ""), ("g2", "p6", "yes"), ("p6", "p7", ""), ("p7", "e3", ""),
            ("g2", "p8", "no, keep"), ("p8", "e4", ""),
        ],
    },
    {
        "file": "to-be-support", "name": "TO-BE: support question (AI draft, a person approves)",
        "lanes": [("Customer", 1), ("LoopCasts portal (Laravel)", 1), ("n8n", 2), ("OpenAI", 1), ("Support (Lotte)", 2)],
        "nodes": [
            ("s", "start", "Has a question", 0, 0, 0),
            ("c1", "user", "Fills in the support form", 0, 0, 1),
            ("p1", "service", "Sends question to n8n (token)", 1, 0, 2),
            ("n1", "service", "Gets customer facts from the portal", 2, 0, 3),
            ("n2", "service", "Safety check (AI instructions, strange links)", 2, 0, 4),
            ("o1", "service", "Sorts + writes draft (JSON)", 3, 0, 5),
            ("n3", "service", "Checks the AI answer", 2, 0, 6),
            ("n4", "service", "Keyword rules (AI down)", 2, 1, 6),
            ("g1", "xor", "Draft?", 2, 0, 7),
            ("u1", "user", "Approve the draft?", 4, 0, 8),
            ("g2", "xor", "Approved?", 4, 0, 9),
            ("n5", "send", "Mails the answer", 2, 0, 10),
            ("e1", "end", "Gets an answer", 0, 0, 11),
            ("u2", "user", "Answers herself", 4, 1, 11),
            ("e2", "end", "Answered by a person", 4, 1, 12),
        ],
        "flows": [
            ("s", "c1", ""), ("c1", "p1", ""), ("p1", "n1", ""), ("n1", "n2", ""), ("n2", "o1", ""),
            ("o1", "n3", ""), ("o1", "n4", "error / no key"), ("n3", "g1", ""), ("n4", "g1", ""),
            ("g1", "u1", "yes"), ("g1", "u2", "no: refund, team seat, suspicious"),
            ("u1", "g2", ""), ("g2", "n5", "yes"), ("g2", "u2", "no"), ("n5", "e1", ""), ("u2", "e2", ""),
        ],
    },
]


def layout(proc):
    tops, y = [], 0
    for _, rows in proc["lanes"]:
        tops.append(y)
        y += rows * ROW_H
    height = y
    cols = max(n[5] for n in proc["nodes"]) + 1
    width = LABEL_W * 2 + X0 + cols * COL_W
    boxes = {}
    for nid, kind, name, lane, row, col in proc["nodes"]:
        w, h = SIZE[KIND[kind][1]]
        cx = LABEL_W * 2 + X0 + col * COL_W
        cy = tops[lane] + row * ROW_H + ROW_H / 2
        boxes[nid] = (cx - w / 2, cy - h / 2, w, h, lane, row, col)
    return tops, width, height, boxes


def route(a, b, boxes, tops):
    ax, ay, aw, ah, al, ar, ac = boxes[a]
    bx, by, bw, bh, bl, br, bc = boxes[b]
    acy, bcy = ay + ah / 2, by + bh / 2
    if bc <= ac:  # back to an earlier step: go over the top of the lane
        top = tops[al] + ar * ROW_H + 10
        return [(ax + aw / 2, ay), (ax + aw / 2, top), (bx + bw / 2, top), (bx + bw / 2, by)]
    if abs(acy - bcy) < 1:
        return [(ax + aw, acy), (bx, bcy)]
    if aw == 50:  # out of a gateway: leave from the top or bottom
        sx = ax + aw / 2
        sy = ay if bcy < acy else ay + ah
        return [(sx, sy), (sx, bcy), (bx, bcy)]
    mid = ax + aw + (bx - ax - aw) / 2
    return [(ax + aw, acy), (mid, acy), (mid, bcy), (bx, bcy)]


def wrap(text, width=17):
    words, lines, line = text.split(), [], ""
    for w in words:
        if line and len(line) + 1 + len(w) > width:
            lines.append(line)
            line = w
        else:
            line = f"{line} {w}".strip()
    if line:
        lines.append(line)
    return lines


def bpmn(proc):
    tops, width, height, boxes = layout(proc)
    pid, cid = f"Process_{proc['file'].replace('-', '_')}", "Collaboration_1"
    incoming = {n[0]: [] for n in proc["nodes"]}
    outgoing = {n[0]: [] for n in proc["nodes"]}
    flows = []
    for i, (a, b, label) in enumerate(proc["flows"], 1):
        fid = f"Flow_{i}"
        flows.append((fid, a, b, label))
        outgoing[a].append(fid)
        incoming[b].append(fid)

    x = []
    x.append('<?xml version="1.0" encoding="UTF-8"?>')
    x.append('<bpmn:definitions xmlns:bpmn="http://www.omg.org/spec/BPMN/20100524/MODEL" '
             'xmlns:bpmndi="http://www.omg.org/spec/BPMN/20100524/DI" xmlns:dc="http://www.omg.org/spec/DD/20100524/DC" '
             'xmlns:di="http://www.omg.org/spec/DD/20100524/DI" id="Definitions_1" targetNamespace="https://loopcasts.example/bpmn">')
    x.append(f'  <bpmn:collaboration id="{cid}"><bpmn:participant id="Participant_1" name="{escape(proc["name"])}" processRef="{pid}"/></bpmn:collaboration>')
    x.append(f'  <bpmn:process id="{pid}" isExecutable="false">')
    x.append('    <bpmn:laneSet id="LaneSet_1">')
    for li, (lname, _) in enumerate(proc["lanes"]):
        x.append(f'      <bpmn:lane id="Lane_{li}" name="{escape(lname)}">')
        for n in proc["nodes"]:
            if n[3] == li:
                x.append(f'        <bpmn:flowNodeRef>{n[0]}</bpmn:flowNodeRef>')
        x.append('      </bpmn:lane>')
    x.append('    </bpmn:laneSet>')
    for nid, kind, name, *_ in proc["nodes"]:
        tag = KIND[kind][0]
        inner = [f'<bpmn:incoming>{f}</bpmn:incoming>' for f in incoming[nid]]
        inner += [f'<bpmn:outgoing>{f}</bpmn:outgoing>' for f in outgoing[nid]]
        if kind == "timer":
            inner.append('<bpmn:timerEventDefinition id="Timer_1"><bpmn:timeCycle>0 7 * * *</bpmn:timeCycle></bpmn:timerEventDefinition>')
        x.append(f'    <bpmn:{tag} id="{nid}" name="{escape(name)}">{"".join(inner)}</bpmn:{tag}>')
    for fid, a, b, label in flows:
        x.append(f'    <bpmn:sequenceFlow id="{fid}" name="{escape(label)}" sourceRef="{a}" targetRef="{b}"/>')
    x.append('  </bpmn:process>')
    x.append('  <bpmndi:BPMNDiagram id="Diagram_1"><bpmndi:BPMNPlane id="Plane_1" bpmnElement="' + cid + '">')
    x.append(f'    <bpmndi:BPMNShape id="Participant_1_di" bpmnElement="Participant_1" isHorizontal="true"><dc:Bounds x="0" y="0" width="{width}" height="{height}"/></bpmndi:BPMNShape>')
    for li, (_, rows) in enumerate(proc["lanes"]):
        x.append(f'    <bpmndi:BPMNShape id="Lane_{li}_di" bpmnElement="Lane_{li}" isHorizontal="true"><dc:Bounds x="{LABEL_W}" y="{tops[li]}" width="{width - LABEL_W}" height="{rows * ROW_H}"/></bpmndi:BPMNShape>')
    for nid, kind, *_ in proc["nodes"]:
        bx, by, bw, bh, *_ = boxes[nid]
        marker = ' isMarkerVisible="true"' if kind == "xor" else ""
        label = ""
        if KIND[kind][1] != "task":
            label = f'<bpmndi:BPMNLabel><dc:Bounds x="{bx - 30}" y="{by + bh + 4}" width="{bw + 60}" height="27"/></bpmndi:BPMNLabel>'
        x.append(f'    <bpmndi:BPMNShape id="{nid}_di" bpmnElement="{nid}"{marker}><dc:Bounds x="{bx}" y="{by}" width="{bw}" height="{bh}"/>{label}</bpmndi:BPMNShape>')
    for fid, a, b, _ in flows:
        pts = "".join(f'<di:waypoint x="{px}" y="{py}"/>' for px, py in route(a, b, boxes, tops))
        x.append(f'    <bpmndi:BPMNEdge id="{fid}_di" bpmnElement="{fid}">{pts}</bpmndi:BPMNEdge>')
    x.append('  </bpmndi:BPMNPlane></bpmndi:BPMNDiagram>')
    x.append('</bpmn:definitions>')
    return "\n".join(x) + "\n"


def svg(proc):
    tops, width, height, boxes = layout(proc)
    pad = 20
    s = [f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{-pad} {-pad - 30} {width + 2 * pad} {height + 2 * pad + 30}" '
         f'width="{width + 2 * pad}" height="{height + 2 * pad + 30}" font-family="Arial, Helvetica, sans-serif" font-size="12">']
    s.append('<defs><marker id="arrow" viewBox="0 0 10 10" refX="10" refY="5" markerWidth="8" markerHeight="8" orient="auto-start-reverse">'
             '<path d="M0,0 L10,5 L0,10 z" fill="#333"/></marker></defs>')
    s.append('<rect x="-20" y="-50" width="100%" height="100%" fill="#fff"/>')
    s.append(f'<text x="0" y="-14" font-size="16" font-weight="bold" fill="#1c1c1a">{escape(proc["name"])}</text>')
    s.append(f'<rect x="0" y="0" width="{width}" height="{height}" fill="none" stroke="#333" stroke-width="1.5"/>')
    s.append(f'<line x1="{LABEL_W}" y1="0" x2="{LABEL_W}" y2="{height}" stroke="#333"/>')
    s.append(f'<text transform="translate({LABEL_W / 2 + 5},{height / 2}) rotate(-90)" text-anchor="middle" font-weight="bold">LoopCasts BV</text>')
    for li, (lname, rows) in enumerate(proc["lanes"]):
        top, h = tops[li], rows * ROW_H
        fill = "#fafaf7" if li % 2 == 0 else "#f1f0ea"
        s.append(f'<rect x="{LABEL_W}" y="{top}" width="{width - LABEL_W}" height="{h}" fill="{fill}" stroke="#333"/>')
        s.append(f'<line x1="{LABEL_W * 2}" y1="{top}" x2="{LABEL_W * 2}" y2="{top + h}" stroke="#333"/>')
        lines = wrap(lname, max(12, int(h / 7.5)))
        for k, line in enumerate(lines):
            off = (k - (len(lines) - 1) / 2) * 14
            s.append(f'<text transform="translate({LABEL_W * 1.5 + 4 + off},{top + h / 2}) rotate(-90)" text-anchor="middle">{escape(line)}</text>')
    for a, b, label in proc["flows"]:
        pts = route(a, b, boxes, tops)
        s.append('<polyline points="' + " ".join(f"{px},{py}" for px, py in pts) + '" fill="none" stroke="#333" stroke-width="1.3" marker-end="url(#arrow)"/>')
        if label:
            (x1, y1), (x2, y2) = pts[-2], pts[-1]
            lx, ly, anchor = (x1 + x2) / 2, min(y1, y2) - 6, "middle"
            if len(pts) == 4 and pts[1][1] == pts[2][1] and pts[0][0] == pts[1][0]:  # loop over the top
                lx, ly = (pts[1][0] + pts[2][0]) / 2, pts[1][1] - 3
            elif len(pts) == 4:  # step between lanes: label next to the vertical part
                lx, ly, anchor = pts[1][0] + 5, (pts[1][1] + pts[2][1]) / 2 + 4, "start"
            for k, line in enumerate(reversed(wrap(label, 15))):
                s.append(f'<text x="{lx}" y="{ly - k * 12}" text-anchor="{anchor}" font-size="10" fill="#7a4100">{escape(line)}</text>')
    for nid, kind, name, *_ in proc["nodes"]:
        bx, by, bw, bh, *_ = boxes[nid]
        cx, cy = bx + bw / 2, by + bh / 2
        group = KIND[kind][1]
        if group == "task":
            fill = "#fff4e6" if kind in ("service", "send") else "#ffffff"
            s.append(f'<rect x="{bx}" y="{by}" width="{bw}" height="{bh}" rx="10" fill="{fill}" stroke="#333" stroke-width="1.5"/>')
            icon = {"manual": "✋", "user": "👤", "service": "⚙", "send": "✉"}.get(kind, "")
            if icon:
                s.append(f'<text x="{bx + 5}" y="{by + 12}" font-size="9">{icon}</text>')
            lines = wrap(name, 16)
            for k, line in enumerate(lines):
                s.append(f'<text x="{cx}" y="{cy + 6 + (k - (len(lines) - 1) / 2) * 14}" text-anchor="middle">{escape(line)}</text>')
            continue
        if group == "event":
            stroke = 3.5 if kind == "end" else 1.5
            s.append(f'<circle cx="{cx}" cy="{cy}" r="18" fill="#fff" stroke="#333" stroke-width="{stroke}"/>')
            if kind == "timer":
                s.append(f'<circle cx="{cx}" cy="{cy}" r="13" fill="none" stroke="#333"/>')
                s.append(f'<path d="M{cx},{cy - 9} L{cx},{cy} L{cx + 6},{cy + 3}" fill="none" stroke="#333" stroke-width="1.5"/>')
        else:
            s.append(f'<path d="M{cx},{by} L{bx + bw},{cy} L{cx},{by + bh} L{bx},{cy} z" fill="#fff" stroke="#333" stroke-width="1.5"/>')
            if kind == "xor":
                s.append(f'<path d="M{cx - 9},{cy - 9} L{cx + 9},{cy + 9} M{cx + 9},{cy - 9} L{cx - 9},{cy + 9}" stroke="#333" stroke-width="3"/>')
            else:
                s.append(f'<path d="M{cx},{cy - 12} L{cx},{cy + 12} M{cx - 12},{cy} L{cx + 12},{cy}" stroke="#333" stroke-width="3"/>')
        for k, line in enumerate(wrap(name, 20)):
            s.append(f'<text x="{cx}" y="{by + bh + 15 + k * 13}" text-anchor="middle" font-size="11">{escape(line)}</text>')
    s.append('</svg>')
    return "\n".join(s) + "\n"


if __name__ == "__main__":
    OUT.mkdir(parents=True, exist_ok=True)
    for proc in PROCESSES:
        (OUT / f"{proc['file']}.bpmn").write_text(bpmn(proc), encoding="utf-8")
        (OUT / f"{proc['file']}.svg").write_text(svg(proc), encoding="utf-8")
        print("written:", f"docs/bpmn/{proc['file']}.bpmn + .svg")
