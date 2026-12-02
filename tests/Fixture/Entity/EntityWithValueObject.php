<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Fixture\Entity;

use Doctrine\ORM\Mapping as ORM;
use Zenstruck\Foundry\Tests\Fixture\Model\Base;
use Zenstruck\Foundry\Tests\Fixture\ValueObject\Currency;
use Zenstruck\Foundry\Tests\Fixture\ValueObject\CurrencyType;

#[ORM\Entity]
class EntityWithValueObject extends Base
{
    #[ORM\Column(type: CurrencyType::NAME, length: 3)]
    public Currency $currency;

    #[ORM\Column(type: CurrencyType::NAME, length: 3, nullable: true)]
    public ?Currency $secondaryCurrency = null;

    public function __construct(Currency $currency)
    {
        $this->currency = $currency;
    }
}
