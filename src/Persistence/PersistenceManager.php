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

use Doctrine\Persistence\Mapping\ClassMetadata;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Persistence\ObjectRepository;
use Zenstruck\Foundry\Configuration;
use Zenstruck\Foundry\Exception\PersistenceNotAvailable;
use Zenstruck\Foundry\Object\Hydrator;
use Zenstruck\Foundry\ORM\AbstractORMPersistenceStrategy;
use Zenstruck\Foundry\ORM\DoctrineOrmVersionGuesser;
use Zenstruck\Foundry\Persistence\Exception\NoPersistenceStrategy;
use Zenstruck\Foundry\Persistence\Exception\ObjectHasUnsavedChanges;
use Zenstruck\Foundry\Persistence\Exception\ObjectNoLongerExist;
use Zenstruck\Foundry\Persistence\Exception\RefreshObjectFailed;
use Zenstruck\Foundry\Persistence\Relationship\RelationshipMetadata;
use Zenstruck\Foundry\Persistence\ResetDatabase\ResetDatabaseManager;

/**
 * @author Kevin Bond <kevinbond@gmail.com>
 *
 * @internal
 *
 * @final not final only to be mockable in tests
 */
class PersistenceManager implements IdentifierResolver
{
    private bool $flush = true;
    private bool $persist = true;

    /** @var list<callable():bool> */
    private array $afterPersistCallbacks = [];

    /** @var array<int, object> objects awaiting an object manager persist, in creation order */
    private array $pendingForInsert = [];

    /**
     * @param iterable<PersistenceStrategy> $strategies
     */
    public function __construct(
        private iterable $strategies,
        private ResetDatabaseManager $resetDatabaseManager,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->persist;
    }

    public function disablePersisting(): void
    {
        $this->persist = false;
    }

    public function enablePersisting(): void
    {
        $this->persist = true;
    }

    /**
     * @template T of object
     *
     * @param T $object
     *
     * @return T
     */
    public function save(object $object): object
    {
        if ($object instanceof Proxy) {
            return $object->_save();
        }

        $this->persistScheduled();

        $om = $this->strategyFor($object::class)->objectManagerFor($object::class);
        $om->persist($object);
        $this->flush($om);

        $shouldFlush = $this->callPostPersistCallbacks();

        if ($shouldFlush) {
            $this->flush($om);
        }

        return $object;
    }

    /**
     * @template T of object
     *
     * @param T                     $object
     * @param list<callable():bool> $afterPersistCallbacks
     *
     * @return T
     */
    public function scheduleForInsert(object $object, array $afterPersistCallbacks = []): object
    {
        if ($object instanceof Proxy) {
            $object = ProxyGenerator::unwrap($object);
        }

        $this->pendingForInsert[\spl_object_id($object)] ??= $object;

        $this->afterPersistCallbacks = [...$this->afterPersistCallbacks, ...$afterPersistCallbacks];

        return $object;
    }

    /**
     * Persists all scheduled objects, in creation order. Doing this only once the whole
     * object graph is instantiated and wired guarantees lifecycle events (eg: "pre persist")
     * never observe half-built objects.
     */
    public function persistScheduled(): void
    {
        // a "pre persist" listener may schedule new objects: keep draining until empty
        while ($this->pendingForInsert) {
            $object = \array_shift($this->pendingForInsert);
            $this->strategyFor($object::class)->objectManagerFor($object::class)->persist($object);
        }
    }

    public function discardScheduled(): void
    {
        $this->pendingForInsert = [];
    }

    /**
     * @template T
     *
     * @param callable():T $callback
     *
     * @return T
     */
    public function transactional(callable $callback): mixed
    {
        foreach ($this->strategies as $strategy) {
            $callback = static fn() => $strategy->transactional($callback);
        }

        return $callback();
    }

    /**
     * @template T
     *
     * @param callable():T $callback
     *
     * @return T
     */
    public function flushAfter(callable $callback): mixed
    {
        $this->flush = false;

        $result = $callback();

        $this->flush = true;

        $this->persistScheduled();
        $this->flushAllStrategies();

        $callbacksCalled = $this->callPostPersistCallbacks();

        if ($callbacksCalled) {
            $this->flushAllStrategies();
        }

        return $result;
    }

