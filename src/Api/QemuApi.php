<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class QemuApi extends AbstractGuestApi
{
    protected function type(): string
    {
        return 'qemu';
    }

    public function reset(string $node, int $vmid): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/reset'));
    }

    public function agentExec(string $node, int $vmid, array $command): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'agent/exec'), ['command' => $command]);
    }

    public function agentPing(string $node, int $vmid): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'agent/ping'));
    }

    public function vncProxy(string $node, int $vmid): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'vncproxy'), ['websocket' => 1]);
    }
}
