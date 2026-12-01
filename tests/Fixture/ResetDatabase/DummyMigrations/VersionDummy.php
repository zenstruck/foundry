<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Fixture\ResetDatabase\DummyMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class VersionDummy extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Dummy migration to test migration reset with multiple configuration files.';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('INSERT INTO address (city) VALUES (\'city\')');
    }
}