    /**
     * Creates and flushes objects batch per batch, clearing the object managers in between,
     * so that memory usage stays constant whatever the number of objects to create.
     *
     * @param iterable<callable():object> $creators consumed lazily: an object is created only when its turn comes
     */
    public function flushInBatches(int $batchSize, iterable $creators): void
    {
        if ($batchSize < 1) {
            throw new \InvalidArgumentException('Batch size must be at least 1.');
        }

        if (!$this->flush) {
            throw new \LogicException('flushInBatches() cannot be used inside flush_after().');
        }

        $this->flush = false;
        $count = 0;

        try {
            foreach ($creators as $create) {
                $create(); // the created object is deliberately not kept

                if (0 === ++$count % $batchSize) {
                    $this->flushBatch();
                }
            }

            if (0 !== $count % $batchSize) {
                $this->flushBatch();
            }
        } finally {
            $this->flush = true;
        }
    }

    public function flush(ObjectManager $om): void
    {
        if ($this->flush) {
            $om->flush();
        }
    }

    /**
     * @template T of object
     *
     * @param T                         $object
     * @param array<string, mixed>      $id
     * @param array<string, mixed>|null $snapshot properties captured with an `(array)` cast before the
     *                                            object's state was destroyed by resetAsLazyGhost()
     */
    public function autorefresh(object $object, array $id, ?array $snapshot = null): void
    {
        $strategy = $this->strategyFor($object::class);
        $om = $strategy->objectManagerFor($object::class);

        if ($id) {
            try {
                $om->refresh($object);

                if ($this->getIdentifierValues($object)) {
                    // no identifier values means the object no longer exists
                    return;
                }
            } catch (\Throwable) {
            }

            // let's detach the object, in order to prevent Doctrine cache
            $om->detach($object);
            if ($refreshedObject = $om->find($object::class, $id)) {
                if (!DoctrineOrmVersionGuesser::isOrmV3()) {
                    $this->refresh($refreshedObject, canThrow: false);
                }

                if (null !== $snapshot) {
                    // Doctrine does not hydrate unmapped properties: keep their previous values, as refresh() does.
                    // Only those: a readonly property restored from the snapshot could not be hydrated afterwards
                    Hydrator::hydrateFromSnapshot($object, \array_diff_key($snapshot, (array) $refreshedObject));
                }

                Hydrator::hydrateFromOtherObject($object, $refreshedObject);

                return;
            }
        }

        // the object no longer exists in the database: it was deleted or rolled back
        $om->detach($object);

        if (null !== $snapshot) {
            // the object's state was destroyed by resetAsLazyGhost(): restore its previous values
            Hydrator::hydrateFromSnapshot($object, $snapshot);
        }
    }

    /**
     * Swap a detached object for its managed instance. A managed object is returned as-is.
     *
     * @template T of object
     *
     * @param T $object
     *
     * @return T
     */
    public function reattach(object $object): object
    {
        $strategy = $this->strategyFor($object::class);

        if ($strategy->contains($object)) {
            return $object;
        }

        $id = $strategy->getIdentifierValues($object);

        return ($id ? $strategy->objectManagerFor($object::class)->find($object::class, $id) : null) ?? $object;
    }

