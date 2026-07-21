<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Response;

use ChuckBartowski\ProxmoxSdk\Exception\ApiException;

final readonly class ApiResponse
{
    public function __construct(
        public bool $success,
        public int $statusCode,
        public mixed $data,
        public array $errors,
        public mixed $raw,
    ) {
    }

    public static function fromHttp(int $statusCode, mixed $payload): self
    {
        $success = $statusCode >= 200 && $statusCode < 300;
        $errors = [];

        if (!$success) {
            if (\is_array($payload) && \is_array($payload['errors'] ?? null)) {
                foreach ($payload['errors'] as $field => $message) {
                    $errors[] = sprintf('%s: %s', $field, $message);
                }
            }

            if ([] === $errors) {
                $message = \is_array($payload) ? ($payload['message'] ?? null) : null;
                $errors = [null !== $message ? trim((string) $message) : sprintf('HTTP %d', $statusCode)];
            }
        }

        return new self(
            $success,
            $statusCode,
            \is_array($payload) ? ($payload['data'] ?? null) : null,
            $errors,
            $payload,
        );
    }

    public function ensureSuccess(): self
    {
        if (!$this->success) {
            throw new ApiException($this->errors ?: ['Proxmox API call failed'], $this->statusCode, $this->raw);
        }

        return $this;
    }

    public function data(?string $key = null, mixed $default = null): mixed
    {
        if (null === $key) {
            return $this->data;
        }

        return \is_array($this->data) ? ($this->data[$key] ?? $default) : $default;
    }

    public function upid(): ?string
    {
        return \is_string($this->data) && str_starts_with($this->data, 'UPID:') ? $this->data : null;
    }
}
