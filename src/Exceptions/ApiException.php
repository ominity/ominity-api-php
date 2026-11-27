<?php

namespace Ominity\Api\Exceptions;

use DateTime;

class ApiException extends \Exception
{
    /**
     * @var string
     */
    protected $field;

    /**
     * @var string
     */
    protected $plainMessage;

    /**
     * @var \Psr\Http\Message\RequestInterface|null
     */
    protected $request;

    /**
     * @var \Psr\Http\Message\ResponseInterface|null
     */
    protected $response;

    /**
     * ISO8601 representation of the moment this exception was thrown
     *
     * @var \DateTimeImmutable
     */
    protected $raisedAt;

    /**
     * @var array
     */
    protected $links = [];

    /**
     * The `errors` of the error response: a list of query problems on a 400
     * (`[{parameter, code, message, allowed, suggestion}]`), field => messages on a 422.
     *
     * @var array|null
     */
    protected $errors = null;

    /**
     * The machine-readable `code` of the error response, e.g. `order.not_cancellable`.
     *
     * @var string|null
     */
    protected $errorCode = null;

    /**
     * @param string $message
     * @param int $code
     * @param string|null $field
     * @param \Psr\Http\Message\RequestInterface|null $request
     * @param \Psr\Http\Message\ResponseInterface|null $response
     * @param \Throwable|null $previous
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public function __construct(
        $message = "",
        $code = 0,
        $field = null,
        $request = null,
        $response = null,
        $previous = null
    ) {
        $this->plainMessage = $message;

        $this->raisedAt = new \DateTimeImmutable();

        $formattedRaisedAt = $this->raisedAt->format(DateTime::ISO8601);
        $message = "[{$formattedRaisedAt}] " . $message;

        if (! empty($field)) {
            $this->field = (string)$field;
            $message .= ". Field: {$this->field}";
        }

        if (! empty($response)) {
            $this->response = $response;

            try {
                $object = static::parseResponseBody($this->response);

                foreach (static::extractLinks($object) as $key => $value) {
                    $this->links[$key] = $value;
                }

                $this->setErrorPayload($object);
            } catch (\Throwable $exception) {
                // Ignore response parsing failures while constructing the exception itself.
            }
        }

        if ($this->hasLink('documentation')) {
            $message .= ". Documentation: {$this->getDocumentationUrl()}";
        }

        $this->request = $request;
        if ($request) {
            $requestBody = $request->getBody()->__toString();

            if ($requestBody) {
                $message .= ". Request body: {$requestBody}";
            }
        }

        parent::__construct($message, $code, $previous);
    }

    /**
     * @param \Psr\Http\Message\ResponseInterface $response
     * @param \Psr\Http\Message\RequestInterface $request
     * @param \Throwable|null $previous
     * @return \Ominity\Api\Exceptions\ApiException
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    public static function createFromResponse($response, $request = null, $previous = null)
    {
        $object = static::parseResponseBody($response);
        $error = static::describeErrorPayload(
            $object,
            $response->getStatusCode(),
            method_exists($response, 'getReasonPhrase') ? $response->getReasonPhrase() : null
        );

        return new self(
            "Error executing API call ({$error['status']}: {$error['title']}): {$error['detail']}",
            $response->getStatusCode(),
            $error['field'],
            $request,
            $response,
            $previous
        );
    }

    /**
     * @param mixed $payload
     * @param int|null $fallbackStatus
     * @param string|null $fallbackTitle
     * @return array{status:string,title:string,detail:string,field:?string,documentation_url:?string}
     */
    public static function describeErrorPayload($payload, $fallbackStatus = null, $fallbackTitle = null)
    {
        $field = static::stringifyValue(static::readPayloadValue($payload, 'field'));
        $errors = static::readPayloadValue($payload, 'errors');

        if ($field === null) {
            $field = static::extractFirstErrorField($errors);
        }

        $status = static::stringifyValue(static::readPayloadValue($payload, 'status'));
        if ($status === null && $fallbackStatus !== null) {
            $status = (string) $fallbackStatus;
        }

        $title = static::stringifyValue(static::readPayloadValue($payload, 'title'));
        if ($title === null) {
            $title = static::stringifyValue(static::readPayloadValue($payload, 'error'));
        }
        if ($title === null) {
            $title = static::stringifyValue($fallbackTitle) ?: 'API Error';
        }

        $primaryDetail = static::stringifyValue(static::readPayloadValue($payload, 'detail'))
            ?: static::extractNestedErrorMessage(static::readPayloadValue($payload, 'error'))
            ?: static::stringifyValue(static::readPayloadValue($payload, 'error_description'))
            ?: static::stringifyValue(static::readPayloadValue($payload, 'message'));

        $errorsSummary = static::summarizeValidationErrors($errors);
        if ($primaryDetail !== null && $errorsSummary !== null && strpos($primaryDetail, $errorsSummary) === false) {
            $separator = preg_match('/[.!?]$/', $primaryDetail) ? ' ' : '. ';
            $detail = "{$primaryDetail}{$separator}Errors: {$errorsSummary}";
        } else {
            $detail = $primaryDetail ?: $errorsSummary;
        }

        if ($detail === null) {
            $detail = static::summarizePayload($payload) ?: 'No additional error details were provided by the API.';
        }

        return [
            'status' => $status ?: 'error',
            'title' => $title,
            'detail' => $detail,
            'field' => $field,
            'documentation_url' => static::extractDocumentationUrl($payload),
        ];
    }

