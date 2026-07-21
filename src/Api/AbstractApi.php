<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Client\ProxmoxClient;
use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

abstract class AbstractApi
{
    public function __construct(protected readonly ProxmoxClient $client)
    {
    }

    protected function get(string $path, array $query = []): ApiResponse
    {
        return $this->client->get($path, $query)->ensureSuccess();
    }

    protected function post(string $path, array $params = []): ApiResponse
    {
        return $this->client->post($path, $params)->ensureSuccess();
    }

    protected function put(string $path, array $params = []): ApiResponse
    {
        return $this->client->put($path, $params)->ensureSuccess();
    }

    protected function delete(string $path, array $query = []): ApiResponse
    {
        return $this->client->delete($path, $query)->ensureSuccess();
    }
}
