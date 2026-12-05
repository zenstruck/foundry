<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Zenstruck\Foundry\Tests\Fixture\PersistenceAdapter;

use Zenstruck\Foundry\Story;
use Zenstruck\Foundry\Tests\Fixture\Entity\GenericEntity;
use Zenstruck\Foundry\Tests\Fixture\Factories\Entity\GenericEntityFactory;

use function Zenstruck\Foundry\Persistence\persistent_factory;

/**
 * @method static Widget        widget()
 * @method static GenericEntity entity()
 */
final class WidgetAndEntityStory extends Story
{
    public function build(): void
    {
        $this->addState('widget', persistent_factory(Widget::class)->create(['name' => 'foo', 'price' => 10]));
        $this->addState('entity', GenericEntityFactory::createOne(['prop1' => 'foo']));
    }
}
