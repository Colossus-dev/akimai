"""Риск просрочки поручения. v0 — прозрачная логистическая формула с объяснением факторов.

Это осознанный первый шаг (см. раздел «Риски» ТЗ: мало данных → начинаем с правил). Когда накопится
история исполнения (≥ 1–2 тыс. закрытых поручений), заменить на обученную модель с теми же признаками.
"""
import math

MODEL_VERSION = "risk-rules-0.1.0"
BIAS = -1.8


def _sigmoid(z: float) -> float:
    return 1.0 / (1.0 + math.exp(-z))


def score(item: dict) -> dict:
    days_left = float(item["days_left"])
    urgency = max(0.0, min(1.5, (7.0 - days_left) / 7.0))
    contrib = {
        "Срок близок": 2.4 * urgency,
        "Приоритет поручения": 0.35 * int(item.get("priority", 1)),
        "Загрузка исполнителя": 0.11 * min(int(item.get("assignee_open", 0)), 15),
        "История просрочек исполнителя": 2.0 * float(item.get("assignee_overdue_rate", 0.0)),
        "Просрочки в отделе": 1.0 * float(item.get("dept_overdue_rate", 0.0)),
        "Уже в работе": -0.8 if item.get("in_progress") else 0.0,
        "Срок истёк": 3.0 if days_left < 0 else 0.0,
    }
    p = _sigmoid(BIAS + sum(contrib.values()))
    factors = [
        {"factor": k, "impact": round(v, 3)}
        for k, v in sorted(contrib.items(), key=lambda kv: abs(kv[1]), reverse=True)
        if abs(v) >= 0.05
    ][:3]
    return {"id": item["id"], "probability": round(p, 4), "factors": factors, "model_version": MODEL_VERSION}
