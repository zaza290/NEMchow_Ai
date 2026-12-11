<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Exceptions\AiGenerationException;
use App\Services\LlmService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Throwable;

class InternalAiGenerationController extends Controller
{
    public function __construct(private LlmService $llm)
    {
    }

    public function generate(Request $request): JsonResponse
    {
        $requestId = $this->requestId($request);
        $expectedKey = (string) config("services.ai.python_gateway_key", "");
        $providedKey = (string) $request->header("X-NEMChow-Gateway-Key", "");

        if ($expectedKey === "") {
            return $this->errorResponse(
                $requestId,
                'gateway_not_configured',
                'AI generation is temporarily unavailable.',
                503
            );
        }

        if ($providedKey === "" || !hash_equals($expectedKey, $providedKey)) {
            return $this->errorResponse($requestId, 'unauthorized', 'Unauthorized.', 401);
        }

        $validator = Validator::make($request->all(), [
            "prompt" => "required|string|min:1|max:12000",
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(
                $requestId,
                'invalid_request',
                'Invalid generation request.',
                422,
                ['errors' => $validator->errors()]
            );
        }

        try {
            $answer = $this->llm->generateGeneral(
                $validator->validated()["prompt"]
            );

            return response()->json([
                "answer" => $answer,
                "provider" => $this->llm->provider(),
                "request_id" => $requestId,
            ])->header('X-Request-ID', $requestId);
        } catch (AiGenerationException $exception) {
            Log::log(
                $exception->httpStatus >= 500 ? 'error' : 'warning',
                'Internal AI generation failed.',
                [
                    'request_id' => $requestId,
                    'error_code' => $exception->errorCode,
                    'status' => $exception->httpStatus,
                    'exception_type' => $exception::class,
                ]
            );

            return $this->errorResponse(
                $requestId,
                $exception->errorCode,
                'AI generation is temporarily unavailable.',
                $exception->httpStatus
            );
        } catch (Throwable $exception) {
            Log::error('Internal AI generation failed.', [
                'request_id' => $requestId,
                'error_code' => 'gateway_unexpected',
                'status' => 502,
                'exception_type' => $exception::class,
            ]);

            return $this->errorResponse(
                $requestId,
                'gateway_unexpected',
                'AI generation is temporarily unavailable.',
                502
            );
        }
    }

    private function requestId(Request $request): string
    {
        $provided = (string) $request->header('X-Request-ID', '');

        return preg_match('/\A[a-f0-9]{32}\z/i', $provided) === 1
            ? strtolower($provided)
            : bin2hex(random_bytes(16));
    }

    private function errorResponse(
        string $requestId,
        string $errorCode,
        string $message,
        int $status,
        array $extra = []
    ): JsonResponse {
        return response()->json(array_merge([
            'message' => $message,
            'error_code' => $errorCode,
            'request_id' => $requestId,
        ], $extra), $status)->header('X-Request-ID', $requestId);
    }
}
