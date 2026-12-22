from fastapi import APIRouter, Depends

from ..schemas import TextIn
from ..security import require_internal_token
from ..services.classifier import get_classifier
from ..services.extract import extract_fields

router = APIRouter(prefix="/v1", tags=["classify"], dependencies=[Depends(require_internal_token)])


@router.post("/classify")
def classify(body: TextIn) -> dict:
    return get_classifier().classify(body.text)


@router.post("/extract")
def extract(body: TextIn) -> dict:
    return extract_fields(body.text)
