<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Test\Behat\Tests\Fixture\Factories;

use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;
use Zenstruck\Foundry\Test\Behat\Attribute\FactoryShortName;
use Zenstruck\Foundry\Tests\Fixture\Entity\WithUidColumn;

/**
 * @extends PersistentObjectFactory<WithUidColumn>
 */
#[FactoryShortName(shortName: 'entity with uid columns', pluralName: 'entities with uid columns')]
final class WithUidColumnFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return WithUidColumn::class;
    }

    protected function defaults(): array
    {
        return ['guid' => Uuid::v4()->toRfc4122(), 'uuid' => Uuid::v7(), 'ulid' => new Ulid()];
    }
}
