<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk\Tests\Api;

use ChuckBartowski\ProxmoxSdk\Client\ProxmoxClient;
use ChuckBartowski\ProxmoxSdk\Exception\ApiException;
use ChuckBartowski\ProxmoxSdk\Proxmox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;

final class FacadeTest extends TestCase
{
    private function proxmox(MockHttpClient $http): Proxmox
    {
        return new Proxmox(new ProxmoxClient('pve.example.com', tokenId: 't@pve!x', tokenSecret: 's', httpClient: $http));
    }

    public function testQemuStartPostsToStatusStart(): void
    {
        $http = new MockHttpClient(function (string $method, string $url): JsonMockResponse {
            $this->assertSame('POST', $method);
            $this->assertStringEndsWith('/api2/json/nodes/pve1/qemu/100/status/start', $url);

            return new JsonMockResponse(['data' => 'UPID:pve1:0:0:0:qmstart:100:root@pam:']);
        });

        $response = $this->proxmox($http)->qemu()->start('pve1', 100);

        $this->assertNotNull($response->upid());
    }

    public function testLxcCreateMergesVmid(): void
    {
        $http = new MockHttpClient(function (string $method, string $url, array $options): JsonMockResponse {
            $this->assertStringEndsWith('/api2/json/nodes/pve1/lxc', $url);
            $this->assertStringContainsString('vmid=200', $options['body']);
            $this->assertStringContainsString('ostemplate=', $options['body']);

            return new JsonMockResponse(['data' => 'UPID:pve1:0:0:0:vzcreate:200:root@pam:']);
        });

        $this->proxmox($http)->lxc()->create('pve1', 200, [
            'ostemplate' => 'local:vztmpl/debian-12-standard_12.7-1_amd64.tar.zst',
            'hostname' => 'web01',
        ]);
    }

    public function testClusterNextId(): void
    {
        $http = new MockHttpClient(function (string $method, string $url): JsonMockResponse {
            $this->assertStringEndsWith('/api2/json/cluster/nextid', $url);

            return new JsonMockResponse(['data' => '101']);
        });

        $this->assertSame('101', $this->proxmox($http)->cluster()->nextId()->data);
    }

    public function testStorageContentFiltersByType(): void
    {
        $http = new MockHttpClient(function (string $method, string $url): JsonMockResponse {
            $this->assertStringContainsString('/api2/json/nodes/pve1/storage/local/content', $url);
            $this->assertStringContainsString('content=iso', $url);

            return new JsonMockResponse(['data' => []]);
        });

        $this->proxmox($http)->storage()->content('pve1', 'local', 'iso');
    }

    public function testWaitForTaskPollsUntilStopped(): void
    {
        $responses = [
            new JsonMockResponse(['data' => ['status' => 'running']]),
            new JsonMockResponse(['data' => ['status' => 'stopped', 'exitstatus' => 'OK']]),
        ];
        $http = new MockHttpClient($responses);

        $status = $this->proxmox($http)->nodes()->waitForTask('pve1', 'UPID:pve1:0:0:0:qmstart:100:root@pam:', 5.0, 0.0);

        $this->assertSame('OK', $status->data('exitstatus'));
    }

    public function testWaitForTaskThrowsOnFailedExitStatus(): void
    {
        $http = new MockHttpClient(new JsonMockResponse([
            'data' => ['status' => 'stopped', 'exitstatus' => 'command failed with exit code 1'],
        ]));

        $this->expectException(ApiException::class);
        $this->expectExceptionMessage('command failed with exit code 1');
        $this->proxmox($http)->nodes()->waitForTask('pve1', 'UPID:pve1:0:0:0:qmstart:100:root@pam:', 5.0, 0.0);
    }

    public function testGuestRemoveWithPurgeSendsQueryFlags(): void
    {
        $http = new MockHttpClient(function (string $method, string $url): JsonMockResponse {
            $this->assertSame('DELETE', $method);
            $this->assertStringContainsString('/api2/json/nodes/pve1/qemu/100?', $url);
            $this->assertStringContainsString('purge=1', $url);

            return new JsonMockResponse(['data' => 'UPID:pve1:0:0:0:qmdestroy:100:root@pam:']);
        });

        $this->proxmox($http)->qemu()->remove('pve1', 100, purge: true);
    }

    public function testClusterPoolManagement(): void
    {
        $requests = [];
        $http = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): JsonMockResponse {
            $requests[] = [$method, $url, $options['body'] ?? ''];

            return new JsonMockResponse(['data' => null]);
        });

        $proxmox = $this->proxmox($http);
        $proxmox->cluster()->createPool('customers', 'hosting clients');
        $proxmox->cluster()->updatePool('customers', ['vms' => '101,102']);

        $this->assertStringEndsWith('/api2/json/pools', $requests[0][1]);
        $this->assertStringContainsString('poolid=customers', $requests[0][2]);
        $this->assertSame('PUT', $requests[1][0]);
        $this->assertStringEndsWith('/api2/json/pools/customers', $requests[1][1]);
    }

    public function testFacadeCachesApiInstances(): void
    {
        $proxmox = $this->proxmox(new MockHttpClient());

        $this->assertSame($proxmox->qemu(), $proxmox->qemu());
        $this->assertSame($proxmox->lxc(), $proxmox->lxc());
        $this->assertSame($proxmox->nodes(), $proxmox->nodes());
    }
}
