<?php

declare(strict_types=1);

use ChuckBartowski\ProxmoxSdk\Client\ProxmoxClient;
use ChuckBartowski\ProxmoxSdk\Exception\ProxmoxSdkExceptionInterface;
use ChuckBartowski\ProxmoxSdk\Proxmox;

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

function proxmoxsdk_MetaData(): array
{
    return [
        'DisplayName' => 'Proxmox VE (SDK)',
        'APIVersion' => '1.1',
        'RequiresServer' => true,
        'DefaultSSLPort' => '8006',
    ];
}

function proxmoxsdk_ConfigOptions(): array
{
    return [
        'Node' => ['Type' => 'text', 'Size' => '20', 'Description' => 'Proxmox node name'],
        'Template VMID' => ['Type' => 'text', 'Size' => '10', 'Description' => 'Source template to clone'],
        'VMID base' => ['Type' => 'text', 'Size' => '10', 'Default' => '9000', 'Description' => 'New VMID = base + service id'],
    ];
}

function proxmoxsdk_proxmox(array $params): Proxmox
{
    $client = new ProxmoxClient(
        host: $params['serverhostname'] ?: $params['serverip'],
        tokenId: $params['serverusername'],
        tokenSecret: $params['serveraccesshash'] ?: $params['serverpassword'],
        port: (int) ($params['serverport'] ?: 8006),
        verifySsl: (bool) $params['serversecure'],
    );

    return new Proxmox($client);
}

function proxmoxsdk_vmid(array $params): int
{
    return (int) ($params['configoption3'] ?: 9000) + (int) $params['serviceid'];
}

function proxmoxsdk_TestConnection(array $params): array
{
    try {
        proxmoxsdk_proxmox($params)->nodes()->list();

        return ['success' => true, 'error' => ''];
    } catch (ProxmoxSdkExceptionInterface $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function proxmoxsdk_CreateAccount(array $params): string
{
    try {
        $proxmox = proxmoxsdk_proxmox($params);
        $node = $params['configoption1'];
        $vmid = proxmoxsdk_vmid($params);

        $task = $proxmox->qemu()->clone($node, (int) $params['configoption2'], $vmid, [
            'name' => 'whmcs-'.$params['serviceid'],
            'full' => 1,
        ]);
        $proxmox->nodes()->waitForTask($node, (string) $task->data);
        $proxmox->qemu()->start($node, $vmid);

        return 'success';
    } catch (ProxmoxSdkExceptionInterface $e) {
        return $e->getMessage();
    }
}

function proxmoxsdk_SuspendAccount(array $params): string
{
    try {
        proxmoxsdk_proxmox($params)->qemu()->suspend($params['configoption1'], proxmoxsdk_vmid($params));

        return 'success';
    } catch (ProxmoxSdkExceptionInterface $e) {
        return $e->getMessage();
    }
}

function proxmoxsdk_UnsuspendAccount(array $params): string
{
    try {
        proxmoxsdk_proxmox($params)->qemu()->resume($params['configoption1'], proxmoxsdk_vmid($params));

        return 'success';
    } catch (ProxmoxSdkExceptionInterface $e) {
        return $e->getMessage();
    }
}

function proxmoxsdk_TerminateAccount(array $params): string
{
    try {
        $proxmox = proxmoxsdk_proxmox($params);
        $node = $params['configoption1'];
        $vmid = proxmoxsdk_vmid($params);

        $proxmox->qemu()->stop($node, $vmid);
        $proxmox->qemu()->remove($node, $vmid, purge: true);

        return 'success';
    } catch (ProxmoxSdkExceptionInterface $e) {
        return $e->getMessage();
    }
}

function proxmoxsdk_Reboot(array $params): string
{
    try {
        proxmoxsdk_proxmox($params)->qemu()->reboot($params['configoption1'], proxmoxsdk_vmid($params));

        return 'success';
    } catch (ProxmoxSdkExceptionInterface $e) {
        return $e->getMessage();
    }
}
