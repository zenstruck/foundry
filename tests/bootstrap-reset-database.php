<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Symfony\Component\Filesystem\Filesystem;
use Zenstruck\Foundry\Tests\Fixture\FoundryTestKernel;
use Zenstruck\Foundry\Tests\Fixture\ResetDatabase\ResetDatabaseTestKernel;

use function Zenstruck\Foundry\application;
use function Zenstruck\Foundry\runCommand;

if (!FoundryTestKernel::usesMigrations()) {
    return;
}

$fs = new Filesystem();

$fs->mkdir(__DIR__.'/../var/cache/Migrations');

$kernel = new ResetDatabaseTestKernel('test', true);
$kernel->boot();

$application = application($kernel);

runCommand($application, 'doctrine:database:drop --if-exists --force', canFail: true);
runCommand($application, 'doctrine:database:create', canFail: true);

// the first configuration file holds the schema migrations, the next ones hold hand-written migrations
$configuration = ($file = ResetDatabaseTestKernel::migrationFiles()[0] ?? null) ? '--configuration '.\getcwd()."/{$file}" : '';
runCommand($application, "doctrine:migrations:diff {$configuration}");
runCommand($application, 'doctrine:database:drop --force', canFail: true);

$kernel->shutdown();
