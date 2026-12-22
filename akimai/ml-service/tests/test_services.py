from datetime import date

import numpy as np

from app.services.classifier import get_classifier
from app.services.embeddings import HashingBackend
from app.services.extract import extract_fields
from app.services.risk import score
from app.services.textutil import detect_language


def test_department_routing():
    clf = get_classifier()
    cases = {
        "Прошу отремонтировать дорогу и заменить уличные фонари на нашей улице": "housing",
        "Просим представить информацию о готовности школ к новому учебному году": "education",
        "Прошу предоставить земельный участок для строительства дома и оформить межевание": "land",
        "Приказ о приёме на работу и предоставлении отпуска сотруднику": "hr",
    }
    for text, expected in cases.items():
        top = clf.classify(text)["department"]
        assert top[0]["slug"] == expected, (text, top)
        assert len(top) == 3 and top[0]["confidence"] >= top[1]["confidence"]


def test_kazakh_text_is_routed():
    res = get_classifier().classify("Мектепке қабылдау және балабақшаға орын беру туралы өтінемін")
    assert res["department"][0]["slug"] == "education"


def test_priority_rules():
    assert get_classifier().classify("Срочно ответить на запрос")["priority"]["value"] == "urgent"


def test_extract_fields():
    text = (
        "Департамент образования\nисх. № 15-07/245 от 12 октября 2026 года\n"
        "Тема: О готовности школ к учебному году\nПросим ответить до 25.10.2026"
    )
    f = extract_fields(text, today=date(2026, 10, 1))
    assert f["number"]["value"].startswith("15-07/245")
    assert f["doc_date"]["value"] == "2026-10-12"
    assert f["deadline"]["value"] == "2026-10-25"
    assert "готовности школ" in f["subject"]["value"]
    assert "Департамент" in f["sender"]["value"]


def test_deadline_in_working_days():
    f = extract_fields("Ответ предоставить в течение 5 рабочих дней", today=date(2026, 10, 5))  # понедельник
    assert f["deadline"]["value"] == "2026-10-12"


def test_embeddings_shape_and_similarity():
    be = HashingBackend(384)
    v = be.embed(["ремонт дороги на улице Абая", "ремонт дорог в районе", "бюджет и субсидии"], "passage")
    assert v.shape == (3, 384)
    assert np.allclose(np.linalg.norm(v, axis=1), 1.0, atol=1e-4)
    assert float(v[0] @ v[1]) > float(v[0] @ v[2])  # однокоренные ближе, чем разные темы
    assert be.embed([""], "query").any()  # нулевой вектор не допускается


def test_risk_monotonic():
    base = dict(id=1, priority=1, assignee_open=3, assignee_overdue_rate=0.1, dept_overdue_rate=0.1)
    far = score({**base, "days_left": 20})["probability"]
    near = score({**base, "days_left": 1})["probability"]
    late = score({**base, "days_left": -2})["probability"]
    assert far < near < late


def test_language_detection():
    assert detect_language("Көшедегі жарықтандыру жұмыс істемейді") == "kk"
    assert detect_language("Прошу отремонтировать дорогу") == "ru"