    /**
     * @return string|null
     */
    public function getField()
    {
        return $this->field;
    }

    /**
     * The `errors` of the error response, as the API sent them (objects decoded to arrays).
     *
     * A 400 for invalid filter, sort, include or paging parameters lists every problem:
     * `[['parameter' => 'filter[colour]', 'code' => 'unknown_filter', 'message' => '…', 'allowed' => [...], 'suggestion' => 'color'], ...]`.
     * A 422 maps fields to messages: `['email' => ['The email field is required.']]`.
     *
     * @return array
     */
    public function getErrors()
    {
        return $this->errors ?? [];
    }

    /**
     * The problems with the query parameters of a 400 response, one entry per problem.
     *
     * @return array<int, array{parameter: string|null, code: string|null, message: string|null, allowed: array|null, suggestion: string|null}>
     */
    public function getQueryErrors()
    {
        if (! static::isErrorList($this->errors)) {
            return [];
        }

        $errors = [];
        foreach ($this->errors as $error) {
            $error = is_array($error) ? $error : [];
            $errors[] = [
                'parameter' => isset($error['parameter']) ? (string) $error['parameter'] : null,
                'code' => isset($error['code']) ? (string) $error['code'] : null,
                'message' => isset($error['message']) ? (string) $error['message'] : null,
                'allowed' => isset($error['allowed']) && is_array($error['allowed']) ? $error['allowed'] : null,
                'suggestion' => isset($error['suggestion']) ? (string) $error['suggestion'] : null,
            ];
        }

        return $errors;
    }

    /**
     * The machine-readable error code of the response, e.g. `order.not_cancellable`, when the API sent one.
     *
     * @return string|null
     */
    public function getErrorCode()
    {
        return $this->errorCode;
    }

