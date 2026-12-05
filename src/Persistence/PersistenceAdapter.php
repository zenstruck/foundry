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

/**
 * Plugs a non-Doctrine storage (a DBAL connection, a search engine, a legacy DAO...) into Foundry.
 * One adapter serves every class it supports.
 *
 * Truncating, auto-refresh and Doctrine events are not available for these classes.
 *
 * @experimental
 */
interface PersistenceAdapter
{
    /**
     * @param class-string $class
     */
    public function supports(string $class): bool;

    /**
     * Once it returns, the object must be readable through find() and findBy().
     */
    public function save(object $object): void;

    public function delete(object $object): void;

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    public function find(string $class, mixed $id): ?object;

    /**
     * @template T of object
     *
     * @param class-string<T>                                  $class
     * @param array<string, mixed>                             $criteria
     * @param array<string, 'asc'|'desc'|'ASC'|'DESC'>|null $orderBy
     *
     * @return list<T>
     */
    public function findBy(string $class, array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array;

    /**
     * @param class-string         $class
     * @param array<string, mixed> $criteria
     *
     * @return int<0, max>
     */
    public function count(string $class, array $criteria = []): int;
}
