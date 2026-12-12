<?php

namespace Ominity\Api\HttpAdapter;

use Composer\CaBundle\CaBundle;
use Ominity\Api\Client\ConnectionException;
use Ominity\Api\Exceptions\ApiException;
use Ominity\Api\Exceptions\CurlConnectTimeoutException;
use Ominity\Api\OminityApiClient;

final class CurlHttpAdapter implements HttpAdapterInterface, ResponseAwareHttpAdapterInterface
{
    /**
     * Default response timeout (in seconds).
     */
    public const DEFAULT_TIMEOUT = 10;

    /**
     * Default connect timeout (in seconds).
     */
    public const DEFAULT_CONNECT_TIMEOUT = 2;

    /**
     * HTTP status code for an empty ok response.
     */
    public const HTTP_NO_CONTENT = 204;

    /**
     * The maximum number of retries
     */
    public const MAX_RETRIES = 5;

    /**
     * The amount of milliseconds the delay is being increased with on each retry.
     */
    public const DELAY_INCREASE_MS = 1000;

    /**
     * @param string $httpMethod
     * @param string $url
     * @param array $headers
     * @param string $httpBody
     * @return \stdClass|void|null
     * @throws \Ominity\Api\Exceptions\ApiException
     * @throws \Ominity\Api\Exceptions\CurlConnectTimeoutException
     */
    public function send($httpMethod, $url, $headers, $httpBody)
    {
        for ($i = 0; $i <= self::MAX_RETRIES; $i++) {
            usleep($i * self::DELAY_INCREASE_MS);

            try {
                return $this->attemptRequest($httpMethod, $url, $headers, $httpBody);
            } catch (CurlConnectTimeoutException $e) {
                // Nothing
            }
        }

        throw new CurlConnectTimeoutException(
            "Unable to connect to API. Maximum number of retries (". self::MAX_RETRIES .") reached."
        );
    }

    /**
     * @param string $httpMethod
     * @param string $url
     * @param array $headers
     * @param string $httpBody
     * @return \stdClass|void|null
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    protected function attemptRequest($httpMethod, $url, $headers, $httpBody)
    {
        $curl = curl_init($url);
        $headers["Content-Type"] = "application/json";

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $this->parseHeaders($headers));
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, self::DEFAULT_CONNECT_TIMEOUT);
        curl_setopt($curl, CURLOPT_TIMEOUT, self::DEFAULT_TIMEOUT);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_CAINFO, CaBundle::getBundledCaBundlePath());

        switch ($httpMethod) {
            case OminityApiClient::HTTP_POST:
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS,  $httpBody);

                break;
            case OminityApiClient::HTTP_GET:
                break;
            case OminityApiClient::HTTP_PATCH:
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'PATCH');
                curl_setopt($curl, CURLOPT_POSTFIELDS, $httpBody);

                break;
            case OminityApiClient::HTTP_DELETE:
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, 'DELETE');
                curl_setopt($curl, CURLOPT_POSTFIELDS,  $httpBody);

                break;
            default:
                throw new \InvalidArgumentException("Invalid http method: ". $httpMethod);
        }

        $startTime = microtime(true);
        $response = curl_exec($curl);
        $endTime = microtime(true);

        if ($response === false) {
            $executionTime = $endTime - $startTime;
            $curlErrorNumber = curl_errno($curl);
            $curlErrorMessage = "Curl error: " . curl_error($curl);

            if ($this->isConnectTimeoutError($curlErrorNumber, $executionTime)) {
                throw new CurlConnectTimeoutException("Unable to connect to API. " . $curlErrorMessage);
            }

            throw new ApiException($curlErrorMessage);
        }

        $statusCode = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $contentType = curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        curl_close($curl);

        return $this->handleResponse($response, $statusCode, $contentType, $httpBody);
    }

    /**
     * Send a request and return the whole response, whatever its status (for the 2.0 clients).
     *
     * Connection failures are retried like {@see send()}, with the same headers.
     *
     * @param array<string, string> $headers
     * @throws \Ominity\Api\Client\ConnectionException
     */
    public function sendRequest(string $httpMethod, string $url, array $headers, ?string $httpBody): HttpResponse
    {
        $lastError = null;

        for ($i = 0; $i <= self::MAX_RETRIES; $i++) {
            usleep($i * self::DELAY_INCREASE_MS * 1000);

            try {
                return $this->attemptRawRequest($httpMethod, $url, $headers, $httpBody);
            } catch (CurlConnectTimeoutException $e) {
                $lastError = $e;
            }
        }

        throw new ConnectionException(
            "Unable to connect to the Ominity API. Maximum number of retries (" . self::MAX_RETRIES . ") reached.",
            $lastError
        );
    }

