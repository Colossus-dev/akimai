import re

KK_LETTERS = set("әғқңөұүһіӘҒҚҢӨҰҮҺІ")
_WS = re.compile(r"[ \t\u00a0]+")
_NL = re.compile(r"\n{3,}")


def normalize(text: str) -> str:
    text = text.replace("\r", "\n").replace("\x00", "")
    text = _WS.sub(" ", text)
    return _NL.sub("\n\n", text).strip()


def detect_language(text: str) -> str:
    """Грубое определение kk / ru по специфическим буквам казахского алфавита."""
    letters = [c for c in text if c.isalpha()]
    if not letters:
        return "ru"
    kk = sum(1 for c in letters if c in KK_LETTERS)
    return "kk" if kk / len(letters) > 0.015 else "ru"
