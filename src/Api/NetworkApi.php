<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class NetworkApi extends AbstractApi
{
    public function list(string $node, ?string $type = null): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/network', $node), array_filter(['type' => $type]));
    }

    public function find(string $node, string $iface): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/network/%s', $node, rawurlencode($iface)));
    }

    public function create(string $node, string $iface, string $type, array $options = []): ApiResponse
    {
        return $this->post(sprintf('/nodes/%s/network', $node), array_merge($options, [
            'iface' => $iface,
            'type' => $type,
        ]));
    }

    public function update(string $node, string $iface, string $type, array $options = []): ApiResponse
    {
        return $this->put(sprintf('/nodes/%s/network/%s', $node, rawurlencode($iface)), array_merge($options, ['type' => $type]));
    }

    public function remove(string $node, string $iface): ApiResponse
    {
        return $this->delete(sprintf('/nodes/%s/network/%s', $node, rawurlencode($iface)));
    }

    public function apply(string $node): ApiResponse
    {
        return $this->put(sprintf('/nodes/%s/network', $node));
    }

    public function revert(string $node): ApiResponse
    {
        return $this->delete(sprintf('/nodes/%s/network', $node));
    }
}
