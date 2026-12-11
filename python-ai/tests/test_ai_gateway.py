import os
import unittest
from unittest.mock import AsyncMock, patch

import httpx
from fastapi import HTTPException, Response
from pydantic import ValidationError

import app as service_app
import run_local
from ai.laravel_client import GatewayError, generate_with_laravel
from ai.router import classify_question


TEST_ENV = {
    "NEMCHOW_LARAVEL_AI_URL": "http://127.0.0.1:8000/api/internal/ai/generate",
    "NEMCHOW_PYTHON_GATEWAY_KEY": "test-gateway-key",
    "NEMCHOW_PYTHON_API_KEY": "test-api-key",
}


class FakeAsyncClient:
    def __init__(self, response=None, exception=None, **_kwargs):
        self.response = response
        self.exception = exception
        self.request_headers = None
        self.request_payload = None

    async def __aenter__(self):
        return self

    async def __aexit__(self, *_args):
        return False

    async def post(self, _url, *, headers, json):
        self.request_headers = headers
        self.request_payload = json
        if self.exception:
            raise self.exception
        return self.response


def fake_response(status_code=200, payload=None, content=None, headers=None):
    response_headers = {"X-Request-ID": "b" * 32}
    response_headers.update(headers or {})
    if content is not None:
        return httpx.Response(status_code, content=content, headers=response_headers)
    return httpx.Response(status_code, json=payload or {}, headers=response_headers)


