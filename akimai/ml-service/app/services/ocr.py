"""Извлечение текста из PDF, DOCX, XLSX и изображений (kaz+rus+eng)."""
import io
from dataclasses import dataclass, field

from ..config import get_settings
from .textutil import detect_language, normalize

IMAGE_EXT = {"png", "jpg", "jpeg", "tif", "tiff", "webp", "bmp"}


@dataclass
class OcrResult:
    text: str
    pages: int
    method: str
    language: str
    warnings: list[str] = field(default_factory=list)


class UnsupportedFile(ValueError):
    pass


def _ocr_image(img) -> str:
    import pytesseract
    from PIL import ImageOps

    img = ImageOps.exif_transpose(img).convert("L")
    return pytesseract.image_to_string(img, lang=get_settings().ocr_languages, config="--psm 6")


def _pdf(data: bytes) -> OcrResult:
    from pypdf import PdfReader

    s = get_settings()
    reader = PdfReader(io.BytesIO(data))
    total = len(reader.pages)
    pages = [(p.extract_text() or "") for p in reader.pages[: s.ocr_max_pages]]
    text = "\n\n".join(pages)
    warnings: list[str] = []
    if total > s.ocr_max_pages:
        warnings.append(f"Обработаны первые {s.ocr_max_pages} из {total} страниц")

    if len(text.strip()) >= 40 * max(1, len(pages)) * 0.5:  # есть текстовый слой
        return OcrResult(normalize(text), total, "pdf-text", detect_language(text), warnings)

    from pdf2image import convert_from_bytes

    images = convert_from_bytes(data, dpi=200, first_page=1, last_page=min(total, s.ocr_max_pages))
    text = "\n\n".join(_ocr_image(im) for im in images)
    if len(text.strip()) < 20:
        warnings.append("Текст почти не распознан — проверьте качество скана")
    return OcrResult(normalize(text), total, "pdf-ocr", detect_language(text), warnings)


def _docx(data: bytes) -> OcrResult:
    import docx

    d = docx.Document(io.BytesIO(data))
    parts = [p.text for p in d.paragraphs if p.text.strip()]
    for t in d.tables:
        for row in t.rows:
            parts.append(" | ".join(c.text.strip() for c in row.cells))
    text = "\n".join(parts)
    return OcrResult(normalize(text), 1, "docx", detect_language(text))


def _xlsx(data: bytes) -> OcrResult:
    from openpyxl import load_workbook

    wb = load_workbook(io.BytesIO(data), read_only=True, data_only=True)
    lines: list[str] = []
    for ws in wb.worksheets[:5]:
        lines.append(f"## {ws.title}")
        for i, row in enumerate(ws.iter_rows(values_only=True)):
            if i >= 2000:
                break
            cells = [str(c) for c in row if c is not None]
            if cells:
                lines.append(" | ".join(cells))
    text = "\n".join(lines)
    return OcrResult(normalize(text), len(wb.worksheets), "xlsx", detect_language(text))


def _image(data: bytes) -> OcrResult:
    from PIL import Image

    text = _ocr_image(Image.open(io.BytesIO(data)))
    warnings = ["Текст почти не распознан — проверьте качество скана"] if len(text.strip()) < 20 else []
    return OcrResult(normalize(text), 1, "image-ocr", detect_language(text), warnings)


def extract_text(data: bytes, filename: str) -> OcrResult:
    ext = filename.rsplit(".", 1)[-1].lower() if "." in filename else ""
    if ext == "pdf" or data[:5] == b"%PDF-":
        return _pdf(data)
    if ext == "docx":
        return _docx(data)
    if ext in ("xlsx", "xlsm"):
        return _xlsx(data)
    if ext in IMAGE_EXT:
        return _image(data)
    raise UnsupportedFile(f"Формат .{ext or '?'} не поддерживается")
