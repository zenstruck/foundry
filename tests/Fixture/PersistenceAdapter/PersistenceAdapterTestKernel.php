<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\DependencyInjection\Reference;
use Zenstruck\Foundry\ORM\ResetDatabase\ResetDatabaseMode;
use Zenstruck\Foundry\Tests\Fixture\FoundryTestKernel;

/**
 * Apart from the main test kernel: a registered adapter keeps the strategies from being "ORM only",
 * which would change how the whole suite resets its database.
 */
final class PersistenceAdapterTestKernel extends FoundryTestKernel
{
    protected function configureContainer(ContainerConfigurator $configurator, LoaderInterface $loader, ContainerBuilder $c): void
    {
        parent::configureContainer($configurator, $loader, $c);

        $c->loadFromExtension('zenstruck_foundry', ['orm' => ['reset' => ['mode' => ResetDatabaseMode::SCHEMA]]]);

        // its own in-memory sqlite database, unrelated to Doctrine's: runs without any Doctrine bundle
        $c->register('persistence_adapter.dbal_connection', Connection::class)
            ->setFactory([DriverManager::class, 'getConnection'])
            ->setArguments([['driver' => 'pdo_sqlite', 'memory' => true]]);

        $c->register(DbalPersistenceAdapter::class)
            ->setArguments([new Reference('persistence_adapter.dbal_connection')])
            ->setAutoconfigured(true)
            ->setPublic(true);
    }
}