class LaravelClientTests(unittest.IsolatedAsyncioTestCase):
    async def test_missing_credentials_raises_typed_configuration_error(self):
        with patch.dict(os.environ, {}, clear=True):
            with self.assertRaises(GatewayError) as raised:
                await generate_with_laravel("hello")

        self.assertEqual(raised.exception.error_code, "gateway_not_configured")
        self.assertEqual(raised.exception.status_code, 503)
        self.assertNotIn("test-gateway-key", str(raised.exception))

    async def test_success_returns_answer_and_uses_correlation_id(self):
        client = FakeAsyncClient(response=fake_response(
            payload={"answer": "  hello back  ", "provider": "cloudflare"},
        ))

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch("ai.laravel_client.httpx.AsyncClient", return_value=client):
                result = await generate_with_laravel("hello")

        self.assertEqual(result["answer"], "hello back")
        self.assertEqual(result["provider"], "cloudflare")
        self.assertEqual(result["request_id"], "b" * 32)
        self.assertEqual(client.request_headers["X-NEMChow-Gateway-Key"], "test-gateway-key")
        self.assertRegex(client.request_headers["X-Request-ID"], r"^[a-f0-9]{32}$")

    async def test_gateway_statuses_map_to_sanitized_typed_errors(self):
        cases = [
            (401, {}, "gateway_auth_failed", 502),
            (422, {}, "gateway_request_rejected", 502),
            (429, {}, "gateway_rate_limited", 429),
            (503, {"error_code": "provider_not_configured"}, "provider_not_configured", 503),
            (504, {"error_code": "provider_timeout"}, "provider_timeout", 504),
            (500, {"error_code": "provider_unavailable", "message": "private provider body"}, "provider_unavailable", 502),
        ]

        for status, payload, code, expected_status in cases:
            with self.subTest(status=status):
                client = FakeAsyncClient(response=fake_response(status, payload))
                with patch.dict(os.environ, TEST_ENV, clear=True):
                    with patch("ai.laravel_client.httpx.AsyncClient", return_value=client):
                        with self.assertRaises(GatewayError) as raised:
                            await generate_with_laravel("private prompt")

                self.assertEqual(raised.exception.error_code, code)
                self.assertEqual(raised.exception.status_code, expected_status)
                self.assertNotIn("private provider body", str(raised.exception))
                self.assertNotIn("private prompt", str(raised.exception))

    async def test_timeout_and_network_errors_are_distinguished(self):
        cases = [
            (httpx.ReadTimeout("private timeout detail"), "provider_timeout", 504),
            (httpx.ConnectError("private connection detail"), "gateway_unavailable", 502),
        ]

        for exception, code, status in cases:
            with self.subTest(code=code):
                client = FakeAsyncClient(exception=exception)
                with patch.dict(os.environ, TEST_ENV, clear=True):
                    with patch("ai.laravel_client.httpx.AsyncClient", return_value=client):
                        with self.assertRaises(GatewayError) as raised:
                            await generate_with_laravel("private prompt")

                self.assertEqual(raised.exception.error_code, code)
                self.assertEqual(raised.exception.status_code, status)
                self.assertNotIn("private connection detail", str(raised.exception))

    async def test_malformed_json_and_empty_answer_are_rejected(self):
        cases = [
            (fake_response(content=b"{"), "malformed"),
            (fake_response(payload={"answer": "  "}), "empty"),
            (fake_response(payload=["not", "an object"]), "not-object"),
        ]

        for response, label in cases:
            with self.subTest(response=label):
                client = FakeAsyncClient(response=response)
                with patch.dict(os.environ, TEST_ENV, clear=True):
                    with patch("ai.laravel_client.httpx.AsyncClient", return_value=client):
                        with self.assertRaises(GatewayError) as raised:
                            await generate_with_laravel("hello")

                self.assertEqual(raised.exception.error_code, "provider_invalid_response")


    async def test_response_request_id_validation_uses_safe_fallback(self):
        fallback = "f" * 32
        cases = [
            ("A" * 32, "a" * 32, "uppercase"),
            (None, fallback, "missing"),
            ("not-a-valid-request-id", fallback, "malformed"),
            ("g" * 32, fallback, "non-hexadecimal"),
        ]

        for response_id, expected_id, label in cases:
            with self.subTest(response_id=label):
                response = fake_response(payload={
                    "answer": "Safe response",
                    "provider": "test",
                })

                if response_id is None:
                    response.headers.pop("X-Request-ID", None)
                else:
                    response.headers["X-Request-ID"] = response_id

                client = FakeAsyncClient(response=response)
                fixed_uuid = type("FixedUUID", (), {"hex": fallback})()

                with patch.dict(os.environ, TEST_ENV, clear=True):
                    with patch(
                        "ai.laravel_client.uuid.uuid4",
                        return_value=fixed_uuid,
                    ):
                        with patch(
                            "ai.laravel_client.httpx.AsyncClient",
                            return_value=client,
                        ):
                            result = await generate_with_laravel("hello")

                self.assertEqual(result["request_id"], expected_id)
                self.assertEqual(
                    client.request_headers["X-Request-ID"],
                    fallback,
                )

    async def test_http_gateway_errors_preserve_laravel_request_id(self):
        response_id = "c" * 32
        cases = [
            (429, {}, "gateway_rate_limited", 429),
            (
                500,
                {"error_code": "provider_unavailable"},
                "provider_unavailable",
                502,
            ),
            (
                503,
                {"error_code": "provider_not_configured"},
                "provider_not_configured",
                503,
            ),
        ]

        for status, payload, code, expected_status in cases:
            with self.subTest(status=status):
                client = FakeAsyncClient(
                    response=fake_response(
                        status,
                        payload,
                        headers={"X-Request-ID": response_id},
                    )
                )

                with patch.dict(os.environ, TEST_ENV, clear=True):
                    with patch(
                        "ai.laravel_client.httpx.AsyncClient",
                        return_value=client,
                    ):
                        with self.assertRaises(GatewayError) as raised:
                            await generate_with_laravel("private prompt")

                self.assertEqual(raised.exception.error_code, code)
                self.assertEqual(raised.exception.status_code, expected_status)
                self.assertEqual(raised.exception.request_id, response_id)
                self.assertNotIn("private prompt", str(raised.exception))

    async def test_timeout_and_network_errors_preserve_generated_request_id(self):
        fallback = "d" * 32
        cases = [
            (httpx.ReadTimeout("private timeout detail"), "provider_timeout", 504),
            (httpx.ConnectError("private connection detail"), "gateway_unavailable", 502),
        ]

        for exception, code, status in cases:
            with self.subTest(code=code):
                client = FakeAsyncClient(exception=exception)
                fixed_uuid = type("FixedUUID", (), {"hex": fallback})()

                with patch.dict(os.environ, TEST_ENV, clear=True):
                    with patch(
                        "ai.laravel_client.uuid.uuid4",
                        return_value=fixed_uuid,
                    ):
                        with patch(
                            "ai.laravel_client.httpx.AsyncClient",
                            return_value=client,
                        ):
                            with self.assertRaises(GatewayError) as raised:
                                await generate_with_laravel("private prompt")

                self.assertEqual(raised.exception.error_code, code)
                self.assertEqual(raised.exception.status_code, status)
                self.assertEqual(raised.exception.request_id, fallback)
                self.assertEqual(
                    client.request_headers["X-Request-ID"],
                    fallback,
                )
                self.assertNotIn("private", str(raised.exception).lower())

    async def test_http_error_response_is_sanitized_and_correlated(self):
        request_id = "e" * 32

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "classify_question", return_value={
                "category": "general",
                "knowledge_results": [],
                "requires_live_data": False,
                "requires_authentication": False,
            }):
                with patch.object(
                    service_app,
                    "generate_with_laravel",
                    new_callable=AsyncMock,
                    side_effect=GatewayError(
                        "provider_unavailable",
                        502,
                        request_id,
                    ),
                ):
                    transport = httpx.ASGITransport(app=service_app.app)

                    async with httpx.AsyncClient(
                        transport=transport,
                        base_url="http://test",
                    ) as client:
                        response = await client.post(
                            "/chat",
                            json={"message": "private question"},
                            headers={"X-API-Key": "test-api-key"},
                        )

        self.assertEqual(response.status_code, 502)
        self.assertEqual(response.headers.get("X-Request-ID"), request_id)
        self.assertIsInstance(response.json().get("detail"), str)
        self.assertNotIn("private question", response.text)
        self.assertNotIn("provider_unavailable", response.text)


