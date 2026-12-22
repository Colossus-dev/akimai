from contextlib import asynccontextmanager

from fastapi import FastAPI

from .routers import classify, embed, ocr, risk
from .services.classifier import MODEL_VERSION as CLS_VERSION
from .services.classifier import get_classifier
from .services.embeddings import get_backend
from .services.risk import MODEL_VERSION as RISK_VERSION


@asynccontextmanager
async def lifespan(_: FastAPI):
    get_classifier()  # обучаем baseline заранее, чтобы первый запрос не ждал
    get_backend()
    yield


app = FastAPI(title="AkimAI ML Service", version="0.1.0", lifespan=lifespan, docs_url="/docs")

for r in (ocr.router, classify.router, embed.router, risk.router):
    app.include_router(r)


@app.get("/health", tags=["system"])
def health() -> dict:
    return {
        "status": "ok",
        "models": {"classifier": CLS_VERSION, "embeddings": get_backend().name, "risk": RISK_VERSION},
    }