    /**
     * @param array<string, string> $headers
     * @throws CurlConnectTimeoutException
     * @throws ConnectionException
     */
    private function attemptRawRequest(string $httpMethod, string $url, array $headers, ?string $httpBody): HttpResponse
    {
        $curl = curl_init($url);
        $responseHeaders = [];

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $this->parseHeaders($headers));
        curl_setopt($curl, CURLOPT_CONNECTTIMEOUT, self::DEFAULT_CONNECT_TIMEOUT);
        curl_setopt($curl, CURLOPT_TIMEOUT, self::DEFAULT_TIMEOUT);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($curl, CURLOPT_CAINFO, CaBundle::getBundledCaBundlePath());
        curl_setopt($curl, CURLOPT_HEADERFUNCTION, function ($curl, string $line) use (&$responseHeaders): int {
            $parts = explode(':', $line, 2);

            if (count($parts) === 2) {
                $name = strtolower(trim($parts[0]));
                $value = trim($parts[1]);
                $responseHeaders[$name] = isset($responseHeaders[$name]) ? $responseHeaders[$name] . ', ' . $value : $value;
            } elseif (stripos($line, 'HTTP/') === 0) {
                // A new status line (a redirect or 100 Continue): only the last response's headers count.
                $responseHeaders = [];
            }

            return strlen($line);
        });

        if ($httpMethod === 'GET') {
            curl_setopt($curl, CURLOPT_HTTPGET, true);
        } elseif ($httpMethod === 'POST') {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, $httpBody ?? '');
        } elseif (in_array($httpMethod, ['PUT', 'PATCH', 'DELETE'], true)) {
            curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $httpMethod);

            if ($httpBody !== null) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, $httpBody);
            }
        } else {
            throw new \InvalidArgumentException("Invalid http method: " . $httpMethod);
        }

        $startTime = microtime(true);
        $response = curl_exec($curl);
        $executionTime = microtime(true) - $startTime;

        if (! is_string($response)) {
            $curlErrorNumber = curl_errno($curl);
            $curlErrorMessage = "Curl error: " . curl_error($curl);

            if ($this->isConnectTimeoutError($curlErrorNumber, $executionTime)) {
                throw new CurlConnectTimeoutException("Unable to connect to API. " . $curlErrorMessage);
            }

            throw new ConnectionException($curlErrorMessage);
        }

        $statusCode = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);

        return new HttpResponse($statusCode, $responseHeaders, $response);
    }

    /**
     * The version number for the underlying http client, if available.
     * @example Guzzle/6.3
     *
     * @return string|null
     */
    public function versionString()
    {
        return 'Curl/*';
    }

    /**
     * Whether this http adapter provides a debugging mode. If debugging mode is enabled, the
     * request will be included in the ApiException.
     *
     * @return false
     */
    public function supportsDebugging()
    {
        return false;
    }

    /**
     * @param int $curlErrorNumber
     * @param string|float $executionTime
     * @return bool
     */
    protected function isConnectTimeoutError($curlErrorNumber, $executionTime)
    {
        $connectErrors = [
            \CURLE_COULDNT_RESOLVE_HOST => true,
            \CURLE_COULDNT_CONNECT => true,
            \CURLE_SSL_CONNECT_ERROR => true,
            \CURLE_GOT_NOTHING => true,
        ];

        if (isset($connectErrors[$curlErrorNumber])) {
            return true;
        };

        if ($curlErrorNumber === \CURLE_OPERATION_TIMEOUTED) {
            if ($executionTime > self::DEFAULT_TIMEOUT) {
                return false;
            }

            return true;
        }

        return false;
    }

    /**
     * Handle the response based on its Content-Type.
     *
     * @param string $response
     * @param int $statusCode
     * @param string $contentType
     * @param string|null $httpBody
     * @return \stdClass|string|null
     * @throws \Ominity\Api\Exceptions\ApiException
     */
    private function handleResponse($response, $statusCode, $contentType, $httpBody)
    {
        if (stripos($contentType, 'application/json') !== false || stripos($contentType, 'application/hal+json') !== false) {
            return $this->parseResponseBody($response, $statusCode, $httpBody);
        }

        // For binary responses
        if (stripos($contentType, 'application/pdf') !== false || stripos($contentType, 'application/octet-stream') !== false) {
            return $response;
        }

        throw new ApiException("Unsupported Content-Type: {$contentType}");
    }

    /**
     * @param string $response
     * @param int $statusCode
     * @param string $httpBody
     * @return \stdClass|null
     * @throws \OminityApiClient\Api\Exceptions\ApiException
     */
    protected function parseResponseBody($response, $statusCode, $httpBody)
    {
        if (empty($response)) {
            if ($statusCode === self::HTTP_NO_CONTENT) {
                return null;
            }

            throw new ApiException("No response body found.");
        }

        $body = @json_decode($response);

        // GUARDS
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new ApiException("Unable to decode API response: '{$response}'.");
        }

        if (isset($body->error)) {
            throw new ApiException($body->error->message);
        }

        if ($statusCode >= 400) {
            $error = ApiException::describeErrorPayload($body, $statusCode);
            $message = "Error executing API call ({$error['status']}: {$error['title']}): {$error['detail']}";

            if ($httpBody) {
                $message .= ". Request body: {$httpBody}";
            }

            if (! empty($error['documentation_url'])) {
                $message .= ". Documentation: {$error['documentation_url']}";
            }

            throw (new ApiException($message, $statusCode, $error['field']))->setErrorPayload($body);
        }

        return $body;
    }

    protected function parseHeaders($headers)
    {
        $result = [];

        foreach ($headers as $key => $value) {
            $result[] = $key .': ' . $value;
        }

        return $result;
    }
}
