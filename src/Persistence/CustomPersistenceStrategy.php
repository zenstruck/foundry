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

use Zenstruck\Foundry\Persistence\Exception\ObjectCannotBeRefreshed;

/**
 * Serves the classes of every PersistenceAdapter, answering on their behalf what only an object
 * manager could: objects are written right away, never dirty, and never detached.
 *
 * @internal
 */
final class CustomPersistenceStrategy extends PersistenceStrategy
{
    /**
     * Objects saved or read through an adapter: the only identity Foundry knows them by.
     *
     * @var \WeakMap<object, true>
     */
    private \WeakMap $persisted;

    /**
     * @param iterable<PersistenceAdapter> $adapters
     */
    public function __construct(private readonly iterable $adapters)
    {
        $this->persisted = new \WeakMap();
    }

    public function supports(string $class): bool
    {
        return null !== $this->adapterFor($class, throw: false);
    }

    public function persist(object $object): void
    {
        // like an object manager, persisting a persisted object does nothing: the factory's root
        // object is both scheduled for insert and saved
        if (isset($this->persisted[$object])) {
            return;
        }

        $this->adapterFor($object::class)->save($object);
        $this->persisted[$object] = true;
    }

    public function find(string $class, mixed $id): ?object
    {
        return $this->track($this->adapterFor($class)->find($class, $id));
    }

    public function findBy(string $class, array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        $objects = $this->adapterFor($class)->findBy($class, $criteria, $orderBy, $limit, $offset);

        \array_map($this->track(...), $objects);

        return $objects;
    }

    public function count(string $class, array $criteria = []): int
    {
        return $this->adapterFor($class)->count($class, $criteria);
    }

    // ponytail: identity by instance, an object rebuilt outside Foundry is not recognized; add an
    // identity method to PersistenceAdapter if that turns out to matter
    public function isPersisted(object $object): bool
    {
        return isset($this->persisted[$object]);
    }

    public function contains(object $object): bool
    {
        return isset($this->persisted[$object]);
    }

    public function getIdentifierValues(object $object): array
    {
        throw new \LogicException(\sprintf('Foundry cannot read the identifier of "%s": it is persisted by a %s.', $object::class, PersistenceAdapter::class));
    }

    public function flush(string $class): void
    {
    }

    public function flushAll(): void
    {
    }

    public function transactional(callable $callback): mixed
    {
        return $callback();
    }

    public function remove(object $object): void
    {
        $this->adapterFor($object::class)->delete($object);
        unset($this->persisted[$object]);
    }

    public function truncate(string $class): void
    {
        throw new \LogicException(\sprintf('"%s" cannot be truncated: it is persisted by a %s.', $class, PersistenceAdapter::class));
    }

    public function disableDoctrineEvents(string $entityClass, array $disabledClasses): callable
    {
        throw new \LogicException(\sprintf('"%s" has no Doctrine events to disable: it is persisted by a %s.', $entityClass, PersistenceAdapter::class));
    }

    public function refresh(object $object): void
    {
        throw new ObjectCannotBeRefreshed(\sprintf('"%s" cannot be refreshed: it is persisted by a %s.', $object::class, PersistenceAdapter::class));
    }

    public function detach(object $object): void
    {
    }

    public function hasChanges(object $object): bool
    {
        return false;
    }

    public function supportsAutoRefresh(): bool
    {
        return false;
    }

    public function managedNamespaces(): array
    {
        return [];
    }

    public function embeddablePropertiesFor(object $object, string $owner): ?array
    {
        return null;
    }

    public function isEmbeddable(object $object): bool
    {
        return false;
    }

    public function isScheduledForInsert(object $object): bool
    {
        return false;
    }

    /**
     * @template T of object
     *
     * @param T|null $object
     *
     * @return T|null
     */
    private function track(?object $object): ?object
    {
        if ($object) {
            $this->persisted[$object] = true;
        }

        return $object;
    }

    /**
     * @param class-string $class
     *
     * @return ($throw is true ? PersistenceAdapter : PersistenceAdapter|null)
     */
    private function adapterFor(string $class, bool $throw = true): ?PersistenceAdapter
    {
        foreach ($this->adapters as $adapter) {
            if ($adapter->supports($class)) {
                return $adapter;
            }
        }

        return $throw ? throw new \LogicException(\sprintf('No %s supports "%s".', PersistenceAdapter::class, $class)) : null;
    }
}
