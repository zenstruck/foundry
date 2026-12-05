<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Integration\ORM;

use PHPUnit\Framework\Attributes\RequiresEnvironmentVariable;
use PHPUnit\Framework\Attributes\Test;
use Zenstruck\Foundry\Persistence\DoctrineFactoryRepository;
use Zenstruck\Foundry\Persistence\PersistentObjectFactory;
use Zenstruck\Foundry\Tests\Fixture\Entity\GenericEntity;
use Zenstruck\Foundry\Tests\Fixture\Entity\Repository\GenericEntityRepository;
use Zenstruck\Foundry\Tests\Fixture\Factories\Entity\GenericEntityFactory;
use Zenstruck\Foundry\Tests\Integration\Persistence\GenericRepositoryDecoratorTestCase;

use function Zenstruck\Foundry\Persistence\repository;

#[RequiresEnvironmentVariable('DATABASE_URL')]
class GenericEntityRepositoryDecoratorTest extends GenericRepositoryDecoratorTestCase
{
    #[Test]
    public function can_call_find_by_with_multiple_values(): void
    {
        [$object1, $object2] = $this->factory()->sequence([['prop1' => 'foo'], ['prop1' => 'bar']])->create();

        $repository = repository($this->modelClass());

        $this->assertSame($object1, $repository->find(['prop1' => 'foo']));
        $this->assertSame($object2, $repository->find(['prop1' => 'bar']));

        $by = $repository->findBy(['prop1' => ['foo', 'bar']]);
        $this->assertSame([$object1, $object2], $by);
    }

    #[Test]
    public function forwards_calls_to_the_doctrine_repository(): void
    {
        $object = $this->factory()->create(['prop1' => 'foo']);

        /** @var DoctrineFactoryRepository<GenericEntity, GenericEntityRepository> $repository the annotation a factory would carry */
        $repository = repository($this->modelClass());

        $this->assertInstanceOf(DoctrineFactoryRepository::class, $repository);
        $this->assertInstanceOf(GenericEntityRepository::class, $repository->inner());
        $this->assertSame([$object], $repository->createQueryBuilder('e')->getQuery()->getResult());
    }

    protected function factory(): PersistentObjectFactory
    {
        return GenericEntityFactory::new();
    }
}
