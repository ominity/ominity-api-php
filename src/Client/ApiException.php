<?php

declare(strict_types=1);

namespace Ominity\Api\Client;

/**
 * Every error of the Channel and Admin API, and every failure to reach them ({@see ConnectionException}).
 *
 * API errors are HAL problem documents (`application/hal+json`):
 * `{"status": 422, "code": "validation_failed", "title": "…", "detail": "…", "errors": {...},
 *   "_links": {"documentation": {"href": "https://docs.ominity.com/…"}}}`.
 * OAuth answers of `POST auth/token` (`{"error": "invalid_grant", "error_description": "…"}`) are read the same way:
 * `error` becomes the code, `error_description` the detail.
 */
class ApiException extends \RuntimeException
{
    /**
     * @param int $status The HTTP status; 0 when no response was received.
     * @param string|null $errorCode The stable machine-readable code, e.g. `channel.url_not_allowed`.
     * @param array<mixed> $errors Field errors of a 422 (`field => [messages]`) or the problems of a 400.
     * @param int|null $retryAfter Seconds to wait before retrying (`Retry-After`), on 429 and 503.
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $errorCode = null,
        public readonly ?string $title = null,
        public readonly ?string $detail = null,
        public readonly array $errors = [],
        public readonly ?string $documentationUrl = null,
        public readonly ?string $executionId = null,
        public readonly ?int $retryAfter = null,
        public readonly ?Response $response = null,
        public readonly ?string $requestMethod = null,
        public readonly ?string $requestUrl = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function fromResponse(Response $response, ?string $method = null, ?string $url = null): self
    {
        $error = self::describe($response);

        return new self(
            self::formatMessage($error, $response->status),
            status: $response->status,
            errorCode: $error['code'],
            title: $error['title'],
            detail: $error['detail'],
            errors: $error['errors'],
            documentationUrl: $error['documentationUrl'],
            executionId: $error['executionId'],
            retryAfter: RateLimit::retryAfter($response->header('retry-after')),
            response: $response,
            requestMethod: $method,
            requestUrl: $url,
        );
    }

    /**
     * The parts of an error answer, read from a HAL problem, an OAuth error or a plain Laravel error.
     *
     * @return array{code: string|null, title: string|null, detail: string|null, errors: array<mixed>, documentationUrl: string|null, executionId: string|null}
     */
    public static function describe(Response $response): array
    {
        $data = $response->data ?? [];

        $code = self::string($data['code'] ?? null) ?? self::string($data['error'] ?? null);
        $title = self::string($data['title'] ?? null) ?? self::reasonPhrase($response->status);
        $detail = self::string($data['detail'] ?? null)
            ?? self::string($data['error_description'] ?? null)
            ?? self::string($data['message'] ?? null);

        $documentation = null;
        if (isset($data['_links']['documentation']['href']) && is_string($data['_links']['documentation']['href'])) {
            $documentation = $data['_links']['documentation']['href'];
        }

        return [
            'code' => $code,
            'title' => $title,
            'detail' => $detail,
            'errors' => isset($data['errors']) && is_array($data['errors']) ? $data['errors'] : [],
            'documentationUrl' => $documentation,
            'executionId' => $response->header('x-execution-id')
                ?? self::string($data['executionId'] ?? null)
                ?? self::string($data['execution_id'] ?? null),
        ];
    }

    /**
     * The messages per field of a validation error (422): `['email' => ['The email field is required.']]`.
     *
     * @return array<string, list<string>>
     */
    public function fieldErrors(): array
    {
        if (array_is_list($this->errors)) {
            return [];
        }

        $fields = [];
        foreach ($this->errors as $field => $messages) {
            $list = [];
            foreach (is_array($messages) ? $messages : [$messages] as $message) {
                if (is_scalar($message)) {
                    $list[] = (string) $message;
                }
            }
            $fields[(string) $field] = $list;
        }

        return $fields;
    }

    /**
     * The first field with an error, if any.
     */
    public function field(): ?string
    {
        $fields = array_keys($this->fieldErrors());

        return $fields[0] ?? null;
    }

    public function isValidationError(): bool
    {
        return $this->status === 422;
    }

    public function isUnauthorized(): bool
    {
        return $this->status === 401;
    }

    public function isForbidden(): bool
    {
        return $this->status === 403;
    }

    public function isNotFound(): bool
    {
        return $this->status === 404;
    }

    public function isConflict(): bool
    {
        return $this->status === 409;
    }

    public function isRateLimited(): bool
    {
        return $this->status === 429;
    }

    public function isServerError(): bool
    {
        return $this->status >= 500;
    }

    /**
     * @param array{code: string|null, title: string|null, detail: string|null, errors: array<mixed>, documentationUrl: string|null, executionId: string|null} $error
     */
    private static function formatMessage(array $error, int $status): string
    {
        $message = "{$status} {$error['title']}";

        if ($error['detail'] !== null && $error['detail'] !== $error['title']) {
            $message .= ": {$error['detail']}";
        }

        if ($error['code'] !== null) {
            $message .= " [{$error['code']}]";
        }

        if ($error['errors'] !== [] && ! array_is_list($error['errors'])) {
            $parts = [];
            foreach ($error['errors'] as $field => $messages) {
                $first = is_array($messages) ? reset($messages) : $messages;
                $parts[] = $field . ': ' . (is_scalar($first) ? (string) $first : 'invalid');
            }
            $message .= ' (' . implode('; ', $parts) . ')';
        }

        if ($error['executionId'] !== null) {
            $message .= " Execution: {$error['executionId']}.";
        }

        if ($error['documentationUrl'] !== null) {
            $message .= " Documentation: {$error['documentationUrl']}";
        }

        return $message;
    }

    private static function string(mixed $value): ?string
    {
        if (is_string($value) && trim($value) !== '') {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return null;
    }

    private static function reasonPhrase(int $status): string
    {
        return match ($status) {
            400 => 'Bad Request',
            401 => 'Unauthorized',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            409 => 'Conflict',
            410 => 'Gone',
            412 => 'Precondition Failed',
            415 => 'Unsupported Media Type',
            422 => 'Unprocessable Entity',
            423 => 'Locked',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
            default => 'HTTP Error',
        };
    }
}
