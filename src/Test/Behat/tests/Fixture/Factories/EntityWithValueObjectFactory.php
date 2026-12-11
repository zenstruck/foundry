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

use Zenstruck\Foundry\Persistence\PersistentObjectFactory;
use Zenstruck\Foundry\Test\Behat\Attribute\FactoryShortName;
use Zenstruck\Foundry\Tests\Fixture\Entity\EntityWithValueObject;
use Zenstruck\Foundry\Tests\Fixture\ValueObject\Currency;

/**
 * @extends PersistentObjectFactory<EntityWithValueObject>
 */
#[FactoryShortName(shortName: 'entity with value object', pluralName: 'entities with value object')]
final class EntityWithValueObjectFactory extends PersistentObjectFactory
{
    public static function class(): string
    {
        return EntityWithValueObject::class;
    }

    protected function defaults(): array
    {
        return ['currency' => new Currency('EUR')];
    }
}
