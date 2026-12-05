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

use function Zenstruck\Foundry\Persistence\persistent_factory;

/**
 * @method static Widget foo()
 */
final class WidgetStory extends Story
{
    public function build(): void
    {
        $this->addState('foo', persistent_factory(Widget::class)->create(['name' => 'foo', 'price' => 10]), 'pool');
        $this->addToPool('pool', persistent_factory(Widget::class)->create(['name' => 'bar', 'price' => 20]));
    }
}
