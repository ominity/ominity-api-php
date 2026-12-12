<?php

declare(strict_types=1);

namespace Tests\Ominity\HttpAdapter;

use Ominity\Api\Channel\ChannelClient;
use Ominity\Api\Client\ApiException;
use Ominity\Api\HttpAdapter\CurlHttpAdapter;
use PHPUnit\Framework\TestCase;

/**
 * The cURL adapter against PHP's built-in web server.
 */
final class CurlHttpAdapterTest extends TestCase
{
    /**
     * @var resource|null
     */
    private static $server = null;

    private static int $port = 0;

    public static function setUpBeforeClass(): void
    {
        if (! function_exists('proc_open')) {
            return;
        }

        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            return;
        }
        $name = (string) stream_socket_get_name($socket, false);
        self::$port = (int) substr($name, strrpos($name, ':') + 1);
        fclose($socket);

        $router = dirname(__DIR__, 2) . '/Fixtures/echo-server.php';
        $process = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . self::$port, $router],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']],
            $pipes,
        );
        self::$server = is_resource($process) ? $process : null;

        for ($i = 0; $i < 50; $i++) {
            $connection = @fsockopen('127.0.0.1', self::$port);
            if ($connection !== false) {
                fclose($connection);

                return;
            }
            usleep(100_000);
        }
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
            self::$server = null;
        }
    }

    private function channel(): ChannelClient
    {
        if (self::$server === null) {
            $this->markTestSkipped('The built-in web server could not be started.');
        }

        return (new ChannelClient('http://127.0.0.1:' . self::$port, 'pk_curl', 'token', new CurlHttpAdapter()))
            ->setCurrency('EUR');
    }

    public function testHeadersBodyAndResponseHeaders(): void
    {
        $result = $this->channel()->commerce->carts->update('c-1', ['email' => 'jamie@northwind.example']);

        $this->assertSame('PATCH', $result->method);
        $this->assertSame('/api/channel/v1/commerce/carts/c-1', $result->uri);
        $this->assertSame('pk_curl', $result->get('headers.ominity-key'));
        $this->assertSame('Bearer token', $result->get('headers.authorization'));
        $this->assertSame('EUR', $result->get('headers.ominity-currency'));
        $this->assertSame('application/json', $result->get('headers.content-type'));
        $this->assertNotEmpty($result->get('headers.idempotency-key'));
        $this->assertSame('{"email":"jamie@northwind.example"}', $result->body);
        $this->assertSame('exe_echo', $result->executionId());
        $this->assertSame(9, $result->meta()?->rateLimit?->remaining);
    }

    public function testPutAndGet(): void
    {
        $put = $this->channel()->account->updateContactPreferences(['topics' => ['news' => true]]);
        $this->assertSame('PUT', $put->method);
        $this->assertSame('{"topics":{"news":true}}', $put->body);

        $get = $this->channel()->commerce->products->get(5, ['include' => 'offers']);
        $this->assertSame('GET', $get->method);
        $this->assertSame('/api/channel/v1/commerce/products/5?include=offers', $get->uri);
        $this->assertNull($get->get('headers.idempotency-key'));
    }

    public function testAnErrorStatusIsReturnedAndBecomesAnApiException(): void
    {
        try {
            $this->channel()->module('test')->post('fail');
            $this->fail('Expected an ApiException.');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame('validation_failed', $e->errorCode);
            $this->assertSame('exe_fail', $e->executionId);
            $this->assertSame(['Required.'], $e->fieldErrors()['email']);
        }
    }

    public function testNoContent(): void
    {
        $result = $this->channel()->module('test')->delete('empty');

        $this->assertTrue($result->isEmpty());
        $this->assertSame(204, $result->meta()?->status);
        $this->assertSame('exe_empty', $result->executionId());
    }
}
