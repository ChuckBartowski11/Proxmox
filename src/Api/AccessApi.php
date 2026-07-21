<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Api;

use ChuckBartowski\ProxmoxSdk\Response\ApiResponse;

final class AccessApi extends AbstractApi
{
    public function users(): ApiResponse
    {
        return $this->get('/access/users');
    }

    public function createUser(string $userid, array $options = []): ApiResponse
    {
        return $this->post('/access/users', array_merge($options, ['userid' => $userid]));
    }

    public function updateUser(string $userid, array $options): ApiResponse
    {
        return $this->put('/access/users/'.rawurlencode($userid), $options);
    }

    public function deleteUser(string $userid): ApiResponse
    {
        return $this->delete('/access/users/'.rawurlencode($userid));
    }

    public function tokens(string $userid): ApiResponse
    {
        return $this->get(sprintf('/access/users/%s/token', rawurlencode($userid)));
    }

    public function createToken(string $userid, string $tokenName, array $options = []): ApiResponse
    {
        return $this->post(sprintf('/access/users/%s/token/%s', rawurlencode($userid), rawurlencode($tokenName)), $options);
    }

    public function deleteToken(string $userid, string $tokenName): ApiResponse
    {
        return $this->delete(sprintf('/access/users/%s/token/%s', rawurlencode($userid), rawurlencode($tokenName)));
    }

    public function groups(): ApiResponse
    {
        return $this->get('/access/groups');
    }

    public function createGroup(string $groupid, ?string $comment = null): ApiResponse
    {
        return $this->post('/access/groups', array_filter([
            'groupid' => $groupid,
            'comment' => $comment,
        ]));
    }

    public function deleteGroup(string $groupid): ApiResponse
    {
        return $this->delete('/access/groups/'.rawurlencode($groupid));
    }

    public function roles(): ApiResponse
    {
        return $this->get('/access/roles');
    }

    public function acl(): ApiResponse
    {
        return $this->get('/access/acl');
    }

    public function updateAcl(string $path, string $roles, array $options = []): ApiResponse
    {
        return $this->put('/access/acl', array_merge($options, [
            'path' => $path,
            'roles' => $roles,
        ]));
    }

    public function permissions(?string $path = null, ?string $userid = null): ApiResponse
    {
        return $this->get('/access/permissions', array_filter([
            'path' => $path,
            'userid' => $userid,
        ]));
    }
}
