import os
import uuid
import re

import httpx


SAFE_ERROR_STATUSES = {
    "gateway_not_configured": 503,
    "gateway_unexpected": 502,
    "invalid_request": 502,
    "provider_not_configured": 503,
    "provider_auth_failed": 503,
    "provider_rate_limited": 429,
    "provider_timeout": 504,
    "provider_unavailable": 502,
    "provider_invalid_response": 502,
}


class GatewayError(Exception):
    """Sanitized failure from the internal Laravel generation gateway."""

    def __init__(self, error_code: str, status_code: int, request_id: str):
        self.error_code = error_code
        self.status_code = status_code
        self.request_id = request_id
        super().__init__(f"Laravel AI gateway failure ({error_code}).")


def _safe_request_id(value: str | None, fallback: str) -> str:
    if isinstance(value, str) and re.fullmatch(r"[a-fA-F0-9]{32}", value):
        return value.lower()
    return fallback


def _error_from_response(response: httpx.Response, request_id: str) -> GatewayError:
    response_id = _safe_request_id(
        response.headers.get("X-Request-ID"),
        request_id,
    )
    error_code = "gateway_unavailable"

    try:
        payload = response.json()
    except ValueError:
        payload = None

    if isinstance(payload, dict):
        candidate = payload.get("error_code")
        if candidate in SAFE_ERROR_STATUSES:
            error_code = candidate

    if response.status_code == 401:
        error_code, status_code = "gateway_auth_failed", 502
    elif response.status_code == 422:
        error_code, status_code = "gateway_request_rejected", 502
    elif response.status_code == 429:
        if error_code not in SAFE_ERROR_STATUSES:
            error_code = "gateway_rate_limited"
        status_code = 429
    elif response.status_code == 504:
        error_code, status_code = "provider_timeout", 504
    elif response.status_code == 503:
        if error_code not in {"gateway_not_configured", "provider_not_configured", "provider_auth_failed"}:
            error_code = "gateway_unavailable"
        status_code = 503
    elif response.status_code >= 500:
        if error_code in SAFE_ERROR_STATUSES:
            status_code = SAFE_ERROR_STATUSES[error_code]
        else:
            error_code, status_code = "gateway_unavailable", 502
    else:
        error_code, status_code = "gateway_request_rejected", 502

    return GatewayError(error_code, status_code, response_id)


async def generate_with_laravel(prompt: str) -> dict:
    request_id = uuid.uuid4().hex
    endpoint = os.getenv("NEMCHOW_LARAVEL_AI_URL")
    gateway_key = os.getenv("NEMCHOW_PYTHON_GATEWAY_KEY")

    if not endpoint or not gateway_key:
        raise GatewayError("gateway_not_configured", 503, request_id)

    headers = {
        "X-NEMChow-Gateway-Key": gateway_key,
        "X-Request-ID": request_id,
    }

    payload = {
        "prompt": prompt,
    }

    timeout = httpx.Timeout(28.0, connect=5.0)

    try:
        async with httpx.AsyncClient(timeout=timeout) as client:
            response = await client.post(
                endpoint,
                headers=headers,
                json=payload,
            )
    except httpx.TimeoutException:
        raise GatewayError("provider_timeout", 504, request_id) from None
    except httpx.RequestError:
        raise GatewayError("gateway_unavailable", 502, request_id) from None

    if response.status_code >= 400:
        raise _error_from_response(response, request_id)

    response_id = _safe_request_id(
        response.headers.get("X-Request-ID"),
        request_id,
    )

    try:
        data = response.json()
    except ValueError:
        raise GatewayError("provider_invalid_response", 502, response_id) from None

    if not isinstance(data, dict):
        raise GatewayError("provider_invalid_response", 502, response_id)

    answer = data.get("answer")
    provider = data.get("provider")

    if not isinstance(answer, str) or not answer.strip():
        raise GatewayError("provider_invalid_response", 502, response_id)

    return {
        "answer": answer.strip(),
        "provider": provider if isinstance(provider, str) else None,
        "request_id": response_id,
    }
