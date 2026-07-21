<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class BackupApi extends AbstractApi
{
    public function jobs(): ApiResponse
    {
        return $this->get('/cluster/backup');
    }

    public function createJob(array $options): ApiResponse
    {
        return $this->post('/cluster/backup', $options);
    }

    public function updateJob(string $id, array $options): ApiResponse
    {
        return $this->put('/cluster/backup/'.rawurlencode($id), $options);
    }

    public function deleteJob(string $id): ApiResponse
    {
        return $this->delete('/cluster/backup/'.rawurlencode($id));
    }

    public function run(string $node, array $options): ApiResponse
    {
        return $this->post(sprintf('/nodes/%s/vzdump', $node), $options);
    }

    public function defaults(string $node): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/vzdump/defaults', $node));
    }
}
