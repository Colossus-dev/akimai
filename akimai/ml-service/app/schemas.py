from typing import Literal, Optional

from pydantic import BaseModel, Field


class TextIn(BaseModel):
    text: str = Field(min_length=1, max_length=200_000)


class EmbedIn(BaseModel):
    texts: list[str] = Field(min_length=1, max_length=128)
    kind: Literal["query", "passage"] = "passage"


class EmbedOut(BaseModel):
    model: str
    dim: int
    vectors: list[list[float]]


class RiskItem(BaseModel):
    id: int
    days_left: float
    priority: int = Field(ge=0, le=3, default=1)
    in_progress: bool = False
    assignee_open: int = Field(ge=0, default=0)
    assignee_overdue_rate: float = Field(ge=0, le=1, default=0)
    dept_overdue_rate: float = Field(ge=0, le=1, default=0)


class RiskBatchIn(BaseModel):
    items: list[RiskItem] = Field(max_length=2000)


class FieldValue(BaseModel):
    value: Optional[str] = None
    confidence: float = 0.0
