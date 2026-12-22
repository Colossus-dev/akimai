"""Эмбеддинги для семантического поиска. Размерность фиксирована (384) — совпадает с pgvector-колонкой.

hashing — лёгкий baseline без загрузки моделей (символьные n-граммы → хэш → 384 dim).
          Хорошо ловит однокоренные слова и опечатки, но НЕ понимает синонимы.
e5      — intfloat/multilingual-e5-small: настоящий смысловой поиск ru/kk (нужен sentence-transformers).
Переключение: EMBEDDING_BACKEND=e5, затем `php artisan akimai:reindex --all`.
"""
from functools import lru_cache
from typing import Protocol

import numpy as np
from sklearn.feature_extraction.text import HashingVectorizer

from ..config import get_settings


class Backend(Protocol):
    name: str

    def embed(self, texts: list[str], kind: str) -> np.ndarray: ...


class HashingBackend:
    name = "hashing-char-384"

    def __init__(self, dim: int) -> None:
        self.dim = dim
        self.vec = HashingVectorizer(n_features=dim, analyzer="char_wb", ngram_range=(3, 5),
                                     alternate_sign=True, norm="l2", lowercase=True)

    def embed(self, texts: list[str], kind: str) -> np.ndarray:
        m = self.vec.transform(texts).toarray().astype(np.float32)
        zero = ~m.any(axis=1)
        m[zero, 0] = 1.0  # pgvector: косинус для нулевого вектора не определён
        return m


class E5Backend:
    name = "multilingual-e5-small"

    def __init__(self) -> None:
        from sentence_transformers import SentenceTransformer  # импорт по требованию

        self.model = SentenceTransformer("intfloat/multilingual-e5-small")

    def embed(self, texts: list[str], kind: str) -> np.ndarray:
        prefix = "query: " if kind == "query" else "passage: "
        out = self.model.encode([prefix + t for t in texts], normalize_embeddings=True, batch_size=32)
        return np.asarray(out, dtype=np.float32)


@lru_cache
def get_backend() -> Backend:
    s = get_settings()
    if s.embedding_backend == "e5":
        return E5Backend()
    return HashingBackend(s.embedding_dim)
