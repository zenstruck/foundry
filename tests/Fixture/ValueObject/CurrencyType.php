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

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\StringType;

final class CurrencyType extends StringType
{
    public const NAME = 'currency';

    public function convertToPHPValue($value, AbstractPlatform $platform): ?Currency
    {
        return match (true) {
            null === $value => null,
            \is_string($value) => new Currency($value),
            default => throw new \InvalidArgumentException('Expected a string or null.'),
        };
    }

    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?string
    {
        return match (true) {
            null === $value => null,
            $value instanceof Currency => $value->code,
            default => throw new \InvalidArgumentException('Expected a Currency or null.'),
        };
    }

    public function getName(): string
    {
        return self::NAME;
    }
}
