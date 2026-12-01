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

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder;
use Zenstruck\Foundry\Persistence\PersistenceAdapter;

/**
 * One table per class, one column per public property, an auto-incremented "id".
 */
final class DbalPersistenceAdapter implements PersistenceAdapter
{
    private const TABLES = [
        Widget::class => 'CREATE TABLE widget (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255) NOT NULL, price INTEGER NOT NULL)',
        Gadget::class => 'CREATE TABLE gadget (id INTEGER PRIMARY KEY AUTOINCREMENT, label VARCHAR(255) NOT NULL)',
    ];

    public function __construct(public readonly Connection $connection)
    {
        \array_map($connection->executeStatement(...), self::TABLES);
    }

    public function supports(string $class): bool
    {
        return isset(self::TABLES[$class]);
    }

    public function save(object $object): void
    {
        $this->connection->insert(self::table($object::class), \array_filter(\get_object_vars($object), static fn(mixed $v) => null !== $v));
        $object->id = (int) $this->connection->lastInsertId(); // @phpstan-ignore property.notFound
    }

    public function delete(object $object): void
    {
        $this->connection->delete(self::table($object::class), ['id' => $object->id]); // @phpstan-ignore property.notFound
    }

    public function find(string $class, mixed $id): ?object
    {
        return $this->findBy($class, ['id' => $id])[0] ?? null;
    }

    public function findBy(string $class, array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        $query = $this->query($class, $criteria)->select('*')->setMaxResults($limit)->setFirstResult($offset ?? 0);

        foreach ($orderBy ?? [] as $field => $direction) {
            $query->addOrderBy($field, $direction);
        }

        return \array_values(\array_map(static function(array $row) use ($class): object {
            $object = new $class();

            foreach ($row as $column => $value) {
                $object->{$column} = $value;
            }

            return $object;
        }, $query->fetchAllAssociative()));
    }

    public function count(string $class, array $criteria = []): int
    {
        $count = $this->query($class, $criteria)->select('COUNT(*)')->fetchOne();
        \assert(\is_int($count) && $count >= 0);

        return $count;
    }

    /**
     * @param class-string         $class
     * @param array<string, mixed> $criteria
     */
    private function query(string $class, array $criteria): QueryBuilder
    {
        $query = $this->connection->createQueryBuilder()->from(self::table($class));

        foreach ($criteria as $field => $value) {
            $query->andWhere("{$field} = :{$field}")->setParameter($field, $value);
        }

        return $query;
    }

    /**
     * @param class-string $class
     */
    private static function table(string $class): string
    {
        return \strtolower((new \ReflectionClass($class))->getShortName());
    }
}