class PythonServiceTests(unittest.IsolatedAsyncioTestCase):
    def test_local_launcher_binds_only_to_loopback_port_8002(self):
        self.assertEqual(run_local.HOST, "127.0.0.1")
        self.assertEqual(run_local.PORT, 8002)

    def test_api_key_authentication_rejects_missing_and_invalid_keys(self):
        with patch.dict(os.environ, {}, clear=True):
            with self.assertRaises(HTTPException) as missing:
                service_app.check_api_key(None)
        self.assertEqual(missing.exception.status_code, 503)

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with self.assertRaises(HTTPException) as invalid:
                service_app.check_api_key("wrong")
        self.assertEqual(invalid.exception.status_code, 401)

    async def test_health_reports_configuration_separately_from_reachability(self):
        with patch.dict(os.environ, TEST_ENV, clear=True):
            result = await service_app.health()

        self.assertTrue(result["laravel_gateway_configured"])
        self.assertEqual(result["laravel_gateway_reachability"], "not_checked")
        self.assertNotIn("laravel_integration", result)

        with patch.dict(os.environ, {}, clear=True):
            result = await service_app.health()
        self.assertFalse(result["laravel_gateway_configured"])

    async def test_live_menu_and_private_order_placeholders_do_not_call_laravel(self):
        messages = [
            "What food is available right now?",
            "Anong pagkain ang available?",
            "Unsay pagkaon available karon?",
            "Where is my order?",
            "Nasaan order ko?",
            "Asa na akong order?",
        ]

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "generate_with_laravel", new_callable=AsyncMock) as generate:
                for message in messages:
                    with self.subTest(message=message):
                        response = Response()
                        result = await service_app.chat(
                            service_app.ChatRequest(message=message),
                            x_api_key="test-api-key",
                            response=response,
                        )
                        self.assertFalse(result["ai_generated"])
                        self.assertTrue(result["requires_live_data"])
                        self.assertIsNone(result["request_id"])
                        self.assertNotIn("X-Request-ID", response.headers)
                generate.assert_not_awaited()

    async def test_general_and_faq_prompts_support_english_filipino_and_bisaya(self):
        messages = ["Explain the cart.", "Ipaliwanag ang cart.", "Unsaon paggamit sa cart?"]
        matches = [{"question": "Cart", "content": "Add items before checkout."}]

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "classify_question") as classify:
                with patch.object(service_app, "generate_with_laravel", new_callable=AsyncMock) as generate:
                    generate.return_value = {"answer": "Use your cart.", "provider": "cloudflare"}

                    for index, message in enumerate(messages):
                        category = "nemchow_faq" if index == 0 else "general"
                        classify.return_value = {
                            "category": category,
                            "knowledge_results": matches if category == "nemchow_faq" else [],
                            "requires_live_data": False,
                            "requires_authentication": False,
                        }
                        result = await service_app.chat(
                            service_app.ChatRequest(message=message),
                            x_api_key="test-api-key",
                        )
                        self.assertTrue(result["ai_generated"])
                        self.assertEqual(result["reply"], "Use your cart.")
                        prompt = generate.await_args_list[-1].args[0]
                        self.assertIn(message, prompt)
                        self.assertIn("Support English, Filipino, and Bisaya", prompt)
                        if category == "nemchow_faq":
                            self.assertIn("Add items before checkout.", prompt)

    async def test_prepared_generation_uses_prompt_without_classification(self):
        request_id = "f" * 32
        response = Response()
        prompt = "Prepared prompt from Laravel."

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "classify_question") as classify:
                with patch.object(
                    service_app,
                    "generate_with_laravel",
                    new_callable=AsyncMock,
                ) as generate:
                    generate.return_value = {
                        "answer": "Prepared answer.",
                        "provider": "cloudflare",
                        "request_id": request_id,
                    }

                    result = await service_app.generate_prepared(
                        service_app.PreparedGenerationRequest(prompt=prompt),
                        x_api_key="test-api-key",
                        response=response,
                    )

        self.assertEqual(result["answer"], "Prepared answer.")
        self.assertEqual(result["provider"], "cloudflare")
        self.assertEqual(result["request_id"], request_id)
        self.assertTrue(result["ai_generated"])
        generate.assert_awaited_once_with(prompt)
        classify.assert_not_called()
        self.assertEqual(response.headers["X-Request-ID"], request_id)

    async def test_prepared_generation_rejects_invalid_api_key(self):
        with patch.dict(os.environ, TEST_ENV, clear=True):
            with self.assertRaises(HTTPException) as raised:
                await service_app.generate_prepared(
                    service_app.PreparedGenerationRequest(prompt="hello"),
                    x_api_key="wrong",
                )

        self.assertEqual(raised.exception.status_code, 401)

    async def test_prepared_generation_gateway_failure_is_sanitized(self):
        error = GatewayError("provider_timeout", 504, "a" * 32)

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(
                service_app,
                "generate_with_laravel",
                new_callable=AsyncMock,
                side_effect=error,
            ):
                with self.assertRaises(HTTPException) as raised:
                    await service_app.generate_prepared(
                        service_app.PreparedGenerationRequest(prompt="private prompt"),
                        x_api_key="test-api-key",
                    )

        self.assertEqual(raised.exception.status_code, 504)
        self.assertEqual(
            raised.exception.detail,
            "AI generation timed out. Please try again.",
        )
        self.assertEqual(raised.exception.headers["X-Request-ID"], "a" * 32)
        self.assertNotIn("private prompt", str(raised.exception.detail))

    def test_prepared_generation_model_rejects_empty_and_oversized_prompts(self):
        for prompt in ("", "x" * 12001):
            with self.subTest(length=len(prompt)):
                with self.assertRaises(ValidationError):
                    service_app.PreparedGenerationRequest(prompt=prompt)


    async def test_chat_http_response_exposes_laravel_request_id_header(self):
        request_id = "e" * 32

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "classify_question", return_value={
                "category": "general",
                "knowledge_results": [],
                "requires_live_data": False,
                "requires_authentication": False,
            }):
                with patch.object(service_app, "generate_with_laravel", new_callable=AsyncMock) as generate:
                    generate.return_value = {
                        "answer": "HTTP test successful.",
                        "provider": "cloudflare",
                        "request_id": request_id,
                    }

                    transport = httpx.ASGITransport(app=service_app.app)
                    async with httpx.AsyncClient(transport=transport, base_url="http://test") as client:
                        response = await client.post(
                            "/chat",
                            headers={"X-API-Key": "test-api-key"},
                            json={"message": "Hello"},
                        )

        self.assertEqual(response.status_code, 200)
        self.assertEqual(response.json()["reply"], "HTTP test successful.")
        self.assertEqual(response.json()["provider"], "cloudflare")
        self.assertEqual(response.json()["request_id"], request_id)
        self.assertEqual(response.headers.get("X-Request-ID"), request_id)


    async def test_successful_chat_returns_laravel_request_id_header(self):
        request_id = "d" * 32
        response = Response()

        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "classify_question", return_value={
                "category": "general",
                "knowledge_results": [],
                "requires_live_data": False,
                "requires_authentication": False,
            }):
                with patch.object(service_app, "generate_with_laravel", new_callable=AsyncMock) as generate:
                    generate.return_value = {
                        "answer": "Hello from NEMChow AI.",
                        "provider": "cloudflare",
                        "request_id": request_id,
                    }

                    result = await service_app.chat(
                        service_app.ChatRequest(message="Hello"),
                        x_api_key="test-api-key",
                        response=response,
                    )

        self.assertEqual(result["reply"], "Hello from NEMChow AI.")
        self.assertEqual(result["provider"], "cloudflare")
        self.assertEqual(result["request_id"], request_id)
        self.assertEqual(response.headers["X-Request-ID"], request_id)


    async def test_gateway_failure_response_and_log_are_sanitized(self):
        error = GatewayError("provider_timeout", 504, "c" * 32)
        with patch.dict(os.environ, TEST_ENV, clear=True):
            with patch.object(service_app, "classify_question", return_value={
                "category": "general",
                "knowledge_results": [],
                "requires_live_data": False,
                "requires_authentication": False,
            }):
                with patch.object(service_app, "generate_with_laravel", new_callable=AsyncMock, side_effect=error):
                    with self.assertLogs("nemchow.ai", level="WARNING") as captured:
                        with self.assertRaises(HTTPException) as raised:
                            await service_app.chat(
                                service_app.ChatRequest(message="private question"),
                                x_api_key="test-api-key",
                            )

        self.assertEqual(raised.exception.status_code, 504)
        self.assertEqual(raised.exception.detail, "AI generation timed out. Please try again.")
        self.assertEqual(raised.exception.headers["X-Request-ID"], "c" * 32)
        self.assertIn("provider_timeout", captured.output[0])
        self.assertNotIn("private question", captured.output[0])

    def test_chat_model_rejects_empty_and_oversized_messages(self):
        for message in ("", "x" * 4001):
            with self.subTest(length=len(message)):
                with self.assertRaises(ValidationError):
                    service_app.ChatRequest(message=message)


class RouterTests(unittest.TestCase):
    def test_known_nemchow_faq_is_retrieved_from_local_knowledge(self):
        result = classify_question("Can I pay with GCash or Maya?")

        self.assertEqual(result["category"], "nemchow_faq")
        self.assertTrue(result["knowledge_results"])

    def test_english_filipino_bisaya_live_menu_and_private_order_intents(self):
        live_messages = [
            "What food is available now?",
            "Anong pagkain ang available?",
            "Unsay pagkaon available karon?",
            "Pila ang presyo sa ulam?",
        ]
        private_messages = [
            "Where is my order?",
            "Nasaan order ko?",
            "Asa na akong order?",
            "Unsay status sa akong order?",
        ]

        with patch("ai.router.search_knowledge", return_value=[]):
            for message in live_messages:
                with self.subTest(message=message):
                    self.assertEqual(classify_question(message)["category"], "live_menu")
            for message in private_messages:
                with self.subTest(message=message):
                    self.assertEqual(classify_question(message)["category"], "private_order")


if __name__ == "__main__":
    unittest.main()
