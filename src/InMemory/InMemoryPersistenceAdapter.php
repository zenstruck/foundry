<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\InMemory;

use Zenstruck\Foundry\Persistence\PersistenceAdapter;

use function Zenstruck\Foundry\get;

/**
 * Reads the in-memory repositories: their objects are already in memory, so filtering them all is free.
 *
 * @internal
 */
final class InMemoryPersistenceAdapter implements PersistenceAdapter
{
    public function __construct(private readonly InMemoryRepositoryRegistry $registry)
    {
    }

    public function supports(string $class): bool
    {
        return true;
    }

    public function save(object $object): void
    {
        $this->registry->get($object::class)->_save($object);
    }

    public function delete(object $object): void
    {
        throw new \LogicException(\sprintf('Objects of "%s" cannot be deleted in in-memory tests.', $object::class));
    }

    public function find(string $class, mixed $id): ?object
    {
        throw new \BadMethodCallException('find() is not supported in in-memory repositories. Use findBy() instead.');
    }

    public function findBy(string $class, array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        $results = \array_values(\array_filter(
            $this->registry->get($class)->_all(),
            static fn(object $o) => \array_all($criteria, static fn(mixed $criterion, string $key) => get($o, $key) === $criterion),
        ));

        if ($orderBy) {
            if (\count($orderBy) > 1) {
                throw new \InvalidArgumentException('Order by multiple fields is not supported.');
            }

            $field = \array_key_first($orderBy);

            'asc' === \mb_strtolower($orderBy[$field])
                ? \usort($results, static fn(object $a, object $b) => get($a, $field) <=> get($b, $field))
                : \usort($results, static fn(object $a, object $b) => get($b, $field) <=> get($a, $field));
        }

        return \array_slice($results, $offset ?? 0, $limit);
    }

    public function count(string $class, array $criteria = []): int
    {
        return \count($this->findBy($class, $criteria));
    }
}
