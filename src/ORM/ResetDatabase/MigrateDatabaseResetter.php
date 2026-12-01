<?php

declare(strict_types=1);

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\ORM\ResetDatabase;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpKernel\RebootableInterface;

use function Zenstruck\Foundry\application;
use function Zenstruck\Foundry\runCommand;

/**
 * @internal
 * @author Nicolas PHILIPPE <nikophil@gmail.com>
 */
final class MigrateDatabaseResetter extends BaseOrmResetter
{
    /**
     * @param list<string> $configurations
     */
    public function __construct(
        private readonly array $configurations,
        Registry $registry,
        array $managers,
        array $connections,
    ) {
        parent::__construct($registry, $managers, $connections);
    }

    public function resetBeforeFirstTest(KernelInterface $kernel): void
    {
        $this->resetWithMigration($kernel);
    }

    public function doResetBeforeEachTest(KernelInterface $kernel): void
    {
        $this->resetWithMigration($kernel);
    }

    private function resetWithMigration(KernelInterface $kernel): void
    {
        $application = application($kernel);

        $this->dropAndResetDatabase($application);

        if (!$this->configurations) {
            runCommand($application, 'doctrine:migrations:migrate');

            return;
        }

        foreach ($this->configurations as $configuration) {
            runCommand(application($kernel), "doctrine:migrations:migrate --configuration={$configuration}");

            if (\count($this->configurations) > 1) {
                // doctrine/migrations' DependencyFactory keeps the configuration of its first command
                self::reboot($kernel);
            }
        }
    }

    private static function reboot(KernelInterface $kernel): void
    {
        if (!$kernel instanceof RebootableInterface) {
            throw new \InvalidArgumentException('Kernel should be rebootable to reset the database with several migration configurations.');
        }

        $kernel->reboot(null);
    }
}
