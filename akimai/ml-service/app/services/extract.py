"""Извлечение реквизитов из текста (ru/kk): номер, дата, отправитель, тема, срок."""
import re
from datetime import date, timedelta

MONTHS = {
    "января": 1, "февраля": 2, "марта": 3, "апреля": 4, "мая": 5, "июня": 6, "июля": 7, "августа": 8,
    "сентября": 9, "октября": 10, "ноября": 11, "декабря": 12,
    "қаңтар": 1, "ақпан": 2, "наурыз": 3, "сәуір": 4, "мамыр": 5, "маусым": 6, "шілде": 7,
    "тамыз": 8, "қыркүйек": 9, "қазан": 10, "қараша": 11, "желтоқсан": 12,
}
_MONTH_RX = "|".join(sorted(MONTHS, key=len, reverse=True))

NUM_RX = re.compile(r"(?:исх\.?|вх\.?|№|N)\s*[:№]?\s*([A-Za-zА-Яа-яӘәҒғҚқҢңӨөҰұҮүҺһІі0-9][\w\-/.]{0,30})", re.I)
DATE_NUM_RX = re.compile(r"\b(\d{1,2})[./](\d{1,2})[./](\d{4})\b")
DATE_TXT_RX = re.compile(rf"[«\"]?(\d{{1,2}})[»\"]?\s+({_MONTH_RX})\s+(\d{{4}})", re.I)
DEADLINE_RX = re.compile(
    r"(?:до|не\s+позднее|в\s+срок\s+до|мерзімі)\s*[:\-]?\s*(\d{1,2})[./](\d{1,2})[./](\d{4})", re.I)
DEADLINE_DAYS_RX = re.compile(r"в\s+течение\s+(\d{1,3})\s*(рабочих|календарных)?\s*дн", re.I)
ORG_RX = re.compile(
    r"(министерство|департамент|управление|акимат|аким|прокуратура|комитет|агентство|тоо|ао|товарищество|"
    r"маслихат|кгу|гу|нао|полиция|суд|школа|гимназия|әкімдік|министрлігі|басқармасы)", re.I)
SUBJ_RX = re.compile(r"^\s*(?:тема|предмет|мазмұны)\s*[:\-]\s*(.+)$|^\s*(о|об|по вопросу)\s+(.{8,200})$", re.I | re.M)
FROM_RX = re.compile(r"^\s*(?:от|отправитель|кімнен)\s*[:\-]\s*(.+)$", re.I | re.M)
ADDRESSEE_RX = re.compile(r"^\s*((?:акиму|начальнику|директору|председателю|руководителю|министру|прокурору)\b.+)$", re.I | re.M)
FROM_PERSON_RX = re.compile(r"^\s*от\s+(?!кого\b)(.{5,200}?)[,.]?\s*$", re.I | re.M)
TO_RX = re.compile(r"^\s*(?:кому|адресат|кімге)\s*[:\-]\s*(.+)$", re.I | re.M)


def _mk(value: str | None, conf: float) -> dict:
    return {"value": value, "confidence": conf if value else 0.0}


def _safe_date(d: int, m: int, y: int) -> date | None:
    try:
        return date(y, m, d)
    except ValueError:
        return None


def _add_workdays(start: date, n: int) -> date:
    cur = start
    while n > 0:
        cur += timedelta(days=1)
        if cur.weekday() < 5:
            n -= 1
    return cur


def extract_fields(text: str, today: date | None = None) -> dict:
    today = today or date.today()
    head = text[:3000]

    num = NUM_RX.search(head)
    number = num.group(1).rstrip(".,;") if num else None

    doc_date = None
    m = DATE_TXT_RX.search(head)
    if m:
        doc_date = _safe_date(int(m.group(1)), MONTHS[m.group(2).lower()], int(m.group(3)))
    if not doc_date:
        m = DATE_NUM_RX.search(head)
        if m:
            doc_date = _safe_date(int(m.group(1)), int(m.group(2)), int(m.group(3)))

    deadline, deadline_conf = None, 0.0
    m = DEADLINE_RX.search(text)
    if m:
        deadline, deadline_conf = _safe_date(int(m.group(1)), int(m.group(2)), int(m.group(3))), 0.9
    else:
        m = DEADLINE_DAYS_RX.search(text)
        if m:
            n = int(m.group(1))
            base = doc_date or today
            kind = (m.group(2) or "").lower()
            deadline = base + timedelta(days=n) if kind.startswith("календ") else _add_workdays(base, n)
            deadline_conf = 0.7

    sender, sender_conf = None, 0.0
    m = FROM_RX.search(head)
    if m:
        sender, sender_conf = m.group(1).strip()[:300], 0.9
    else:
        m = FROM_PERSON_RX.search(head)
        if m:
            sender, sender_conf = m.group(1).strip(), 0.75
            nxt = head[m.end():].lstrip("\n").split("\n", 1)[0].strip()
            if nxt and nxt[0].isupper() and len(nxt) < 80 and not nxt.lower().startswith(("проживающ", "зарегистр")):
                sender = f"{sender} {nxt.rstrip(',.')}"   # ФИО перенесено на следующую строку
            sender = sender[:300]
        else:
            for line in head.splitlines()[:8]:
                if ADDRESSEE_RX.match(line) or TO_RX.match(line):
                    continue
                if ORG_RX.search(line) and 5 < len(line.strip()) < 200:
                    sender, sender_conf = line.strip(), 0.55
                    break

    recipient = None
    m = TO_RX.search(head) or ADDRESSEE_RX.search(head)
    if m:
        recipient = m.group(1).strip()[:300]

    subject, subject_conf = None, 0.0
    m = SUBJ_RX.search(text[:4000])
    if m:
        subject = (m.group(1) or f"{m.group(2)} {m.group(3)}").strip()
        tail = text[m.end():m.end() + 160].lstrip("\n").split("\n", 1)[0].strip()
        if tail and tail[0].islower() and len(subject) < 300:   # перенос строки внутри темы
            subject = f"{subject} {tail}"
        subject = subject[:500]
        subject_conf = 0.85 if m.group(1) else 0.6
    else:
        first = next((l.strip() for l in text.splitlines() if len(l.strip()) > 15), None)
        if first:
            subject, subject_conf = first[:200], 0.3

    return {
        "number": _mk(number, 0.8),
        "doc_date": _mk(doc_date.isoformat() if doc_date else None, 0.85),
        "sender": _mk(sender, sender_conf),
        "recipient": _mk(recipient, 0.8),
        "subject": _mk(subject, subject_conf),
        "deadline": _mk(deadline.isoformat() if deadline else None, deadline_conf),
    }
