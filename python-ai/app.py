import os
import secrets
import logging
from datetime import datetime, timezone

import httpx
from fastapi import FastAPI, Header, HTTPException, Response
from pydantic import BaseModel, Field

from ai.router import classify_question
from ai.laravel_client import GatewayError, generate_with_laravel


app = FastAPI(
    title="NEMChow AI Python Service",
    description="Independent AI service for the NEMChow platform",
    version="0.5.0",
)

logger = logging.getLogger("nemchow.ai")


class ChatRequest(BaseModel):
    message: str = Field(min_length=1, max_length=4000)


class PreparedGenerationRequest(BaseModel):
    prompt: str = Field(min_length=1, max_length=12000)


def check_api_key(x_api_key: str | None) -> None:
    configured_key = os.getenv("NEMCHOW_PYTHON_API_KEY")

    if not configured_key:
        raise HTTPException(
            status_code=503,
            detail="Chat service authentication is not configured.",
        )

    if not x_api_key or not secrets.compare_digest(
        x_api_key, configured_key
    ):
        raise HTTPException(
            status_code=401,
            detail="Invalid or missing API key.",
        )


@app.get("/")
async def home():
    return {
        "service": "NEMChow AI Python Service",
        "message": "Python AI service is running",
        "version": "0.5.0",
    }


@app.get("/health")
async def health():
    return {
        "status": "healthy",
        "service": "nemchow-python-ai",
        "timestamp": datetime.now(timezone.utc).isoformat(),
        "laravel_gateway_configured": bool(
            os.getenv("NEMCHOW_LARAVEL_AI_URL", "").strip()
            and os.getenv("NEMCHOW_PYTHON_GATEWAY_KEY", "").strip()
        ),
        "laravel_gateway_reachability": "not_checked",
        "ai_model_loaded": False,
        "question_router_available": True,
        "knowledge_search_available": True,
    }


@app.post("/generate-prepared")
async def generate_prepared(
    request: PreparedGenerationRequest,
    x_api_key: str | None = Header(default=None, alias="X-API-Key"),
    response: Response = None,
):
    check_api_key(x_api_key)

    prompt = request.prompt.strip()
    if not prompt:
        raise HTTPException(
            status_code=422,
            detail="Prompt cannot be empty.",
        )

    try:
        result = await generate_with_laravel(prompt)
        answer = result["answer"]
        provider = result.get("provider")
        request_id = result.get("request_id")

    except GatewayError as exc:
        logger.warning(
            "Prepared AI generation failed code=%s status=%d request_id=%s",
            exc.error_code,
            exc.status_code,
            exc.request_id,
        )
        raise HTTPException(
            status_code=exc.status_code,
            detail=_public_error_message(exc.status_code),
            headers={"X-Request-ID": exc.request_id},
        ) from None

    except httpx.TimeoutException:
        logger.warning("Prepared AI generation timed out.")
        raise HTTPException(
            status_code=504,
            detail=_public_error_message(504),
        ) from None

    except (RuntimeError, ValueError, OSError, httpx.RequestError) as exc:
        logger.error(
            "Prepared AI generation unexpected failure type=%s",
            type(exc).__name__,
        )
        raise HTTPException(
            status_code=502,
            detail=_public_error_message(502),
        ) from None

    except Exception as exc:
        logger.error(
            "Prepared AI generation unexpected failure type=%s",
            type(exc).__name__,
        )
        raise HTTPException(
            status_code=502,
            detail=_public_error_message(502),
        ) from None

    if response is not None and isinstance(request_id, str) and request_id:
        response.headers["X-Request-ID"] = request_id

    return {
        "status": "success",
        "answer": answer,
        "provider": provider,
        "request_id": request_id,
        "ai_generated": True,
    }