    /**
     * Read `errors` and `code` from a decoded error response body.
     *
     * @param mixed $payload
     * @return $this
     */
    public function setErrorPayload($payload)
    {
        $errors = static::readPayloadValue($payload, 'errors');
        if (is_array($errors) || is_object($errors)) {
            $this->errors = json_decode(json_encode($errors), true);
        }

        $code = static::readPayloadValue($payload, 'code');
        if (is_string($code) && $code !== '') {
            $this->errorCode = $code;
        }

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDocumentationUrl()
    {
        return $this->getUrl('documentation');
    }

    /**
     * @return string|null
     */
    public function getDashboardUrl()
    {
        return $this->getUrl('dashboard');
    }

    /**
     * @return \Psr\Http\Message\ResponseInterface|null
     */
    public function getResponse()
    {
        return $this->response;
    }

    /**
     * @return bool
     */
    public function hasResponse()
    {
        return $this->response !== null;
    }

    /**
     * @param string $key
     * @return bool
     */
    public function hasLink($key)
    {
        return array_key_exists($key, $this->links);
    }

    /**
     * @param string $key
     * @return mixed|null
     */
    public function getLink($key)
    {
        if ($this->hasLink($key)) {
            return $this->links[$key];
        }

        return null;
    }

    /**
     * @param string $key
     * @return null
     */
    public function getUrl($key)
    {
        if ($this->hasLink($key)) {
            $link = $this->getLink($key);

            if (is_object($link) && isset($link->href)) {
                return $link->href;
            }

            if (is_array($link) && isset($link['href']) && is_scalar($link['href'])) {
                return (string) $link['href'];
            }
        }

        return null;
    }

    /**
     * @return \Psr\Http\Message\RequestInterface
     */
    public function getRequest()
    {
        return $this->request;
    }

    /**
     * Get the ISO8601 representation of the moment this exception was thrown
     *
     * @return \DateTimeImmutable
     */
    public function getRaisedAt()
    {
        return $this->raisedAt;
    }

    /**
     * @param \Psr\Http\Message\ResponseInterface $response
     * @return \stdClass
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    protected static function parseResponseBody($response)
    {
        $body = (string) $response->getBody();

        $object = @json_decode($body);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new self("Unable to decode API response: '{$body}'.");
        }

        return $object;
    }

    /**
     * @param mixed $payload
     * @param string $key
     * @return mixed|null
     */
    protected static function readPayloadValue($payload, $key)
    {
        if (is_object($payload) && isset($payload->{$key})) {
            return $payload->{$key};
        }

        if (is_array($payload) && array_key_exists($key, $payload)) {
            return $payload[$key];
        }

        return null;
    }

    /**
     * @param mixed $payload
     * @return array
     */
    protected static function extractLinks($payload)
    {
        $links = static::readPayloadValue($payload, '_links');

        if (is_object($links)) {
            return get_object_vars($links);
        }

        if (is_array($links)) {
            return $links;
        }

        return [];
    }

    /**
     * @param mixed $payload
     * @return string|null
     */
    protected static function extractDocumentationUrl($payload)
    {
        $links = static::extractLinks($payload);
        if (! array_key_exists('documentation', $links)) {
            return null;
        }

        $documentation = $links['documentation'];

        if (is_object($documentation) && isset($documentation->href) && is_scalar($documentation->href)) {
            return (string) $documentation->href;
        }

        if (is_array($documentation) && isset($documentation['href']) && is_scalar($documentation['href'])) {
            return (string) $documentation['href'];
        }

        return null;
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    protected static function stringifyValue($value)
    {
        if (is_string($value)) {
            $value = trim($value);

            return $value !== '' ? $value : null;
        }

        if (is_int($value) || is_float($value) || is_bool($value)) {
            return (string) $value;
        }

        return null;
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    protected static function extractNestedErrorMessage($value)
    {
        $message = static::stringifyValue($value);
        if ($message !== null) {
            return $message;
        }

        foreach (['message', 'detail', 'description'] as $key) {
            $message = static::stringifyValue(static::readPayloadValue($value, $key));
            if ($message !== null) {
                return $message;
            }
        }

        return null;
    }

    /**
     * @param mixed $errors
     * @return string|null
     */
    protected static function extractFirstErrorField($errors)
    {
        if (is_object($errors)) {
            $errors = get_object_vars($errors);
        }

        if (! is_array($errors)) {
            return null;
        }

        if (static::isErrorList($errors)) {
            foreach ($errors as $error) {
                $parameter = static::stringifyValue(static::readPayloadValue($error, 'parameter'));
                if ($parameter !== null) {
                    return $parameter;
                }
            }

            return null;
        }

        foreach ($errors as $field => $messages) {
            if (! empty(static::flattenErrorMessages($messages))) {
                return is_string($field) ? $field : (string) $field;
            }
        }

        return null;
    }

    /**
     * @param mixed $errors
     * @return string|null
     */
    protected static function summarizeValidationErrors($errors)
    {
        if (is_object($errors)) {
            $errors = get_object_vars($errors);
        }

        if (! is_array($errors)) {
            return null;
        }

        $segments = [];

        // A list of problems, as a 400 for invalid query parameters (or GraphQL) sends: [{parameter, message, ...}].
        if (static::isErrorList($errors)) {
            foreach (array_slice($errors, 0, 5) as $error) {
                $message = static::stringifyValue(static::readPayloadValue($error, 'message'));
                if ($message === null) {
                    continue;
                }

                $parameter = static::stringifyValue(static::readPayloadValue($error, 'parameter'));
                $segments[] = $parameter !== null ? "{$parameter}: {$message}" : $message;
            }

            return empty($segments) ? null : implode('; ', $segments);
        }

        foreach ($errors as $field => $messages) {
            $flattenedMessages = static::flattenErrorMessages($messages);
            if (empty($flattenedMessages)) {
                continue;
            }

            $message = implode(', ', array_slice($flattenedMessages, 0, 3));
            $field = is_string($field) ? $field : (string) $field;
            $segments[] = $field !== '' ? "{$field}: {$message}" : $message;

            if (count($segments) >= 5) {
                break;
            }
        }

        if (empty($segments)) {
            return null;
        }

        return implode('; ', $segments);
    }

    /**
     * Whether `errors` is a list of error objects ([{parameter, code, message, ...}]) rather than field => messages.
     *
     * @param mixed $errors
     * @return bool
     */
    protected static function isErrorList($errors)
    {
        if (! is_array($errors) || empty($errors) || array_keys($errors) !== range(0, count($errors) - 1)) {
            return false;
        }

        foreach ($errors as $error) {
            if (! is_array($error) && ! is_object($error)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param mixed $value
     * @return array<int,string>
     */
    protected static function flattenErrorMessages($value)
    {
        $message = static::stringifyValue($value);
        if ($message !== null) {
            return [$message];
        }

        if (is_object($value)) {
            $value = get_object_vars($value);
        }

        if (! is_array($value)) {
            return [];
        }

        $messages = [];
        foreach ($value as $child) {
            foreach (static::flattenErrorMessages($child) as $message) {
                $messages[] = $message;
            }
        }

        return $messages;
    }

    /**
     * @param mixed $payload
     * @return string|null
     */
    protected static function summarizePayload($payload)
    {
        $message = static::stringifyValue($payload);
        if ($message !== null) {
            return $message;
        }

        if (! is_array($payload) && ! is_object($payload)) {
            return null;
        }

        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (! is_string($json) || $json === '') {
            return null;
        }

        if (strlen($json) > 500) {
            return substr($json, 0, 497).'...';
        }

        return $json;
    }

    /**
     * Retrieve the plain exception message.
     *
     * @return string
     */
    public function getPlainMessage()
    {
        return $this->plainMessage;
    }
}
