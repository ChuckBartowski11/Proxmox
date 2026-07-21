<?php

declare(strict_types=1);

namespace ChuckBartowski\ProxmoxSdk;

use ChuckBartowski\ProxmoxSdk\Client\ProxmoxClient;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class ProxmoxSdkBundle extends AbstractBundle
{
    protected string $extensionAlias = 'proxmox_sdk';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('host')->isRequired()->cannotBeEmpty()->end()
                ->scalarNode('token_id')->defaultValue('')->end()
                ->scalarNode('token_secret')->defaultValue('')->end()
                ->scalarNode('username')->defaultValue('')->end()
                ->scalarNode('password')->defaultValue('')->end()
                ->scalarNode('realm')->defaultValue('pam')->end()
                ->integerNode('port')->defaultValue(8006)->end()
                ->booleanNode('verify_ssl')->defaultTrue()->end()
                ->floatNode('timeout')->defaultValue(30.0)->end()
            ->end();
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set(ProxmoxClient::class)
            ->args([
                $config['host'],
                $config['token_id'],
                $config['token_secret'],
                $config['username'],
                $config['password'],
                $config['realm'],
                $config['port'],
                $config['verify_ssl'],
                $config['timeout'],
                service('http_client')->nullOnInvalid(),
            ]);

        $services->set(Proxmox::class)
            ->args([service(ProxmoxClient::class)])
            ->public();

        $services->alias('proxmox_sdk.proxmox', Proxmox::class)->public();
    }
}
