<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class ClusterApi extends AbstractApi
{
    public function version(): ApiResponse
    {
        return $this->get('/version');
    }

    public function status(): ApiResponse
    {
        return $this->get('/cluster/status');
    }

    public function resources(?string $type = null): ApiResponse
    {
        return $this->get('/cluster/resources', array_filter(['type' => $type]));
    }

    public function tasks(): ApiResponse
    {
        return $this->get('/cluster/tasks');
    }

    public function nextId(): ApiResponse
    {
        return $this->get('/cluster/nextid');
    }

    public function options(): ApiResponse
    {
        return $this->get('/cluster/options');
    }

    public function setOptions(array $options): ApiResponse
    {
        return $this->put('/cluster/options', $options);
    }

    public function haResources(): ApiResponse
    {
        return $this->get('/cluster/ha/resources');
    }

    public function pools(): ApiResponse
    {
        return $this->get('/pools');
    }

    public function pool(string $poolId): ApiResponse
    {
        return $this->get('/pools/'.rawurlencode($poolId));
    }

    public function createPool(string $poolId, ?string $comment = null): ApiResponse
    {
        return $this->post('/pools', array_filter([
            'poolid' => $poolId,
            'comment' => $comment,
        ]));
    }

    public function updatePool(string $poolId, array $fields): ApiResponse
    {
        return $this->put('/pools/'.rawurlencode($poolId), $fields);
    }

    public function deletePool(string $poolId): ApiResponse
    {
        return $this->delete('/pools/'.rawurlencode($poolId));
    }
}
