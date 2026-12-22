from fastapi import APIRouter, Depends

from ..schemas import RiskBatchIn
from ..security import require_internal_token
from ..services.risk import MODEL_VERSION, score

router = APIRouter(prefix="/v1/risk", tags=["risk"], dependencies=[Depends(require_internal_token)])


@router.post("/batch")
def risk_batch(body: RiskBatchIn) -> dict:
    return {"model_version": MODEL_VERSION, "results": [score(i.model_dump()) for i in body.items]}
