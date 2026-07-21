<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Exception\ApiException;
use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class NodeApi extends AbstractApi
{
    public function list(): ApiResponse
    {
        return $this->get('/nodes');
    }

    public function status(string $node): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/status', $node));
    }

    public function reboot(string $node): ApiResponse
    {
        return $this->post(sprintf('/nodes/%s/status', $node), ['command' => 'reboot']);
    }

    public function shutdown(string $node): ApiResponse
    {
        return $this->post(sprintf('/nodes/%s/status', $node), ['command' => 'shutdown']);
    }

    public function version(string $node): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/version', $node));
    }

    public function services(string $node): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/services', $node));
    }

    public function restartService(string $node, string $service): ApiResponse
    {
        return $this->post(sprintf('/nodes/%s/services/%s/restart', $node, $service));
    }

    public function tasks(string $node, array $filters = []): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/tasks', $node), $filters);
    }

    public function taskStatus(string $node, string $upid): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/tasks/%s/status', $node, rawurlencode($upid)));
    }

    public function taskLog(string $node, string $upid, int $start = 0): ApiResponse
    {
        return $this->get(sprintf('/nodes/%s/tasks/%s/log', $node, rawurlencode($upid)), ['start' => $start]);
    }

    public function stopTask(string $node, string $upid): ApiResponse
    {
        return $this->delete(sprintf('/nodes/%s/tasks/%s', $node, rawurlencode($upid)));
    }

    public function waitForTask(string $node, string $upid, float $timeout = 300.0, float $pollInterval = 1.0): ApiResponse
    {
        $deadline = microtime(true) + $timeout;

        while (true) {
            $status = $this->taskStatus($node, $upid);

            if ('stopped' === $status->data('status')) {
                $exitStatus = (string) $status->data('exitstatus', '');

                if ('OK' !== $exitStatus && !str_starts_with($exitStatus, 'WARNINGS')) {
                    throw new ApiException([sprintf('Task %s failed: %s', $upid, $exitStatus)], $status->statusCode, $status->raw);
                }

                return $status;
            }

            if (microtime(true) >= $deadline) {
                throw new ApiException([sprintf('Task %s did not finish within %.0f seconds', $upid, $timeout)]);
            }

            usleep((int) ($pollInterval * 1_000_000));
        }
    }
}
