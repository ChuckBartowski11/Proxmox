<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

final class LxcApi extends AbstractGuestApi
{
    protected function type(): string
    {
        return 'lxc';
    }
}
