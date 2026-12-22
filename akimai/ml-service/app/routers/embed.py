from fastapi import APIRouter, Depends

from ..schemas import EmbedIn, EmbedOut
from ..security import require_internal_token
from ..services.embeddings import get_backend

router = APIRouter(prefix="/v1", tags=["embed"], dependencies=[Depends(require_internal_token)])


@router.post("/embed", response_model=EmbedOut)
def embed(body: EmbedIn) -> EmbedOut:
    backend = get_backend()
    vectors = backend.embed([t[:4000] for t in body.texts], body.kind)
    return EmbedOut(model=backend.name, dim=int(vectors.shape[1]), vectors=vectors.round(6).tolist())
