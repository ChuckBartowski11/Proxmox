<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk;

use ChuckBartowski\ProxmoxSdk\Api\AccessApi;
use ChuckBartowski\ProxmoxSdk\Api\BackupApi;
use ChuckBartowski\ProxmoxSdk\Api\ClusterApi;
use ChuckBartowski\ProxmoxSdk\Api\LxcApi;
use ChuckBartowski\ProxmoxSdk\Api\NetworkApi;
use ChuckBartowski\ProxmoxSdk\Api\NodeApi;
use ChuckBartowski\ProxmoxSdk\Api\QemuApi;
use ChuckBartowski\ProxmoxSdk\Api\StorageApi;
use ChuckBartowski\ProxmoxSdk\Client\ProxmoxClient;

final class Proxmox
{
    private array $apis = [];

    public function __construct(private readonly ProxmoxClient $client)
    {
    }

    public function client(): ProxmoxClient
    {
        return $this->client;
    }

    public function nodes(): NodeApi
    {
        return $this->apis[NodeApi::class] ??= new NodeApi($this->client);
    }

    public function qemu(): QemuApi
    {
        return $this->apis[QemuApi::class] ??= new QemuApi($this->client);
    }

    public function lxc(): LxcApi
    {
        return $this->apis[LxcApi::class] ??= new LxcApi($this->client);
    }

    public function cluster(): ClusterApi
    {
        return $this->apis[ClusterApi::class] ??= new ClusterApi($this->client);
    }

    public function storage(): StorageApi
    {
        return $this->apis[StorageApi::class] ??= new StorageApi($this->client);
    }

    public function access(): AccessApi
    {
        return $this->apis[AccessApi::class] ??= new AccessApi($this->client);
    }

    public function backups(): BackupApi
    {
        return $this->apis[BackupApi::class] ??= new BackupApi($this->client);
    }

    public function network(): NetworkApi
    {
        return $this->apis[NetworkApi::class] ??= new NetworkApi($this->client);
    }
}
