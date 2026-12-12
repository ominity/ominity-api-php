<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Auth;

use Ominity\Api\Client\ApiException;

/**
 * A password sign-in of an account with MFA: `401` with `error: mfa_required`, an `mfa_token` (10 minutes) and the
 * account's `mfa_methods`, each `{method, hint}` (`authenticator`, `email`, `sms`, `recovery_code`; the hint is e.g.
 * `•••• 56` for sms).
 *
 * Send a code with {@see AuthEndpoint::sendMfaCode()} for `email` and `sms`, then finish with
 * {@see AuthEndpoint::exchangeMfaCode()}.
 */
final class MfaRequiredException extends ApiException
{
    /**
     * @param list<array{method: string, hint: string|null}> $methods The account's methods, as `mfa_methods` lists them.
     */
    public function __construct(
        ApiException $error,
        public readonly ?string $mfaToken,
        public readonly array $methods,
    ) {
        parent::__construct(
            $error->getMessage(),
            status: $error->status,
            errorCode: $error->errorCode,
            title: $error->title,
            detail: $error->detail,
            errors: $error->errors,
            documentationUrl: $error->documentationUrl,
            executionId: $error->executionId,
            retryAfter: $error->retryAfter,
            response: $error->response,
            requestMethod: $error->requestMethod,
            requestUrl: $error->requestUrl,
            previous: $error->getPrevious(),
        );
    }

    public static function matches(ApiException $error): bool
    {
        return $error->errorCode === 'mfa_required';
    }

    public static function fromApiException(ApiException $error): self
    {
        $data = $error->response->data ?? [];
        $token = $data['mfa_token'] ?? null;
        $methods = [];

        foreach (is_array($data['mfa_methods'] ?? null) ? $data['mfa_methods'] : [] as $method) {
            if (is_array($method) && isset($method['method']) && is_string($method['method'])) {
                $methods[] = ['method' => $method['method'], 'hint' => isset($method['hint']) && is_string($method['hint']) ? $method['hint'] : null];
            }
        }

        return new self($error, is_string($token) && $token !== '' ? $token : null, $methods);
    }

    /**
     * The method names, e.g. `['authenticator', 'sms', 'recovery_code']`.
     *
     * @return list<string>
     */
    public function methodNames(): array
    {
        return array_column($this->methods, 'method');
    }

    /**
     * The hint of a method (`•••• 56` for sms), or null.
     */
    public function hint(string $method): ?string
    {
        foreach ($this->methods as $candidate) {
            if ($candidate['method'] === $method) {
                return $candidate['hint'];
            }
        }

        return null;
    }
}