    /**
     * @template T of object
     *
     * @param T $object
     *
     * @return T
     *
     * @throws RefreshObjectFailed
     */
    public function refresh(object &$object, bool $canThrow = true): object
    {
        if (!$this->flush) {
            return $object;
        }

        if ($object instanceof Proxy) {
            return $object->_refresh();
        }

        if (
            \PHP_VERSION_ID >= 80400
            && ($reflector = new \ReflectionClass($object))->isUninitializedLazyObject($object)
        ) {
            /** @var T $object */
            $object = $reflector->initializeLazyObject($object);
        }

        $strategy = $this->strategyFor($object::class);

        if ($strategy->isEmbeddable($object)) {
            return $object;
        }

        if ($strategy->hasChanges($object)) {
            if (!$canThrow) {
                return $object;
            }

            throw new ObjectHasUnsavedChanges($object::class);
        }

        $om = $strategy->objectManagerFor($object::class);

        if ($strategy->contains($object)) {
            try {
                $om->refresh($object);
            } catch (\LogicException|\Error) {
                // prevent entities/documents with readonly properties to create an error
                // LogicException is for ORM / Error is for ODM
                // @see https://github.com/doctrine/orm/issues/9505
            }

            return $object;
        }

        $objectFromDB = $this->reattach($object);

        if ($objectFromDB === $object) {
            // reattach() could not find a managed instance: the object no longer exists
            if (!$canThrow) {
                return $object;
            }

            throw new ObjectNoLongerExist($object);
        }

        return $object = $objectFromDB;
    }

    public function isPersisted(object $object): bool
    {
        if ($object instanceof Proxy) {
            $object = $object->_real(withAutoRefresh: false);
        }

        if (
            \PHP_VERSION_ID >= 80400
            && ($reflector = new \ReflectionClass($object))->isUninitializedLazyObject($object)
        ) {
            /** @var object $object */
            $object = $reflector->initializeLazyObject($object);
        }

        $persistenceStrategy = $this->strategyFor($object::class);

        // prevents doctrine to use its cache and think the object is persisted
        if ($persistenceStrategy->isScheduledForInsert($object)) {
            return false;
        }

        if ($object instanceof Proxy) {
            $object = ProxyGenerator::unwrap($object);
        }

        $om = $persistenceStrategy->objectManagerFor($object::class);
        $id = $persistenceStrategy->getIdentifierValues($object);

        return $id && null !== $om->find($object::class, $id);
    }

    /**
     * @template T of object
     *
     * @param T $object
     *
     * @return T
     */
    public function delete(object $object): object
    {
        if ($object instanceof Proxy) {
            return $object->_delete();
        }

        if (
            \PHP_VERSION_ID >= 80400
            && ($reflector = new \ReflectionClass($object))->isUninitializedLazyObject($object)
        ) {
            /** @var T $object */
            $object = $reflector->initializeLazyObject($object);
        }

        // Doctrine cannot remove a detached object
        $object = $this->reattach($object);

        $om = $this->strategyFor($object::class)->objectManagerFor($object::class);
        $om->remove($object);
        $this->flush($om);

        return $object;
    }