@app.post("/chat")
async def chat(
    request: ChatRequest,
    x_api_key: str | None = Header(default=None, alias="X-API-Key"),
    response: Response = None,
):
    check_api_key(x_api_key)

    message = request.message.strip()

    if not message:
        raise HTTPException(
            status_code=422,
            detail="Message cannot be empty.",
        )

    try:
        classification = classify_question(message)
    except (OSError, ValueError):
        raise HTTPException(
            status_code=503,
            detail="Question classification is temporarily unavailable.",
        ) from None

    category = classification["category"]
    matches = classification["knowledge_results"]
    request_id = None

    if category == "live_menu":
        reply = (
            "This question requires current menu and inventory information. "
            "Please check the live NEMChow menu. "
            "Live menu integration is not enabled in this Python service yet."
        )
        ai_generated = False
        provider = None

    elif category == "private_order":
        reply = (
            "This question requires access to your personal order information. "
            "Please use your signed-in NEMChow account to check your order status. "
            "Private order integration is not enabled in this Python service yet."
        )
        ai_generated = False
        provider = None

    else:
        knowledge_context = ""

        if category == "nemchow_faq" and matches:
            knowledge_context = "\n\n".join(
                (
                    f"Question: {item.get('question', '')}\n"
                    f"Information: {item.get('content', '')}"
                )
                for item in matches
            )[:7000]

        prompt = (
            "You are NEMChow AI, a helpful general-purpose AI assistant "
            "that also specializes in the NEMChow campus food ordering platform.\n"
            "Support English, Filipino, and Bisaya. Follow the language "
            "used by the user whenever possible.\n"
            "Answer clearly, naturally, and accurately.\n"
            "Never invent current menu availability, prices, stock levels, "
            "payment confirmations, order status, or private customer information.\n"
            "Only authorized live platform data can establish those facts.\n"
            "If the supplied reference information does not answer a NEMChow "
            "question, explain that you cannot verify the information.\n\n"
        )

        if knowledge_context:
            prompt += (
                "NEMChow reference information:\n"
                f"{knowledge_context}\n\n"
            )

        prompt += f"User question:\n{message}"

        try:
            result = await generate_with_laravel(prompt)
            reply = result["answer"]
            provider = result.get("provider")
            request_id = result.get("request_id")
            ai_generated = True

        except GatewayError as exc:
            logger.warning(
                "AI gateway failure code=%s status=%d request_id=%s",
                exc.error_code,
                exc.status_code,
                exc.request_id,
            )
            raise HTTPException(
                status_code=exc.status_code,
                detail=_public_error_message(exc.status_code),
                headers={"X-Request-ID": exc.request_id},
            ) from None

        except httpx.TimeoutException:
            logger.warning("AI gateway timeout without request metadata.")
            raise HTTPException(
                status_code=504,
                detail=_public_error_message(504),
            ) from None

        except (RuntimeError, ValueError, OSError, httpx.RequestError) as exc:
            logger.error("AI gateway unexpected failure type=%s", type(exc).__name__)
            raise HTTPException(
                status_code=502,
                detail=_public_error_message(502),
            ) from None

        except Exception as exc:
            logger.error("AI gateway unexpected failure type=%s", type(exc).__name__)
            raise HTTPException(
                status_code=502,
                detail=_public_error_message(502),
            ) from None

    if response is not None and isinstance(request_id, str) and request_id:
        response.headers["X-Request-ID"] = request_id

    return {
        "status": "success",
        "reply": reply,
        "category": category,
        "requires_live_data": classification["requires_live_data"],
        "requires_authentication": classification["requires_authentication"],
        "ai_generated": ai_generated,
        "local_model_loaded": False,
        "provider": provider,
        "request_id": request_id,
        "knowledge_found": bool(matches),
        "knowledge_results": matches,
        "received_characters": len(message),
    }


def _public_error_message(status_code: int) -> str:
    if status_code == 504:
        return "AI generation timed out. Please try again."
    if status_code == 429:
        return "AI generation is temporarily busy. Please try again shortly."
    return "AI generation is temporarily unavailable. Please try again."
