<?php

declare(strict_types=1);

namespace Ominity\Api\Channel\Auth;

use Ominity\Api\Client\ApiException;

/**
 * A password sign-in of an account with MFA: `401 mfa_required` with an `mfa_token` and the account's methods.
 *
 * Send a code with {@see AuthEndpoint::sendMfaCode()} (sms, email) when the method needs one, then finish with
 * {@see AuthEndpoint::exchangeMfaCode()}. Route contract §10.1 of channel-api-clients.md.
 */
final class MfaRequiredException extends ApiException
{
    /**
     * @param list<mixed> $methods The account's MFA methods as the API lists them (names or objects).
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
        $sources = [$data, is_array($data['errors'] ?? null) ? $data['errors'] : []];
        $token = null;
        $methods = [];

        foreach ($sources as $source) {
            $token ??= self::firstString($source, ['mfa_token', 'mfaToken']);

            foreach (['methods', 'mfa_methods', 'mfaMethods'] as $key) {
                if ($methods === [] && isset($source[$key]) && is_array($source[$key])) {
                    $methods = array_values($source[$key]);
                }
            }
        }

        return new self($error, $token, $methods);
    }

    /**
     * The method names, e.g. `['totp', 'sms']`.
     *
     * @return list<string>
     */
    public function methodNames(): array
    {
        $names = [];

        foreach ($this->methods as $method) {
            if (is_string($method)) {
                $names[] = $method;
            } elseif (is_array($method)) {
                $name = $method['method'] ?? $method['type'] ?? $method['name'] ?? $method['id'] ?? null;
                if (is_string($name)) {
                    $names[] = $name;
                }
            }
        }

        return $names;
    }

    /**
     * @param array<mixed> $source
     * @param list<string> $keys
     */
    private static function firstString(array $source, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (isset($source[$key]) && is_string($source[$key]) && $source[$key] !== '') {
                return $source[$key];
            }
        }

        return null;
    }
}
