<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Persistence;

use Doctrine\Persistence\ObjectRepository;
use Zenstruck\Foundry\Configuration;

/**
 * The repository of a Doctrine entity or document: forwards to the methods of its Doctrine repository.
 * Annotate a factory with `@method static DoctrineFactoryRepository<User, UserRepository> repository()`
 * to type them.
 *
 * @template T of object
 * @template R of ObjectRepository<T>
 * @extends FactoryRepository<T>
 * @mixin R
 */
final class DoctrineFactoryRepository extends FactoryRepository
{
    /**
     * @param mixed[] $arguments
     */
    public function __call(string $name, array $arguments): mixed
    {
        return $this->inner()->{$name}(...$arguments);
    }

    /**
     * @return R
     */
    public function inner(): ObjectRepository
    {
        $strategy = Configuration::instance()->persistence()->strategyFor($this->class);
        \assert($strategy instanceof DoctrinePersistenceStrategy);

        return $strategy->objectManagerFor($this->class)->getRepository($this->class); // @phpstan-ignore return.type
    }
}
