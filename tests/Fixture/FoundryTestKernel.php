<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Fixture;

use Composer\InstalledVersions;
use DAMA\DoctrineTestBundle\DAMADoctrineTestBundle;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Doctrine\Bundle\MongoDBBundle\DoctrineMongoDBBundle;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Zenstruck\Foundry\Persistence\PersistenceManager;
use Zenstruck\Foundry\Tests\Fixture\DoctrineCascadeRelationship\ChangeCascadePersistOnLoadClassMetadataListener;
use Zenstruck\Foundry\Tests\Fixture\ValueObject\CurrencyType;
use Zenstruck\Foundry\ZenstruckFoundryBundle;

/**
 * @author Nicolas PHILIPPE <nikophil@gmail.com>
 */
abstract class FoundryTestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();

        if (self::hasORM()) {
            yield new DoctrineBundle();
        }

        if (self::hasMongo()) {
            yield new DoctrineMongoDBBundle();
        }

        yield new ZenstruckFoundryBundle();

        if (self::usesDamaDoctrineTestBundle()) {
            yield new DAMADoctrineTestBundle();
        }
    }

    public static function hasORM(): bool
    {
        return (bool) \getenv('DATABASE_URL');
    }

    public static function hasMongo(): bool
    {
        return (bool) \getenv('MONGO_URL');
    }

    public static function usesMigrations(): bool
    {
        if (self::usesAutoResetMode()) {
            return \class_exists(DoctrineMigrationsBundle::class);
        }

        return 'migrate' === \getenv('DATABASE_RESET_MODE');
    }

    public static function usesAutoResetMode(): bool
    {
        return 'auto' === \getenv('DATABASE_RESET_MODE');
    }

    public static function usesDamaDoctrineTestBundle(): bool
    {
        return (bool) \getenv('USE_DAMA_DOCTRINE_TEST_BUNDLE');
    }

    public static function usePHP84LazyObjects(): bool
    {
        return \PHP_VERSION_ID >= 80400 && \getenv('USE_PHP_84_LAZY_OBJECTS');
    }

    public static function canUseLegacyProxy(): bool
    {
        return \trait_exists(\Symfony\Component\VarExporter\LazyProxyTrait::class);
    }

    protected function configureContainer(ContainerConfigurator $configurator, LoaderInterface $loader, ContainerBuilder $c): void
    {
        $frameworkConfiguration = [
            'http_method_override' => false,
            'secret' => 'S3CRET',
            'router' => ['utf8' => true],
            'test' => true,
            'uid' => ['default_uuid_version' => 7, 'time_based_uuid_version' => 7],
        ];

        if (\str_starts_with(self::VERSION, '6.4')) {
            // prevent a deprecation notice in Symfony 6.4
            $frameworkConfiguration['handle_all_throwables'] = true;
        }

        if (\str_starts_with(self::VERSION, '7.3') || \str_starts_with(self::VERSION, '7.4')) {
            // prevent a deprecation notice in Symfony 7.3 - 7.4
            $frameworkConfiguration['property_info']['with_constructor_extractor'] = true;
        }

        $c->loadFromExtension('framework', $frameworkConfiguration);

        if (self::hasORM()) {
            $doctrineConfig = [
                'dbal' => [
                    'url' => '%env(resolve:DATABASE_URL)%',
                    'use_savepoints' => true,
                    'types' => [CurrencyType::NAME => CurrencyType::class],
                ],
                'orm' => [
                    'auto_generate_proxy_classes' => true,
                    'auto_mapping' => true,
                    'mappings' => [
                        'Entity' => [
                            'is_bundle' => false,
                            'type' => 'attribute',
                            'dir' => "{$this->baseFixturePath()}/Entity",
                            'prefix' => 'Zenstruck\Foundry\Tests\Fixture\Entity',
                        ],
                        'Model' => [
                            'is_bundle' => false,
                            'type' => 'attribute',
                            'dir' => "{$this->baseFixturePath()}/Model",
                            'prefix' => 'Zenstruck\Foundry\Tests\Fixture\Model',
                        ],

                        // postgres acts weirdly with multiple schemas
                        // @see https://github.com/doctrine/DoctrineBundle/issues/548
                        ...(\str_starts_with(\getenv('DATABASE_URL') ?: '', 'postgresql')
                            ? [
                                'EntityInAnotherSchema' => [
                                    'is_bundle' => false,
                                    'type' => 'attribute',
                                    'dir' => "{$this->baseFixturePath()}/EntityInAnotherSchema",
                                    'prefix' => 'Zenstruck\Foundry\Tests\Fixture\EntityInAnotherSchema',
                                ],
                            ]
                            : []
                        ),
                    ],
                    'controller_resolver' => ['auto_mapping' => false],
                ],
            ];

            if (\version_compare(InstalledVersions::getVersion('doctrine/doctrine-bundle') ?? '', '3.0', '>=')) {
                unset($doctrineConfig['dbal']['use_savepoints']);
                unset($doctrineConfig['orm']['auto_generate_proxy_classes']);
                unset($doctrineConfig['orm']['auto_mapping']);
                unset($doctrineConfig['orm']['controller_resolver']['auto_mapping']);
            } elseif (\PHP_VERSION_ID >= 80400 && \version_compare(InstalledVersions::getVersion('doctrine/orm') ?? '', '3.4', '>=')) {
                $doctrineConfig['orm']['enable_native_lazy_objects'] = true;
            }

            $c->loadFromExtension('doctrine', $doctrineConfig);

            $c->register(ChangeCascadePersistOnLoadClassMetadataListener::class)
                ->setAutowired(true)
                ->setAutoconfigured(true);
            $c->setAlias(PersistenceManager::class, '.zenstruck_foundry.persistence_manager')
                ->setPublic(true);
        }

        if (self::hasMongo()) {
            $c->loadFromExtension('doctrine_mongodb', [
                'connections' => [
                    'default' => ['server' => '%env(resolve:MONGO_URL)%'],
                ],
                'default_database' => 'mongo',
                'document_managers' => [
                    'default' => [
                        'auto_mapping' => true,
                        'mappings' => [
                            'Document' => [
                                'is_bundle' => false,
                                'type' => 'attribute',
                                'dir' => "{$this->baseFixturePath()}/Document",
                                'prefix' => 'Zenstruck\Foundry\Tests\Fixture\Document',
                                'alias' => 'Document',
                            ],
                            'Model' => [
                                'is_bundle' => false,
                                'type' => 'attribute',
                                'dir' => "{$this->baseFixturePath()}/Model",
                                'prefix' => 'Zenstruck\Foundry\Tests\Fixture\Model',
                                'alias' => 'Model',
                            ],
                        ],
                    ],
                ],
            ]);
        }

        $c->register('logger', NullLogger::class);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import(__DIR__.'/App/Controller/*.php', 'attribute');
    }

    protected function baseFixturePath(): string
    {
        return '%kernel.project_dir%/tests/Fixture';
    }
}
