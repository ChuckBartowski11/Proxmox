<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Tests\Client;

use ChuckBartowski\ProxmoxSdk\Client\ProxmoxClient;
use ChuckBartowski\ProxmoxSdk\Exception\ApiException;
use ChuckBartowski\ProxmoxSdk\Exception\AuthenticationException;
use ChuckBartowski\ProxmoxSdk\Exception\TransportException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ProxmoxClientTest extends TestCase
{
    private function tokenClient(MockHttpClient $http): ProxmoxClient
    {
        return new ProxmoxClient('pve.example.com', tokenId: 'automation@pve!sdk', tokenSecret: 'uuid-secret', httpClient: $http);
    }

    public function testGetSendsApiTokenHeaderAndUnwrapsData(): void
    {
        $http = new MockHttpClient(function (string $method, string $url, array $options): JsonMockResponse {
            $this->assertSame('GET', $method);
            $this->assertSame('https://pve.example.com:8006/api2/json/version', $url);
            $this->assertContains('Authorization: PVEAPIToken=automation@pve!sdk=uuid-secret', $options['headers']);

            return new JsonMockResponse(['data' => ['version' => '8.2.4', 'release' => '8.2']]);
        });

        $response = $this->tokenClient($http)->get('/version');

        $this->assertTrue($response->success);
        $this->assertSame('8.2.4', $response->data('version'));
    }

    public function testTicketAuthLogsInOnceAndSendsCookieAndCsrf(): void
    {
        $calls = [];
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$calls): JsonMockResponse {
            $calls[] = [$method, $url];

            if (str_ends_with($url, '/access/ticket')) {
                $this->assertSame('POST', $method);
                $this->assertStringContainsString('username=root%40pam', $options['body']);

                return new JsonMockResponse(['data' => ['ticket' => 'TCKT', 'CSRFPreventionToken' => 'CSRF']]);
            }

            $this->assertContains('Cookie: PVEAuthCookie=TCKT', $options['headers']);

            if ('PUT' === $method) {
                $this->assertContains('CSRFPreventionToken: CSRF', $options['headers']);
            }

            return new JsonMockResponse(['data' => null]);
        });

        $client = new ProxmoxClient('pve.example.com', username: 'root', password: 's3cret', httpClient: $http);
        $client->get('/nodes');
        $client->put('/cluster/options', ['keyboard' => 'fr']);

        $this->assertCount(3, $calls);
        $this->assertStringEndsWith('/access/ticket', $calls[0][1]);
    }

    public function testFailedLoginThrowsAuthenticationException(): void
    {
        $http = new MockHttpClient(new JsonMockResponse(['data' => null], ['http_code' => 401]));
        $client = new ProxmoxClient('pve.example.com', username: 'root', password: 'bad', httpClient: $http);

        $this->expectException(AuthenticationException::class);
        $client->get('/nodes');
    }

    public function testMissingCredentialsThrowsBeforeAnyRequest(): void
    {
        $client = new ProxmoxClient('pve.example.com', httpClient: new MockHttpClient());

        $this->expectException(AuthenticationException::class);
        $client->get('/version');
    }

    public function testUnauthorizedWithTokenThrowsAuthenticationException(): void
    {
        $http = new MockHttpClient(new MockResponse('', ['http_code' => 401]));

        $this->expectException(AuthenticationException::class);
        $this->tokenClient($http)->get('/nodes');
    }

    public function testErrorMapsFieldErrorsAndEnsureSuccessThrows(): void
    {
        $http = new MockHttpClient(new JsonMockResponse([
            'data' => null,
            'errors' => ['vmid' => 'invalid format - value does not look like a valid VM ID'],
        ], ['http_code' => 400]));

        $response = $this->tokenClient($http)->post('/nodes/pve1/qemu', ['vmid' => 'abc']);

        $this->assertFalse($response->success);
        $this->assertSame(['vmid: invalid format - value does not look like a valid VM ID'], $response->errors);

        $this->expectException(ApiException::class);
        $response->ensureSuccess();
    }

    public function testUpidHelperDetectsTaskIds(): void
    {
        $http = new MockHttpClient(new JsonMockResponse([
            'data' => 'UPID:pve1:0001F9C0:0745B71C:66A1B2C3:qmstart:100:root@pam:',
        ]));

        $response = $this->tokenClient($http)->post('/nodes/pve1/qemu/100/status/start');

        $this->assertNotNull($response->upid());
        $this->assertStringStartsWith('UPID:pve1:', $response->upid());
    }

    public function testInvalidJsonThrowsTransportException(): void
    {
        $http = new MockHttpClient(new MockResponse('<html>proxy error</html>', ['http_code' => 200]));

        $this->expectException(TransportException::class);
        $this->tokenClient($http)->get('/version');
    }
}
