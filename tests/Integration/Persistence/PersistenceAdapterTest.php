<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Integration\Persistence;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;
use Zenstruck\Foundry\Attribute\WithStory;
use Zenstruck\Foundry\Tests\Fixture\Factories\Entity\GenericEntityFactory;
use Zenstruck\Foundry\Persistence\Exception\ObjectCannotBeRefreshed;
use Zenstruck\Foundry\Tests\Fixture\FoundryTestKernel;
use Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter\DbalPersistenceAdapter;
use Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter\Gadget;
use Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter\PersistenceAdapterTestKernel;
use Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter\Widget;
use Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter\WidgetAndEntityStory;
use Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter\WidgetStory;

use function Zenstruck\Foundry\Persistence\assert_not_persisted;
use function Zenstruck\Foundry\Persistence\assert_persisted;
use function Zenstruck\Foundry\Persistence\delete;
use function Zenstruck\Foundry\Persistence\persistent_factory;
use function Zenstruck\Foundry\Persistence\refresh;
use function Zenstruck\Foundry\Persistence\repository;

/**
 * Runs in every permutation, including the one without any Doctrine bundle.
 */
#[ResetDatabase]
final class PersistenceAdapterTest extends KernelTestCase
{
    #[Test]
    public function it_writes_through_the_adapter(): void
    {
        $widget = persistent_factory(Widget::class, ['name' => 'foo', 'price' => 10])->create();

        self::assertSame(1, $widget->id);
        self::assertSame(
            [['id' => 1, 'name' => 'foo', 'price' => 10]],
            self::adapter()->connection->fetchAllAssociative('SELECT * FROM widget'),
        );
        assert_persisted($widget);
    }

    #[Test]
    public function one_adapter_serves_several_classes(): void
    {
        persistent_factory(Widget::class, ['name' => 'foo', 'price' => 10])->create();
        persistent_factory(Gadget::class, ['label' => 'bar'])->many(2)->create();

        repository(Widget::class)->assert()->count(1);
        repository(Gadget::class)->assert()->count(2);
    }

    #[Test]
    public function it_reads_through_the_adapter(): void
    {
        $factory = persistent_factory(Widget::class, ['name' => 'foo']);
        $factory->sequence([['price' => 10], ['price' => 20], ['price' => 20, 'name' => 'bar']])->create();

        $repository = repository(Widget::class);

        // read back from the database, not the created instances
        self::assertSame('foo', $repository->find(1)?->name);
        self::assertNull($repository->find(4));
        self::assertSame(['foo', 'bar'], \array_map(static fn(Widget $w) => $w->name, $repository->findBy(['price' => 20])));
        self::assertSame('bar', $repository->findOneBy(['name' => 'bar'])?->name);
        self::assertSame(2, $repository->count(['price' => 20]));
        self::assertSame(1, $repository->firstOrFail()->id);
        self::assertSame(3, $repository->lastOrFail()->id);
        self::assertSame(20, $repository->random(['price' => 20])->price);
        self::assertCount(3, $repository->findAll());
        assert_persisted($repository->find(2) ?? self::fail());
    }

    #[Test]
    public function it_runs_next_to_doctrine(): void
    {
        if (!FoundryTestKernel::hasORM()) {
            self::markTestSkipped('Doctrine ORM is disabled.');
        }

        $entity = GenericEntityFactory::createOne();
        $widget = persistent_factory(Widget::class, ['name' => 'foo', 'price' => 10])->create();

        GenericEntityFactory::assert()->count(1);
        repository(Widget::class)->assert()->count(1);
        assert_persisted($entity);
        assert_persisted($widget);
    }

    #[Test]
    public function it_deletes_through_the_adapter(): void
    {
        $widget = persistent_factory(Widget::class, ['name' => 'foo', 'price' => 10])->create();

        delete($widget);

        repository(Widget::class)->assert()->empty();
        assert_not_persisted($widget);
    }

    #[Test]
    #[WithStory(WidgetStory::class)]
    public function it_loads_a_story(): void
    {
        repository(Widget::class)->assert()->count(2);
        self::assertSame('foo', WidgetStory::foo()->name);
        assert_persisted(WidgetStory::foo());
        self::assertCount(2, WidgetStory::getPool('pool'));
        self::assertInstanceOf(Widget::class, WidgetStory::getRandom('pool'));
    }

    #[Test]
    public function it_loads_a_story_next_to_doctrine(): void
    {
        if (!FoundryTestKernel::hasORM()) {
            self::markTestSkipped('Doctrine ORM is disabled.');
        }

        WidgetAndEntityStory::load();

        repository(Widget::class)->assert()->count(1);
        GenericEntityFactory::assert()->count(1);
        self::assertSame('foo', WidgetAndEntityStory::widget()->name);
        self::assertSame('foo', WidgetAndEntityStory::entity()->getProp1());
        assert_persisted(WidgetAndEntityStory::widget());
        assert_persisted(WidgetAndEntityStory::entity());
    }

    #[Test]
    public function it_cannot_refresh(): void
    {
        $widget = persistent_factory(Widget::class, ['name' => 'foo', 'price' => 10])->create();

        $this->expectException(ObjectCannotBeRefreshed::class);
        $this->expectExceptionMessage('cannot be refreshed');

        refresh($widget);
    }

    protected static function getKernelClass(): string
    {
        return PersistenceAdapterTestKernel::class;
    }

    private static function adapter(): DbalPersistenceAdapter
    {
        $adapter = self::getContainer()->get(DbalPersistenceAdapter::class);
        \assert($adapter instanceof DbalPersistenceAdapter);

        return $adapter;
    }
}
