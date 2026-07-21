<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class StorageApi extends AbstractApi
{
    public function list(?string $type = null): ApiResponse
    {
        return $this->get('/storage', array_filter(['type' => $type]));
    }

    public function create(string $storage, string $type, array $options = []): ApiResponse
    {
        return $this->post('/storage', array_merge($options, [
            'storage' => $storage,
            'type' => $type,
        ]));
    }

    public function update(string $storage, array $options): ApiResponse
    {
        return $this->put('/storage/'.rawurlencode($storage), $options);
    }

    public function remove(string $storage): ApiResponse
    {
        return $this->delete('/storage/'.rawurlencode($storage));
    }

    public function nodeStorages(string $node, array $filters = []): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/storage', $node), $filters);
    }

    public function status(string $node, string $storage): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/storage/%s/status', $node, $storage));
    }

    public function content(string $node, string $storage, ?string $contentType = null): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/storage/%s/content', $node, $storage), array_filter(['content' => $contentType]));
    }

    public function deleteVolume(string $node, string $storage, string $volume): ApiResponse
    {
        return $this->delete(sprintf('/nodes/%s/storage/%s/content/%s', $node, $storage, rawurlencode($volume)));
    }

    public function downloadUrl(string $node, string $storage, string $url, string $filename, string $contentType = 'iso'): ApiResponse
    {
        return $this->post(sprintf('/nodes/%s/storage/%s/download-url', $node, $storage), [
            'url' => $url,
            'filename' => $filename,
            'content' => $contentType,
        ]);
    }
}
