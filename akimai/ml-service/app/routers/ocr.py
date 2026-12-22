from fastapi import APIRouter, Depends, File, HTTPException, UploadFile

from ..config import get_settings
from ..security import require_internal_token
from ..services.classifier import get_classifier
from ..services.extract import extract_fields
from ..services.ocr import UnsupportedFile, extract_text

router = APIRouter(prefix="/v1", tags=["analyze"], dependencies=[Depends(require_internal_token)])


@router.post("/analyze")
def analyze(file: UploadFile = File(...)) -> dict:
    """OCR + извлечение реквизитов + классификация одним вызовом (def → threadpool, не блокирует loop)."""
    limit = get_settings().max_upload_mb * 1024 * 1024
    data = file.file.read(limit + 1)
    if len(data) > limit:
        raise HTTPException(413, "Файл слишком большой")
    try:
        ocr = extract_text(data, file.filename or "")
    except UnsupportedFile as e:
        raise HTTPException(415, str(e)) from e
    except Exception as e:  # битый файл и т.п. — backend покажет ручной ввод
        raise HTTPException(422, f"Не удалось обработать файл: {e}") from e

    result = {
        "text": ocr.text,
        "pages": ocr.pages,
        "method": ocr.method,
        "language": ocr.language,
        "warnings": ocr.warnings,
        "fields": extract_fields(ocr.text) if ocr.text else {},
        "classification": get_classifier().classify(ocr.text) if len(ocr.text) >= 20 else None,
    }
    return result
