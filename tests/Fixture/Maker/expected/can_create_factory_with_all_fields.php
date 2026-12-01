<?php

namespace App\Factory;

use Zenstruck\Foundry\Persistence\DoctrineFactoryRepository;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;
use Zenstruck\Foundry\Tests\Fixture\Entity\GenericEntity;
use Zenstruck\Foundry\Tests\Fixture\Entity\Repository\GenericEntityRepository;
use Zenstruck\Foundry\Tests\Fixture\IntBackedEnum;
use Zenstruck\Foundry\Tests\Fixture\StringBackedEnum;

/**
 * @extends PersistentObjectFactory<GenericEntity>
 *
 * @method static DoctrineFactoryRepository<GenericEntity, GenericEntityRepository> repository()
 */
final class GenericEntityFactory extends PersistentObjectFactory
{
    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
     *
     * @todo inject services if required
     */
    public function __construct()
    {
    }

    #[\Override]
    public static function class(): string
    {
        return GenericEntity::class;
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#model-factories
     *
     * @todo add your default values here
     */
    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            'bool' => self::faker()->optional()->boolean(),
            'date' => self::faker()->optional()->passthrough(\DateTimeImmutable::createFromMutable(self::faker()->dateTime())),
            'dateMutable' => self::faker()->optional()->dateTime(),
            'float' => self::faker()->optional()->randomFloat(),
            'intEnum' => self::faker()->optional()->randomElement(IntBackedEnum::cases()),
            'prop1' => self::faker()->text(),
            'propInteger' => self::faker()->randomNumber(),
            'stringEnum' => self::faker()->optional()->randomElement(StringBackedEnum::cases()),
        ];
    }

    /**
     * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
     */
    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(GenericEntity $genericEntity): void {})
        ;
    }
}
