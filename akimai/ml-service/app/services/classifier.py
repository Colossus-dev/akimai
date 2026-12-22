"""Классификация документов: тип, отдел (top-3) и тематические теги.

Baseline: TF-IDF по символьным n-граммам + логистическая регрессия на стартовой выборке
(app/data/seed_training.jsonl). Символьные n-граммы устойчивы к склонениям русского и
казахского языков. Модель работает в рекомендательном режиме: итог подтверждает сотрудник.
Переобучение: положить выгрузку подтверждённых классификаций в тот же формат и вызвать train().
"""
import json
import re
from functools import lru_cache
from pathlib import Path

from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.pipeline import Pipeline

MODEL_VERSION = "tfidf-lr-0.1.0"
DATA_PATH = Path(__file__).resolve().parent.parent / "data" / "seed_training.jsonl"

DOC_TYPE_LABELS = {
    "citizen_appeal": "Обращение гражданина",
    "official_request": "Запрос",
    "instruction": "Поручение вышестоящего органа",
    "order": "Приказ / постановление",
    "report": "Отчёт / информация",
    "letter": "Письмо",
}

# Тематические теги — правила (риск «мало данных»: начинаем с правил, затем модель).
TOPIC_RULES = {
    "Дороги и благоустройство": r"дорог|асфальт|яма|ямы|тротуар|благоустро|шұңқыр",
    "ЖКХ и отопление": r"отоплен|теплоснабж|водоснабж|горяч\w+ вод|канализац|мусор|освещен|жарықтандыр",
    "Социальная поддержка": r"пособи|социальн\w+ помощ|многодетн|инвалид|жәрдемақы|көпбалалы",
    "Занятость": r"трудоустро|безработ|занятост|вакан|жұмыссыз",
    "Образование": r"школ|детск\w+ сад|учител|учебн|дошкольн|мектеп|балабақша",
    "Земельные вопросы": r"земельн|земл[яеи]|участк|межеван|кадастр|аренд\w+ земел|жер учаске",
    "Строительство": r"строительств|разрешени\w+ на строит|генеральн\w+ план|архитектур|градостро|құрылыс",
    "Бюджет и экономика": r"бюджет|освоени|экономик|доход|субсиди",
    "Предпринимательство и АПК": r"предпринимат|грант|фермер|сельхоз|апк|агропромышл|посевн|кәсіпкер",
    "Культура и язык": r"культур|библиотек|язык|наурыз|концерт|спорт|мәдениет|тіл",
    "Правовые вопросы": r"суд\w*|иск\w*|прокуратур|правов\w+ заключ|нормативн\w+ правов|заң",
    "Кадры": r"приём на работу|приказ о|увольнени|отпуск|аттестац|кадров|штатн|қызметкер",
}

URGENT = re.compile(r"срочно|незамедлительно|немедленно|в\s+кратчайш|шұғыл|дереу", re.I)
HIGH = re.compile(r"контрол|в\s+течение\s+[1-3]\s+(рабоч|календар)?\w*\s*дн|прокуратур|аварийн|жалоб", re.I)


def _pipeline(C: float = 12.0) -> Pipeline:
    return Pipeline([
        ("tfidf", TfidfVectorizer(analyzer="char_wb", ngram_range=(2, 5), sublinear_tf=True,
                                  lowercase=True, min_df=1)),
        ("clf", LogisticRegression(C=C, max_iter=2000)),
    ])


def _load_rows(path: Path = DATA_PATH) -> list[dict]:
    with path.open(encoding="utf-8") as f:
        return [json.loads(line) for line in f if line.strip()]


class DocumentClassifier:
    def __init__(self) -> None:
        self.dept_model: Pipeline | None = None
        self.type_model: Pipeline | None = None

    def train(self, rows: list[dict]) -> None:
        dept_rows = [r for r in rows if r["department"] != "chancellery"]
        self.dept_model = _pipeline().fit([r["text"] for r in dept_rows], [r["department"] for r in dept_rows])
        self.type_model = _pipeline().fit([r["text"] for r in rows], [r["doc_type"] for r in rows])

    @staticmethod
    def _top(model: Pipeline, text: str, k: int) -> list[tuple[str, float]]:
        proba = model.predict_proba([text])[0]
        pairs = sorted(zip(model.classes_, proba), key=lambda p: p[1], reverse=True)[:k]
        return [(str(c), round(float(p), 4)) for c, p in pairs]

    @staticmethod
    def topics(text: str, limit: int = 3) -> list[str]:
        low = text.lower()
        scored = [(len(re.findall(rx, low)), name) for name, rx in TOPIC_RULES.items()]
        return [n for s, n in sorted(scored, reverse=True) if s > 0][:limit]

    @staticmethod
    def priority(text: str) -> tuple[str, float]:
        if URGENT.search(text):
            return "urgent", 0.8
        if HIGH.search(text):
            return "high", 0.65
        return "normal", 0.5

    def classify(self, text: str) -> dict:
        text = text[:8000]
        depts = self._top(self.dept_model, text, 3)
        types = self._top(self.type_model, text, 3)
        topics = self.topics(text)
        prio, prio_conf = self.priority(text)
        return {
            "model_version": MODEL_VERSION,
            "department": [{"slug": s, "confidence": c} for s, c in depts],
            "doc_type": [{"value": s, "label": DOC_TYPE_LABELS.get(s, s), "confidence": c} for s, c in types],
            "topics": topics,
            "topic": topics[0] if topics else None,
            "priority": {"value": prio, "confidence": prio_conf},
        }


@lru_cache
def get_classifier() -> DocumentClassifier:
    clf = DocumentClassifier()
    clf.train(_load_rows())
    return clf
