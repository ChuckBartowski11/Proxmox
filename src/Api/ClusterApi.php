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
}
