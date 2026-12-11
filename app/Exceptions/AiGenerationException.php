<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A provider failure with a stable, safe-to-log code and HTTP status.
 *
 * Provider response bodies and request contents must never be included here.
 */
final class AiGenerationException extends RuntimeException
{
    private const SAFE_MESSAGES = [
        'invalid_request' => 'The AI generation request is invalid.',
        'provider_not_configured' => 'The AI provider is not configured.',
        'provider_auth_failed' => 'The AI provider rejected its credentials.',
        'provider_rate_limited' => 'The AI provider is temporarily rate limited.',
        'provider_timeout' => 'The AI provider request timed out.',
        'provider_unavailable' => 'The AI provider is temporarily unavailable.',
        'provider_invalid_response' => 'The AI provider returned an invalid response.',
        'gateway_unexpected' => 'AI generation is temporarily unavailable.',
    ];

    private const SAFE_STATUSES = [
        'invalid_request' => 422,
        'provider_not_configured' => 503,
        'provider_auth_failed' => 503,
        'provider_rate_limited' => 429,
        'provider_timeout' => 504,
        'provider_unavailable' => 502,
        'provider_invalid_response' => 502,
        'gateway_unexpected' => 502,
    ];

    public readonly string $errorCode;

    public readonly int $httpStatus;

    public function __construct(string $errorCode)
    {
        if (!isset(self::SAFE_MESSAGES[$errorCode])) {
            $errorCode = 'gateway_unexpected';
        }

        $this->errorCode = $errorCode;
        $this->httpStatus = self::SAFE_STATUSES[$errorCode];

        parent::__construct(self::SAFE_MESSAGES[$errorCode], $this->httpStatus);
    }
}
