<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Client;

use ChuckBartowski\ProxmoxSdk\Exception\AuthenticationException;
use ChuckBartowski\ProxmoxSdk\Exception\TransportException;
use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class ProxmoxClient
{
    private readonly HttpClientInterface $httpClient;

    private ?string $ticket = null;

    private ?string $csrfToken = null;

    public function __construct(
        private readonly string $host,
        private readonly string $tokenId = '',
        #[\SensitiveParameter]
        private readonly string $tokenSecret = '',
        private readonly string $username = '',
        #[\SensitiveParameter]
        private readonly string $password = '',
        private readonly string $realm = 'pam',
        private readonly int $port = 8006,
        private readonly bool $verifySsl = true,
        private readonly float $timeout = 30.0,
        ?HttpClientInterface $httpClient = null,
    ) {
        $this->httpClient = $httpClient ?? HttpClient::create();
    }

    public function getHost(): string
    {
        return $this->host;
    }

    public function get(string $path, array $query = []): ApiResponse
    {
        return $this->request('GET', $path, $query);
    }

    public function post(string $path, array $params = []): ApiResponse
    {
        return $this->request('POST', $path, [], $params);
    }

    public function put(string $path, array $params = []): ApiResponse
    {
        return $this->request('PUT', $path, [], $params);
    }

    public function delete(string $path, array $query = []): ApiResponse
    {
        return $this->request('DELETE', $path, $query);
    }

    private function request(string $method, string $path, array $query = [], array $body = [], bool $retried = false): ApiResponse
    {
        $options = [
            'headers' => $this->authHeaders($method),
            'query' => $query,
            'timeout' => $this->timeout,
            'verify_peer' => $this->verifySsl,
            'verify_host' => $this->verifySsl,
        ];

        if ([] !== $body) {
            $options['body'] = $body;
        }

        try {
            $response = $this->httpClient->request($method, $this->url($path), $options);
            $statusCode = $response->getStatusCode();

            if (401 === $statusCode || 403 === $statusCode) {
                if (!$retried && null !== $this->ticket) {
                    $this->ticket = null;
                    $this->csrfToken = null;

                    return $this->request($method, $path, $query, $body, true);
                }

                throw new AuthenticationException(sprintf('Authentication failed on %s (HTTP %d)', $this->host, $statusCode));
            }

            $content = $response->getContent(false);
        } catch (TransportExceptionInterface $e) {
            throw new TransportException($e->getMessage(), 0, $e);
        }

        return ApiResponse::fromHttp($statusCode, $this->decode($content));
    }

    private function authHeaders(string $method): array
    {
        if ('' !== $this->tokenId && '' !== $this->tokenSecret) {
            return ['Authorization' => sprintf('PVEAPIToken=%s=%s', $this->tokenId, $this->tokenSecret)];
        }

        if ('' !== $this->username && '' !== $this->password) {
            if (null === $this->ticket) {
                $this->login();
            }

            $headers = ['Cookie' => 'PVEAuthCookie='.$this->ticket];

            if ('GET' !== $method) {
                $headers['CSRFPreventionToken'] = (string) $this->csrfToken;
            }

            return $headers;
        }

        throw new AuthenticationException('Missing credentials: provide an API token or a username/password pair');
    }

    private function login(): void
    {
        $username = str_contains($this->username, '@') ? $this->username : $this->username.'@'.$this->realm;

        try {
            $response = $this->httpClient->request('POST', $this->url('/access/ticket'), [
                'body' => ['username' => $username, 'password' => $this->password],
                'timeout' => $this->timeout,
                'verify_peer' => $this->verifySsl,
                'verify_host' => $this->verifySsl,
            ]);

            $statusCode = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (TransportExceptionInterface $e) {
            throw new TransportException($e->getMessage(), 0, $e);
        }

        $payload = $this->decode($content);
        $ticket = \is_array($payload) ? ($payload['data']['ticket'] ?? null) : null;
        $csrf = \is_array($payload) ? ($payload['data']['CSRFPreventionToken'] ?? null) : null;

        if ($statusCode >= 300 || !\is_string($ticket) || !\is_string($csrf)) {
            throw new AuthenticationException(sprintf('Login failed for %s on %s (HTTP %d)', $username, $this->host, $statusCode));
        }

        $this->ticket = $ticket;
        $this->csrfToken = $csrf;
    }

    private function url(string $path): string
    {
        return sprintf('https://%s:%d/api2/json%s', $this->host, $this->port, $path);
    }

    private function decode(string $content): mixed
    {
        if ('' === $content) {
            return null;
        }

        try {
            return json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new TransportException(sprintf('Invalid JSON response from %s', $this->host), 0, $e);
        }
    }
}
