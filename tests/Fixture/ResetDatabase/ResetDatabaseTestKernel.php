<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Fixture\ResetDatabase;

use Doctrine\Bundle\MigrationsBundle\DoctrineMigrationsBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Zenstruck\Foundry\ORM\ResetDatabase\ResetDatabaseMode;
use Zenstruck\Foundry\Tests\Fixture\FoundryTestKernel;
use Zenstruck\Foundry\Tests\Fixture\Stories\GlobalInvokableService;
use Zenstruck\Foundry\Tests\Fixture\Stories\GlobalStory;

/**
 * @author Nicolas PHILIPPE <nikophil@gmail.com>
 */
final class ResetDatabaseTestKernel extends FoundryTestKernel
{
    public function registerBundles(): iterable
    {
        yield from parent::registerBundles();

        if (FoundryTestKernel::usesMigrations()) {
            yield new DoctrineMigrationsBundle();
        }
    }

    /**
     * @return list<string>
     */
    public static function migrationFiles(): array
    {
        $files = \array_filter(\explode(',', (string) \getenv('MIGRATION_CONFIGURATION_FILES')));

        foreach ($files as $file) {
            if (!\file_exists($file)) {
                throw new \InvalidArgumentException("Migration configuration file \"{$file}\" does not exist.");
            }
        }

        return \array_values($files);
    }

    public static function usesSqlite(): bool
    {
        return \str_starts_with((string) \getenv('DATABASE_URL'), 'sqlite:');
    }

    protected function configureContainer(ContainerConfigurator $configurator, LoaderInterface $loader, ContainerBuilder $c): void
    {
        parent::configureContainer($configurator, $loader, $c);

        $c->loadFromExtension('zenstruck_foundry', [
            'persistence' => ['flush_once' => true],
            'enable_auto_refresh_with_lazy_objects' => self::usePHP84LazyObjects(),
            'global_state' => [
                GlobalStory::class,
                GlobalInvokableService::class,
            ],
            'orm' => [
                'reset' => self::resetConfiguration(),
            ],
        ]);

        if (FoundryTestKernel::usesMigrations() && !self::migrationFiles()) {
            // if no configuration file was given in Foundry's config, let's use the main one as default.
            $c->loadFromExtension(
                'doctrine_migrations',
                include __DIR__.'/migration-configs/migration-configuration.php'
            );
        }

        $c->register(GlobalInvokableService::class);

        $c->register(DoctrineMiddleware::class)
            ->setAutowired(true)
            ->setAutoconfigured(true);

        if (self::hasORM()) {
            $c->register(OrmResetterDecorator::class)->setAutowired(true)->setAutoconfigured(true);
        }

        if (self::hasMongo()) {
            $c->register(MongoResetterDecorator::class)->setAutowired(true)->setAutoconfigured(true);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private static function resetConfiguration(): array
    {
        if (self::usesAutoResetMode()) {
            return ['mode' => ResetDatabaseMode::AUTO];
        }

        if (!FoundryTestKernel::usesMigrations()) {
            return ['mode' => ResetDatabaseMode::SCHEMA];
        }

        return [
            'mode' => ResetDatabaseMode::MIGRATE,
            'migrations' => [
                'configurations' => self::migrationFiles(),
            ],
        ];
    }
}
