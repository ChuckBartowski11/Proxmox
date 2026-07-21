<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

abstract class AbstractGuestApi extends AbstractApi
{
    abstract protected function type(): string;

    public function list(string $node): ApiResponse
    {
        return $this->get($this->path($node));
    }

    public function create(string $node, int $vmid, array $options = []): ApiResponse
    {
        return $this->post($this->path($node), array_merge($options, ['vmid' => $vmid]));
    }

    public function config(string $node, int $vmid): ApiResponse
    {
        return $this->get($this->path($node, $vmid, 'config'));
    }

    public function updateConfig(string $node, int $vmid, array $options): ApiResponse
    {
        return $this->put($this->path($node, $vmid, 'config'), $options);
    }

    public function currentStatus(string $node, int $vmid): ApiResponse
    {
        return $this->get($this->path($node, $vmid, 'status/current'));
    }

    public function start(string $node, int $vmid, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/start'), $options);
    }

    public function stop(string $node, int $vmid, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/stop'), $options);
    }

    public function shutdown(string $node, int $vmid, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/shutdown'), $options);
    }

    public function reboot(string $node, int $vmid, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/reboot'), $options);
    }

    public function suspend(string $node, int $vmid): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/suspend'));
    }

    public function resume(string $node, int $vmid): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'status/resume'));
    }

    public function remove(string $node, int $vmid, bool $purge = false): ApiResponse
    {
        return $this->delete($this->path($node, $vmid), $purge ? ['purge' => 1, 'destroy-unreferenced-disks' => 1] : []);
    }

    public function clone(string $node, int $vmid, int $newid, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'clone'), array_merge($options, ['newid' => $newid]));
    }

    public function migrate(string $node, int $vmid, string $target, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'migrate'), array_merge($options, ['target' => $target]));
    }

    public function resize(string $node, int $vmid, string $disk, string $size): ApiResponse
    {
        return $this->put($this->path($node, $vmid, 'resize'), ['disk' => $disk, 'size' => $size]);
    }

    public function snapshots(string $node, int $vmid): ApiResponse
    {
        return $this->get($this->path($node, $vmid, 'snapshot'));
    }

    public function createSnapshot(string $node, int $vmid, string $name, array $options = []): ApiResponse
    {
        return $this->post($this->path($node, $vmid, 'snapshot'), array_merge($options, ['snapname' => $name]));
    }

    public function deleteSnapshot(string $node, int $vmid, string $name): ApiResponse
    {
        return $this->delete($this->path($node, $vmid, 'snapshot/'.rawurlencode($name)));
    }

    public function rollbackSnapshot(string $node, int $vmid, string $name): ApiResponse
    {
        return $this->post($this->path($node, $vmid, sprintf('snapshot/%s/rollback', rawurlencode($name))));
    }

    protected function path(string $node, ?int $vmid = null, string $suffix = ''): string
    {
        $path = sprintf('/nodes/%s/%s', $node, $this->type());

        if (null !== $vmid) {
            $path .= '/'.$vmid;
        }

        if ('' !== $suffix) {
            $path .= '/'.$suffix;
        }

        return $path;
    }
}
