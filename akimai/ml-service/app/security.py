import hmac

from fastapi import Header, HTTPException, status

from .config import get_settings


def require_internal_token(x_internal_token: str = Header(default="")) -> None:
    """ML-сервис доступен только backend'у: проверяем общий секрет."""
    expected = get_settings().ml_internal_token
    if not expected:  # режим разработки/тестов
        return
    if not hmac.compare_digest(x_internal_token, expected):
        raise HTTPException(status.HTTP_401_UNAUTHORIZED, "invalid internal token")
