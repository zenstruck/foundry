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

namespace Zenstruck\Foundry\Tests\Fixture\Entity\EdgeCases\IndexedByUninitializedId;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Zenstruck\Foundry\Tests\Fixture\Model\Base;

#[ORM\Entity]
#[ORM\Table('indexed_by_uninitialized_id_parent')]
class ParentEntity extends Base
{
    /** @var Collection<string, Child> */
    #[ORM\OneToMany(targetEntity: Child::class, mappedBy: 'parent', indexBy: 'id')]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    /**
     * @return Collection<string, Child>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(Child $item): void
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
        }
    }

    public function removeItem(Child $item): void
    {
        $this->items->removeElement($item);
    }
}