    /**
     * @param class-string $class
     */
    public function truncate(string $class): void
    {
        $class = ProxyGenerator::unwrap($class);

        $this->strategyFor($class)->truncate($class);
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return ObjectRepository<T>
     */
    public function repositoryFor(string $class): ObjectRepository
    {
        $class = ProxyGenerator::unwrap($class);

        return $this->strategyFor($class)->objectManagerFor($class)->getRepository($class);
    }

    /**
     * @param class-string $parent
     * @param class-string $child
     */
    public function bidirectionalRelationshipMetadata(string $parent, string $child, string $field): ?RelationshipMetadata
    {
        $parent = ProxyGenerator::unwrap($parent);
        $child = ProxyGenerator::unwrap($child);

        try {
            return $this->strategyFor($parent)->bidirectionalRelationshipMetadata($parent, $child, $field);
        } catch (NoPersistenceStrategy) {
            // ie: in-memory objects in a kernel without their persistence strategy
            return null;
        }
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $class
     * @return ClassMetadata<T>
     */
    public function metadataFor(string $class): ClassMetadata
    {
        return $this->strategyFor($class)->classMetadata($class);
    }

    /**
     * @return iterable<ClassMetadata<object>>
     */
    public function allMetadata(): iterable
    {
        foreach ($this->strategies as $strategy) {
            foreach ($strategy->objectManagers() as $objectManager) {
                yield from $objectManager->getMetadataFactory()->getAllMetadata();
            }
        }
    }

    /**
     * @return list<string>
     */
    public function managedNamespaces(): array
    {
        $namespaces = [];

        foreach ($this->strategies as $strategy) {
            $namespaces[] = $strategy->managedNamespaces();
        }

        return \array_values(\array_unique(\array_merge(...$namespaces)));
    }

    /**
     * @param class-string $owner
     *
     * @return array<string,mixed>|null
     */
    public function embeddablePropertiesFor(object $object, string $owner): ?array
    {
        $owner = ProxyGenerator::unwrap($owner);

        try {
            return $this->strategyFor($owner)->embeddablePropertiesFor(ProxyGenerator::unwrap($object), $owner);
        } catch (NoPersistenceStrategy) {
            return null;
        }
    }

    /**
     * @param class-string $class
     */
    public function registerPreFlushGhostInitializer(string $class): void
    {
        try {
            $this->strategyFor($class)->registerPreFlushGhostInitializer($class);
        } catch (NoPersistenceStrategy) {
            // ie: tracked objects in a kernel without their persistence strategy
        }
    }

    public function hasPersistenceFor(object $object): bool
    {
        try {
            $strategy = $this->strategyFor($object::class);

            return !$strategy->isEmbeddable($object);
        } catch (NoPersistenceStrategy) {
            return false;
        }
    }

    public function resetDatabaseManager(): ResetDatabaseManager
    {
        return $this->resetDatabaseManager;
    }

    /**
     * @return array<string, mixed>
     */
    public function getIdentifierValues(object $object): array
    {
        return $this->strategyFor($object::class)->getIdentifierValues($object);
    }

    /**
     * @param class-string $class
     *
     * @return list<string>
     */
    public function getIdentifierFields(string $class): array
    {
        return \array_values($this->metadataFor($class)->getIdentifier());
    }

    public static function isOrmOnly(): bool
    {
        static $isOrmOnly = null;

        return $isOrmOnly ??= (static function(): bool {
            try {
                $strategies = \iterator_to_array(Configuration::instance()->persistence()->strategies);
            } catch (PersistenceNotAvailable) {
                $strategies = [];
            }

            return 1 === \count($strategies) && $strategies[0] instanceof AbstractORMPersistenceStrategy;
        })();
    }

    /**
     * Removes the given Doctrine listeners immediately and returns a restorer closure.
     *
     * @param class-string       $entityClass
     * @param list<class-string> $disabledClasses [] = all, [Foo::class] = specific
     *
     * @return callable():void
     */
    public function disableDoctrineEvents(string $entityClass, array $disabledClasses): callable
    {
        if (!$this->flush) {
            throw new \LogicException('withoutDoctrineEvents() cannot be used inside flush_after().');
        }

        return $this->strategyFor($entityClass)->disableDoctrineEvents($entityClass, $disabledClasses);
    }

    private function flushBatch(): void
    {
        $this->flush = true;

        try {
            $this->persistScheduled();
            $this->flushAllStrategies();

            if ($this->callPostPersistCallbacks()) {
                $this->flushAllStrategies();
            }

            foreach ($this->strategies as $strategy) {
                foreach ($strategy->objectManagers() as $om) {
                    $om->clear();
                }
            }
        } finally {
            $this->flush = false;
        }
    }

    private function flushAllStrategies(): void
    {
        foreach ($this->strategies as $strategy) {
            foreach ($strategy->objectManagers() as $om) {
                $this->flush($om);
            }
        }
    }

    /**
     * @return bool whether or not some callbacks were called
     */
    private function callPostPersistCallbacks(): bool
    {
        if (!$this->flush || [] === $this->afterPersistCallbacks) {
            return false;
        }

        $afterPersistCallbacks = $this->afterPersistCallbacks;
        $this->afterPersistCallbacks = [];

        $shouldFlush = false;

        foreach ($afterPersistCallbacks as $afterPersistCallback) {
            if ($afterPersistCallback()) {
                $shouldFlush = true;
            }
        }

        return $shouldFlush;
    }

    /**
     * @param class-string $class
     *
     * @throws NoPersistenceStrategy if no persistence strategy found
     */
    private function strategyFor(string $class): PersistenceStrategy
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($class)) {
                return $strategy;
            }
        }

        throw new NoPersistenceStrategy($class);
    }
}
