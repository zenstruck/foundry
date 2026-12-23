<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Tests\Fixture\ValueObject;

final class Currency
{
    public function __construct(public readonly string $code)
    {
        if (!\preg_match('/^[A-Z]{3}$/', $code)) {
            throw new \InvalidArgumentException("Invalid currency code \"{$code}\".");
        }
    }
}
