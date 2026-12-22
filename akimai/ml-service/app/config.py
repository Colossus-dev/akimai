from functools import lru_cache

from pydantic_settings import BaseSettings


class Settings(BaseSettings):
    # Общий секрет между Laravel и ML-сервисом. Пустой — только для локальных тестов.
    ml_internal_token: str = ""
    # hashing — лёгкий baseline без загрузки моделей; e5 — multilingual-e5-small (384 dim, как и hashing)
    embedding_backend: str = "hashing"
    embedding_dim: int = 384
    ocr_languages: str = "kaz+rus+eng"
    ocr_max_pages: int = 30
    max_upload_mb: int = 30

    class Config:
        env_file = ".env"
        extra = "ignore"


@lru_cache
def get_settings() -> Settings:
    return Settings()
