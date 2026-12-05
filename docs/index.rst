Foundry
=======

"Fixtures you'll actually enjoy writing!"

Foundry turns fixture creation into a joy, via an expressive, auto-completable, on-demand fixtures system with
Symfony and Doctrine:

Foundry supports ``doctrine/orm`` (with `doctrine/doctrine-bundle <https://github.com/doctrine/doctrinebundle>`_),
``doctrine/mongodb-odm`` (with `doctrine/mongodb-odm-bundle <https://github.com/doctrine/DoctrineMongoDBBundle>`_)
or a combination of these.

.. admonition:: Screencast
    :class: screencast

    Want to watch a screencast 🎥 about it? Check out `symfonycasts.com/foundry <https://symfonycasts.com/foundry>`_.

.. warning::

    You're reading the documentation for Foundry v2.
    You might want to look at `Foundry v1 documentation <https://symfony.com/bundles/ZenstruckFoundryBundle/1.x/index.html>`_
    or `the upgrade guide to v2 <https://github.com/zenstruck/foundry/blob/1.x/UPGRADE-2.0.md>`_

Installation
------------

.. code-block:: terminal

    $ composer require --dev zenstruck/foundry

To use the ``make:*`` commands from this bundle, ensure
`Symfony MakerBundle <https://symfony.com/bundles/SymfonyMakerBundle/current/index.html>`_ is installed.

*If not using Symfony Flex, be sure to enable the bundle in your **test**/**dev** environments.*

Same Entities used in these Docs
--------------------------------

For the remainder of the documentation, the following sample entities will be used:

::

    namespace App\Entity;

    use App\Repository\CategoryRepository;
    use Doctrine\ORM\Mapping as ORM;

    #[ORM\Entity(repositoryClass: CategoryRepository::class)]
    class Category
    {
        #[ORM\Id]
        #[ORM\GeneratedValue]
        #[ORM\Column(type: 'int')]
        private ?int $id = null;

        public function __construct(
            #[ORM\Column]
            private string $name
        ) {
        }

        // ... getters/setters
    }

::

    namespace App\Entity;

    use App\Repository\PostRepository;
    use Doctrine\ORM\Mapping as ORM;

    #[ORM\Entity(repositoryClass: PostRepository::class)]
    class Post
    {
        #[ORM\Id]
        #[ORM\GeneratedValue]
        #[ORM\Column(type: 'int')]
        private ?int $id = null;

        #[ORM\Column(type: 'text', nullable: true)]
        private ?string $body = null;

        #[ORM\Column(type: 'datetime_immutable')]
        private \DateTimeImmutable $createdAt;

        #[ORM\Column(type: 'datetime_immutable', nullable: true)]
        private ?\DateTimeImmutable $publishedAt = null;

        #[ORM\ManyToOne]
        private ?Category $category = null;

        public function __construct(
            #[ORM\Column]
            private string $title
        )
        {
            $this->title = $title;
            $this->createdAt = new \DateTimeImmutable('now');
        }

        // ... getters/setters
    }

Factories
---------

The nicest way to use Foundry is to generate one *factory* class per ORM entity or MongoDB document.
You can skip this and use `Anonymous Factories`_, but *persistent object factories* give you IDE
auto-completion and access to other useful features.

Generate
~~~~~~~~

Create a persistent object factory for one of your entities with the maker command:

.. code-block:: terminal

    $ php bin/console make:factory

    > Entity class to create a factory for:
    > Post

    created: src/Factory/PostFactory.php

    Next: Open your new factory and set default values/states.

This command will generate a ``PostFactory`` class that looks like this:

::

    // src/Factory/PostFactory.php
    namespace App\Factory;

    use App\Entity\Post;
    use App\Repository\PostRepository;
    use Zenstruck\Foundry\Persistence\DoctrineFactoryRepository;
    use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

    /**
     * @extends PersistentObjectFactory<Post>
     *
     * @method static DoctrineFactoryRepository<Post, PostRepository> repository()
     */
    final class PostFactory extends PersistentObjectFactory
    {
        /**
         * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories-as-services
         *
         * @todo inject services if required
         */
        public function __construct()
        {
        }

        public static function class(): string
        {
            return Post::class;
        }

        /**
         * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories
         *
         * @todo add your default values here
         */
        protected function defaults(): array|callable
        {
            return [
                'createdAt' => \DateTimeImmutable::createFromMutable(self::faker()->dateTime()),
                'title' => self::faker()->text(255),
            ];
        }

        /**
         * @see https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#initialization
         */
        protected function initialize(): static
        {
            return $this
                // ->afterInstantiate(function(Post $post): void {})
            ;
        }
    }

.. tip::

    Using ``make:factory --test`` will generate the factory in ``tests/Factory``.

.. tip::

    When using ``--test`` flag, we're still dealing with ``dev`` environment. And because we want the container to know about our factories,
    we need to declare them as services even if they are in the ``tests`` directory. To do that, add the following to your configuration:

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev:
            services:
                App\Tests\Factory\:
                    resource: '%kernel.project_dir%/tests/Factory/'
                    autowire: true
                    autoconfigure: true

.. tip::

    You can globally configure which namespace the factories will be generated in:

    .. configuration-block::

        .. code-block:: yaml

            # config/packages/zenstruck_foundry.yaml
            zenstruck_foundry:
                make_factory:
                    default_namespace: 'App\MyFactories'

    You can override this configuration by using the ``--namespace`` option.

.. tip::

    Feeling polluted by all these "beginners" hints in the generated factory? You can disable them in the configuration:

    .. configuration-block::

        .. code-block:: yaml

            # config/packages/zenstruck_foundry.yaml
            zenstruck_foundry:
                make_factory:
                    add_hints: false

.. _defaults:

In the ``defaults()``, you can return an array of all default values that any new object
should have. `Faker`_ is available to easily get random data:

::

    protected function defaults(): array
    {
        return [
            // use the built-in Faker integration to generate good random values...
            'title' => self::faker()->unique()->sentence(),
            'body' => self::faker()->sentence(),

            // ...or generate the values yourself if you prefer
            'createdAt' => new \DateTimeImmutable('today'),
        ];
    }

These default values are applied to both the **constructor arguments** and the
**properties** of the objects. For example, defining a default value for ``title``
will first attempt to set a constructor argument called ``$title``. If that doesn't
exist, the `PropertyAccess <https://symfony.com/doc/current/components/property_access.html>`_
component will be used to call the ``setTitle()`` method or directly set the public
``$title`` property. More about this in the :ref:`instantiation and hydration <instantiation>` section.

.. tip::

    It is best to have ``defaults()`` return the attributes to persist a valid object
    (all non-nullable fields).

.. tip::

    Using ``make:factory --all-fields`` will generate default values for all fields of the entity,
    not only non-nullable fields.
    Nullable fields get an `optional <https://fakerphp.org/#modifiers>`_ default value
    (e.g. ``self::faker()->optional()->text()``), so that they are randomly ``null``.

.. tip::

    ``make:factory`` generates a `unique <https://fakerphp.org/#modifiers>`_ default value
    (e.g. ``self::faker()->unique()->text()``) for the fields with a unique constraint
    in their Doctrine mapping.

.. note::

    ``defaults()`` is called every time a factory is instantiated (even if you don't end up
    creating it). `Lazy Values`_ allows you to ensure the value is only calculated when/if it's needed.

Using your Factory
~~~~~~~~~~~~~~~~~~

::

    use App\Factory\PostFactory;

    // create/persist Post with random data from `defaults()`
    PostFactory::createOne();

    // or provide values for some properties (others will be random)
    PostFactory::createOne(['title' => 'My Title']);

    // createOne() returns the persisted Post object wrapped in a Proxy object
    $post = PostFactory::createOne();

    // create/persist 5 Posts with random data from defaults()
    PostFactory::createMany(5); // returns Post[]
    PostFactory::createMany(5, ['title' => 'My Title']);

    // Create 5 posts with incremental title
    PostFactory::createMany(
        5,
        static function(int $i) {
            return ['title' => "Title $i"]; // "Title 1", "Title 2", ... "Title 5"
        }
    );

    // find a persisted object for the given attributes, if not found, create with the attributes
    PostFactory::findOrCreate(['title' => 'My Title']); // returns Post

    PostFactory::first(); // get the first object (assumes an auto-incremented "id" column)
    PostFactory::first('createdAt'); // assuming "createdAt" is a datetime column, this will return latest object
    PostFactory::last(); // get the last object (assumes an auto-incremented "id" column)
    PostFactory::last('createdAt'); // assuming "createdAt" is a datetime column, this will return oldest object

    PostFactory::truncate(); // empty the database table

    PostFactory::count(); // the number of persisted Posts
    PostFactory::count(['category' => $category]); // the number of persisted Posts with the given category

    PostFactory::all(); // Post[] all the persisted Posts

    PostFactory::findBy(['author' => 'kevin']); // Post[] matching the filter

    $post = PostFactory::find(5); // Post with the id of 5
    $post = PostFactory::find(['title' => 'My First Post']); // Post matching the filter

    // get a random object that has been persisted
    $post = PostFactory::random(); // returns Post
    $post = PostFactory::random(['author' => 'kevin']); // filter by the passed attributes

    // or automatically persist a new random object if none exists
    $post = PostFactory::randomOrCreate();
    $post = PostFactory::randomOrCreate(['author' => 'kevin']); // filter by or create with the passed attributes

    // get a random set of objects that have been persisted
    $posts = PostFactory::randomSet(4); // array containing 4 "Post" objects
    $posts = PostFactory::randomSet(4, ['author' => 'kevin']); // filter by the passed attributes

    // random range of persisted objects
    $posts = PostFactory::randomRange(0, 5); // array containing 0-5 "Post" objects
    $posts = PostFactory::randomRange(0, 5, ['author' => 'kevin']); // filter by the passed attributes

    // or automatically persist a new random range of objects if none exists
    $posts = PostFactory::randomRangeOrCreate(0, 5); // array containing 0-5 "Post" objects
    $posts = PostFactory::randomRangeOrCreate(0, 5, ['author' => 'kevin']); // filter by or create with the passed attributes

Reusable Factory "States"
~~~~~~~~~~~~~~~~~~~~~~~~~

You can add any methods you want to your factories (i.e. static methods that create an object in a certain way) but
you can also add *states*:

::

    final class PostFactory extends PersistentObjectFactory
    {
        // ...

        public function published(): self
        {
            // call setPublishedAt() and pass a random DateTime
            return $this->with(['published_at' => self::faker()->dateTime()]);
        }

        public function unpublished(): self
        {
            return $this->with(['published_at' => null]);
        }

        public function withViewCount(?int $count = null): self
        {
            return $this->with(function () use ($count) {
                return ['view_count' => $count ?? self::faker()->numberBetween(0, 10000)];
            });
        }
    }

You can use states to make your tests very explicit to improve readability:

::

    // never use the constructor (i.e. "new PostFactory()"), but use the
    // "new()" method. After defining the states, call "create()" to create
    // and persist the model.
    $post = PostFactory::new()->unpublished()->create();
    $post = PostFactory::new()->withViewCount(3)->create();

    // combine multiple states
    $post = PostFactory::new()
        ->unpublished()
        ->withViewCount(10)
        ->create()
    ;

.. note::

    Be sure to chain the states/hooks off of ``$this`` because factories are `Immutable`_.

Attributes
~~~~~~~~~~

The attributes used to instantiate the object can be added several ways. Attributes can be an *array*, or a *callable*
that returns an array. Using a *callable* ensures random data as the callable is run for each object separately during
instantiation.

.. note::

    Throughout Foundry, "attributes" refers to this array of property values used to
    instantiate an object, a term borrowed from the classic database fixture vocabulary.
    It is unrelated to native PHP attributes: those, like ``#[WithStory]`` or
    ``#[AsFoundryHook]``, are always referenced with their ``#[...]`` syntax.

::

    use App\Entity\Category;
    use App\Entity\Post;
    use App\Factory\CategoryFactory;
    use App\Factory\PostFactory;
    use function Zenstruck\Foundry\faker;

    // The first argument to "new()" allows you to overwrite the default
    // values that are defined in the `PostFactory::defaults()`
    $posts = PostFactory::new(['title' => 'Post A'])
        ->with([
            'body' => 'Post Body...',

            // CategoryFactory will be used to create a new Category for each Post
            'category' => CategoryFactory::new(['name' => 'php']),
        ])
        ->with([
            // Proxies are automatically converted to their wrapped object
            // will override previous category
            'category' => CategoryFactory::createOne(['name' => 'Symfony']),
        ])
        ->with(function() { return ['createdAt' => faker()->dateTime()]; }) // see faker section below

        // create "2" Post's
        ->many(2)->create(['title' => 'Different Title'])
    ;

    $posts[0]->getTitle(); // "Different Title"
    $posts[0]->getBody(); // "Post Body..."
    $posts[0]->getCategory(); // Category with name "Symfony"
    $posts[0]->getPublishedAt(); // \DateTime('last week')
    $posts[0]->getCreatedAt(); // random \DateTime

    $posts[1]->getTitle(); // "Different Title"
    $posts[1]->getBody(); // "Post Body..."
    $posts[1]->getCategory(); // Category with name "Symfony" (same object than above)
    $posts[1]->getPublishedAt(); // \DateTime('last week')
    $posts[1]->getCreatedAt(); // random \DateTime (different than above)

.. note::

    Attributes passed to the ``create*`` methods are merged with any attributes set via ``defaults()``
    and ``with()``.

Sequences
~~~~~~~~~

Sequences help to create different objects in one call:

::

    use App\Factory\PostFactory;

    // create/persist 2 posts based on a sequence of attributes
    PostFactory::createSequence(
        [
            ['name' => 'title 1'],
            ['name' => 'title 2'],
        ]
    );

    // create 10 posts using a sequence callback with an incremental index
    PostFactory::createSequence(
        function() {
            foreach (range(1, 10) as $i) {
                yield ['name' => "title $i"];
            }
        }
    );

    // sequences could also be used with a factory with states
    $posts = PostFactory::new()
        ->unpublished()
        ->sequence(
            [
                ['name' => 'title 1'],
                ['name' => 'title 2'],
            ]
        )->create();

Distribute values over a collection
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

If you have a collection of values that you want to distribute over a collection, you can use the ``distribute()`` method:

::

    // let's say we have 2 categories...
    $categories = CategoryFactory::createSequence(
        [
            ['name' => 'category 1'],
            ['name' => 'category 2'],
        ]
    );

    // ...that we want to "distribute" over 2 posts
    $posts = PostFactory::new()
        ->sequence(
            [
                ['name' => 'post 1'],
                ['name' => 'post 2'],
            ]
        )

        // "post 1" will have "category 1" and "post 2" will have "category 2"
        ->distribute('category', $categories)

        // you can even chain "distribute()" methods:
        // first post is published today, second post is published tomorrow
        ->distribute('publishedAt', [new \DateTimeImmutable('today'), new \DateTimeImmutable('tomorrow')])

        ->create();

.. versionadded::  2.4

    The ``distribute()`` method was added in Foundry 2.4.

Apply State Method over a Collection
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

It is also possible to call a "state method" on each element of a collection by using the method ``FactoryCollection::applyStateMethod()``
(after a ``many()``, a ``sequence()``, or a ``distribute()``):

::

    final class PostFactory extends PersistentObjectFactory
    {
        // ...

        public function published(): self
        {
            return $this->with(['published_at' => self::faker()->dateTime()]);
        }

        public function title(string $title): self
        {
            return $this->with(['title' => $title]);
        }
    }

    $post = PostFactory::new()
        ->many(3)
        ->applyStateMethod('published')
        ->applyStateMethod('title', static fn(int $i) => ["title $i"])
        ->create()
    ;

Faker
~~~~~

This library provides a wrapper for `FakerPHP <https://fakerphp.org/>`_ to help with generating
random data for your factories:

::

    use function Zenstruck\Foundry\faker;

    faker()->email(); // random email

.. note::

    You can customize Faker's `locale <https://fakerphp.org/#localization>`_:

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                faker:
                    locale: fr_FR # set the locale

.. note::

    You can register your own *Faker Provider* by tagging any service with ``foundry.faker_provider``.
    All public methods on this service will be available on Foundry's Faker instance::

        use function Zenstruck\Foundry\faker;

        faker()->customMethodOnMyService();

.. note::

    For full control, you can register your own ``Faker\Generator`` service:

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                faker:
                    service: my_faker # service id for your own instance of Faker\Generator

Reproducibility
...............

Foundry sets a different random seed for each PHPUnit run. This means that Faker will generate different data on each run.
If you're using Foundry's `PHPUnit Extension`_, it will automatically display the seed used for each test run.

Each test then derives its own Faker sequence from that run seed, so tests no longer generate the same data as one
another, while a given test still replays identically when run in isolation - which is what makes reproducing a
flaky test with ``--filter`` possible.

.. versionadded::  2.12.1

    Deriving a seed for each test was added in 2.12.1 and requires Foundry's `PHPUnit Extension`_. A given run seed
    no longer generates the same data as in previous versions.

You can also freeze the seed, by using the environment variable ``FOUNDRY_FAKER_SEED``:

.. code-block:: terminal

    $ FOUNDRY_FAKER_SEED=1234 vendor/bin/phpunit

    ...................................                               35 / 35 (100%)

    Faker seed: 1234

    Time: 00:00.047, Memory: 48.50 MB

.. versionadded::  2.4

    Support for ``FOUNDRY_FAKER_SEED`` was added in 2.4.

.. note::

    By default, Foundry generates a seed for Faker and reseeds it before each test. If you'd rather manage the
    seed yourself, set ``manage_seed: false``: Foundry will then leave Faker's seed untouched. You can still use
    ``FOUNDRY_FAKER_SEED`` to set an explicit seed.

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        zenstruck_foundry:
            faker:
                manage_seed: false

    The bundle's configuration is not available in `Non-Kernel Tests`_. Mirror this setting there with
    ``UnitTestConfig``::

        // tests/bootstrap.php
        Zenstruck\Foundry\Test\UnitTestConfig::configure(manageFakerSeed: false);

    .. versionadded::  2.12.1

        The ``manageFakerSeed`` argument of ``UnitTestConfig::configure()`` was added in 2.12.1.

Hooks
~~~~~

The following hooks can be added to factories. Multiple hooks callbacks can be added, they are run in the order
they were added, or by priority (higher priority hooks are executed first).

::

    use App\Factory\PostFactory;
    use Zenstruck\Foundry\Proxy;

    PostFactory::new()
        ->beforeInstantiate(function(array $parameters, string $class, static $factory): array {
            // $parameters is what will be used to instantiate the object, manipulate as required
            // $class is the class of the object being instantiated
            // $factory is the factory instance which creates the object
            $parameters['title'] = 'Different title';

            return $parameters; // must return the final $parameters
        })
        ->afterInstantiate(function(Post $object, array $parameters, static $factory): void {
            // $object is the instantiated object
            // $parameters contains the attributes used to instantiate the object and any extras
            // $factory is the factory instance which creates the object
        })
        ->afterPersist(function(Post $object, array $parameters, static $factory) {
            // this event is only called if the object was persisted
            // $object is the persisted Post object
            // $parameters contains the attributes used to instantiate the object and any extras
            // $factory is the factory instance which creates the object
        })

        // multiple events are allowed
        // priority can be provided: all the following would be executed before the previous ones
        ->beforeInstantiate(function($parameters) { return $parameters; }, priority: 10)
        ->afterInstantiate(function() {}, priority: 10)
        ->afterPersist(function() {}, priority: 10)
    ;

.. versionadded::  2.8

    Hook priority were added in Foundry 2.8.

``beforeInstantiate`` and ``afterInstantiate`` hooks run **before** the object graph is handed over to the
object manager: state set by Doctrine lifecycle listeners (e.g. a field computed in a ``PrePersist``
listener) is not yet available, even for objects created by a nested factory. To observe such state,
register an ``afterInstantiate`` hook with a priority lower than
``PersistentObjectFactory::PRIORITY_SCHEDULE_FOR_INSERT``: it runs once the whole object graph has been
persisted (but not flushed yet):

::

    use Zenstruck\Foundry\Persistence\PersistentObjectFactory;

    PostFactory::new()
        ->afterInstantiate(function(Post $post): void {
            // the "pre persist" events of the whole object graph have been triggered:
            // any state they computed is visible here
        }, priority: PersistentObjectFactory::PRIORITY_SCHEDULE_FOR_INSERT - 1)
    ;

You can also add hooks directly in your factory class:

::

    protected function initialize(): static
    {
        return $this
            ->afterPersist(function() {})
        ;
    }

Read `Initialization`_ to learn more about the ``initialize()`` method.

Hooks as service / global hooks
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

For a better control of your hooks, you can define them as services, allowing to leverage dependency injection and
to create hooks globally:

::

    use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
    use Zenstruck\Foundry\Object\Event\AfterInstantiate;
    use Zenstruck\Foundry\Object\Event\BeforeInstantiate;
    use Zenstruck\Foundry\Persistence\Event\AfterPersist;

    final class FoundryHook
    {
        #[AsFoundryHook(Post::class)]
        public function beforeInstantiate(BeforeInstantiate $event): void
        {
            // do something before the post is instantiated:
            // $event->parameters is what will be used to instantiate the object, manipulate as required
            // $event->objectClass is the class of the object being instantiated
            // $event->factory is the factory instance which creates the object
        }

        #[AsFoundryHook(Post::class)]
        public function afterInstantiate(AfterInstantiate $event): void
        {
            // $event->object is the instantiated Post object
            // $event->parameters contains the attributes used to instantiate the object and any extras
            // $event->factory is the factory instance which creates the object
        }

        #[AsFoundryHook(Post::class)]
        public function afterPersist(AfterPersist $event): void
        {
            // this event is only called if the object was persisted
            // $event->object is the persisted Post object
            // $event->parameters contains the attributes used to instantiate the object and any extras
            // $event->factory is the factory instance which creates the object
        }

        #[AsFoundryHook]
        public function afterInstantiateGlobal(AfterInstantiate $event): void
        {
            // Omitting class defines a "global" hook which will be called for all objects
        }
    }

.. versionadded::  2.8

    The ``#[AsFoundryHook]`` attribute was added in Foundry 2.8.

.. note::

    If you want to save data to the database in an ``AfterPersist`` listener, Foundry won't flush automatically, and you
    will need to explicitly call ``EntityManager::flush()`` inside the listener.

Initialization
~~~~~~~~~~~~~~

You can override your factory's ``initialize()`` method to add default state/logic:

::

    final class PostFactory extends PersistentObjectFactory
    {
        // ...

        protected function initialize(): static
        {
            return $this
                ->published() // published by default
                ->instantiateWith(function (array $attributes) {
                    return new Post(); // custom instantiation for this factory
                })
                ->afterPersist(function () {}) // default event for this factory
            ;
        }
    }

.. _instantiation:

Object Instantiation & Hydration
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

By default, objects are instantiated in the normal fashion, by using the object's constructor. Attributes
that match constructor arguments are used. Remaining attributes are used in the hydration phase and set to the object
using Symfony's `PropertyAccess <https://symfony.com/doc/current/components/property_access.html>`_ component
(setters/public properties). Any extra attributes cause an exception to be thrown.

You can customize the instantiator in several ways, so that Foundry will instantiate and hydrate your objects, using the
attributes provided:

::

    use App\Entity\Post;
    use App\Factory\PostFactory;
    use Zenstruck\Foundry\Object\Instantiator;

    // set the instantiator for the current factory
    PostFactory::new()
        // instantiate the object without calling the constructor
        ->instantiateWith(Instantiator::withoutConstructor())

        // "foo" and "bar" attributes are ignored when instantiating
        ->instantiateWith(Instantiator::withConstructor()->allowExtra('foo', 'bar'))

        // all extra attributes are ignored when instantiating
        ->instantiateWith(Instantiator::withConstructor()->allowExtra())

        // force set "title" and "body" when instantiating
        ->instantiateWith(Instantiator::withConstructor()->alwaysForce('title', 'body'))

        // never use setters, always "force set" properties (even private/protected, does not use setter)
        ->instantiateWith(Instantiator::withConstructor()->alwaysForce())

        // can combine the different "modes"
        ->instantiateWith(Instantiator::withoutConstructor()->allowExtra()->alwaysForce())

        // use a "namedConstructor"
        ->instantiateWith(Instantiator::namedConstructor("methodName"))

        // use a callable: it will be passed the attributes matching its parameters names,
        // remaining attributes will be used in the hydration phase
        ->instantiateWith(Instantiator::use(function(string $title): object {
            return new Post($title); // ... your own instantiation logic
        }))
    ;

If this does not suit your needs, the instantiator is just a callable. You can provide your own to have complete control
over instantiation and hydration phases:

::

        ->instantiateWith(function(array $attributes, string $class): object {
            return new Post(); // ... your own logic
        })

.. warning::

    The ``instantiateWith(callable(...))`` method fully replaces the default instantiation
    and object hydration system. Attributes defined in the ``defaults()`` method,
    as well as any states defined with the ``with()`` method, **will not be
    applied automatically**. However, they are available as arguments to the
    ``instantiateWith()`` callable.

You can customize the instantiator globally for all your factories (can still be overruled by factory instance
instantiators):

.. code-block:: yaml

    # config/packages/zenstruck_foundry.yaml
    when@dev: # see Bundle Configuration section about sharing this in the test environment
        zenstruck_foundry:
            instantiator:
                use_constructor: false # always instantiate objects without calling the constructor
                allow_extra_attributes: true # always ignore extra attributes
                always_force_properties: true # always "force set" properties
                # or
                service: my_instantiator # your own invokable service for complete control

.. _force-helper:

``force()`` helper
..................

``Instantiator::alwaysForce()`` forces the property globally for the factory.

It is also possible to force a property on-demand, thanks to the ``force()`` helper. You can use it to temporary
prevent using a setter (constructor arguments will still be passed)

::

    use App\Factory\PostFactory;

    use function Zenstruck\Foundry\force;

    // in this case, the "body" attribute will be set directly, without using the setter
    PostFactory::createOne(['body' => force('some body')]) ;

    // in this case, the "title" attribute will still be used in the constructor (otherwise an error would be thrown)
    PostFactory::createOne(['title' => force('some title')]) ;
    // ...unless we disable the constructor:
    PostFactory::new()
        ->instantiateWith(Instantiator::withoutConstructor())
        ->create(['title' => force('some title')]) ;

Immutable
~~~~~~~~~

Factories are immutable:

::

    use App\Factory\PostFactory;

    $factory = PostFactory::new();
    $factory1 = $factory->with([]); // returns a new PostFactory object
    $factory2 = $factory->instantiateWith(function () {}); // returns a new PostFactory object
    $factory3 = $factory->beforeInstantiate(function () {}); // returns a new PostFactory object
    $factory4 = $factory->afterInstantiate(function () {}); // returns a new PostFactory object
    $factory5 = $factory->afterPersist(function () {}); // returns a new PostFactory object

Doctrine Relationships
~~~~~~~~~~~~~~~~~~~~~~

Assuming your entities follow the
`best practices for Doctrine Relationships <https://symfony.com/doc/current/doctrine/associations.html>`_ and you are
using the :ref:`default instantiator <instantiation>`, Foundry *just works* with doctrine relationships. There are some
nuances with the different relationships and how entities are created. The following tries to document these for
each relationship type.

Many-to-One
...........

The following assumes the ``Comment`` entity has a many-to-one relationship with ``Post``:

::

    use App\Factory\CommentFactory;
    use App\Factory\PostFactory;

    // Example 1: pre-create Post and attach to Comment
    $post = PostFactory::createOne();

    CommentFactory::createOne(['post' => $post]);

    // Example 2: pre-create Posts and choose a random one
    PostFactory::createMany(5); // create 5 Posts

    CommentFactory::createOne(['post' => PostFactory::random()]);

    // or create many, each with a different random Post
    CommentFactory::createMany(
        5, // create 5 comments
        function() { // note the callback - this ensures that each of the 5 comments has a different Post
            return ['post' => PostFactory::random()]; // each comment set to a random Post from those already in the database
        }
    );

    // Example 3: create a separate Post for each Comment
    CommentFactory::createMany(5, [
        // this attribute is an instance of PostFactory that is created separately for each Comment created
        'post' => PostFactory::new(),
    ]);

    // Example 4: create multiple Comments with the same Post
    CommentFactory::createMany(5, [
        'post' => PostFactory::createOne(), // note the "createOne()" here
    ]);

.. tip::

    It is recommended that the only relationship you define in ``defaults()`` is non-null
    Many-to-One's.

.. tip::

    It is also recommended that your ``defaults()`` return a ``Factory`` and not the created entity.
    However, you can use `Lazy Values`_ if you need to create the entity in the ``defaults()`` method.

::

        protected function defaults(): array
        {
            return [
                // RECOMMENDED
                // The Post will only be created when the factory is instantiated
                'post' => PostFactory::new(),
                'post' => PostFactory::new()->published(),
                // The callback will be called when the factory is instantiated, creating the Post
                'post' => LazyValue::new(fn () => PostFactory::createOne()),
                'post' => lazy(fn () => PostFactory::new()->published()->create()),

                // NOT RECOMMENDED
                // Will potentially result in extra unintended Posts (if you override the value during instantiation)
                'post' => PostFactory::createOne(),
                'post' => PostFactory::new()->published()->create(),
            ];
        }

One-to-Many
...........

The following assumes the ``Post`` entity has a one-to-many relationship with ``Comment``:

::

    use App\Factory\CommentFactory;
    use App\Factory\PostFactory;

    // Example 1: Create a Post with 6 Comments
    PostFactory::createOne(['comments' => CommentFactory::new()->many(6)]);

    // Example 2: Create 6 Posts each with 4 Comments (24 Comments total)
    PostFactory::createMany(6, ['comments' => CommentFactory::new()->many(4)]);

    // Example 3: Create 6 Posts each with between 0 and 10 Comments
    PostFactory::createMany(6, ['comments' => CommentFactory::new()->range(0, 10)]);

Many-to-Many
............

The following assumes the ``Post`` entity has a many-to-many relationship with ``Tag``:

::

    use App\Factory\PostFactory;
    use App\Factory\TagFactory;

    // Example 1: pre-create Tags and attach to Post
    $tags = TagFactory::createMany(3);

    PostFactory::createOne(['tags' => $tags]);

    // Example 2: pre-create Tags and choose a random set
    TagFactory::createMany(10);

    PostFactory::new()
        ->many(5) // create 5 posts
        ->create(function() { // note the callback - this ensures that each of the 5 posts has a different random set
            return ['tags' => TagFactory::randomSet(2)]; // each post uses 2 random tags from those already in the database
        })
    ;

    // Example 3: pre-create Tags and choose a random range
    TagFactory::createMany(10);

    PostFactory::new()
        ->many(5) // create 5 posts
        ->create(function() { // note the callback - this ensures that each of the 5 posts has a different random range
            return ['tags' => TagFactory::randomRange(0, 5)]; // each post uses between 0 and 5 random tags from those already in the database
        })
    ;

    // Example 4: create 3 Posts each with 3 unique Tags
    PostFactory::createMany(3, ['tags' => TagFactory::new()->many(3)]);

    // Example 5: create 3 Posts each with between 0 and 3 unique Tags
    PostFactory::createMany(3, ['tags' => TagFactory::new()->many(0, 3)]);

Reuse Objects in Relationships
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

When creating nested objects, sometimes it can be useful to tell Foundry to always use the same object for a given class.
It can enforce coherence in your fixtures and avoid creating too many objects.

In order to do this, you can use the ``reuse()`` method: it will force Foundry to use the object passed as parameter in
all ``ManyToOne`` and ``OneToOne`` relationships using the class of this object:

::

    // let's say both Post and Comment classes have a ManyToOne field "author" of class User
    $user = UserFactory::createOne();

    PostFactory::new([
        'comments' => CommentFactory::new()->many(5),
    ])
        // by calling reuse, the post and all its comments will have the same author
        ->reuse($user)
        ->create();

.. versionadded::  2.4

    The ``reuse()`` method was added in Foundry 2.4.

Lazy Values
~~~~~~~~~~~

The ``defaults()`` method is called every time a factory is instantiated (even if you don't end up
creating it). Sometimes, you might not want your value calculated every time. For example, if you have a value for one
of your attributes that:

* has side effects (i.e. creating a file or fetching a random existing entity from another factory)
* you only want to calculate once (i.e. creating an entity from another factory to pass as a value into multiple other factories)

You can wrap the value in a ``LazyValue`` which ensures the value is only calculated when/if it's needed. Additionally,
the LazyValue can be `memoized <https://en.wikipedia.org/wiki/Memoization>`_ so that it is only calculated once.

::

        use Zenstruck\Foundry\LazyValue;

        class TaskFactory extends PersistentObjectFactory
        {
            // ...

            protected function defaults(): array
            {
                $owner = LazyValue::memoize(fn() => UserFactory::createOne());

                return [
                    // Call CategoryFactory::random() everytime this factory is instantiated
                    'category' => LazyValue::new(fn() => CategoryFactory::random()),
                    // The same User instance will be both added to the Project and set as the Task owner
                    'project' => ProjectFactory::new(['users' => [$owner]]),
                    'owner'   => $owner,
                ];
            }
        }

.. tip::

    the ``lazy()`` and ``memoize()`` helper functions can also be used to create LazyValues,
    instead of ``LazyValue::new()`` and ``LazyValue::memoize()``.

When the value comes from a factory, ``memoize()`` can be called on the factory itself, which reads
better and avoids a common mistake::

        protected function defaults(): array
        {
            $owner = UserFactory::new()->memoize();
            // or, for several objects:
            $reviewers = UserFactory::new()->many(2)->memoize();

            return [
                'project' => ProjectFactory::new(['users' => [$owner]]),
                'owner'   => $owner,
            ];
        }

.. versionadded::  2.13

    ``Factory::memoize()`` and ``FactoryCollection::memoize()`` were added in Foundry 2.13.

.. warning::

    Passing a factory to ``memoize()`` instead of the object it creates is deprecated since Foundry
    2.13: it memoizes the *factory*, so each use of the value creates a new object, which is rarely
    what is wanted::

        // deprecated, and an error in Foundry 3: creates two different users
        $owner = memoize(fn() => UserFactory::new());

        // creates a single user, shared by every use of the value
        $owner = UserFactory::new()->memoize();

Factories as Services
~~~~~~~~~~~~~~~~~~~~~

If your factories require dependencies, you can define them as a service. The following example demonstrates a very
common use-case: encoding a password with the ``UserPasswordHasherInterface`` service.

::

    // src/Factory/UserFactory.php
    use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

    final class UserFactory extends PersistentObjectFactory
    {
        // the injected service should be nullable in order to be used in unit test, without container
        public function __construct(
            private ?UserPasswordHasherInterface $passwordHasher = null
        ) {
            parent::__construct();
        }

        public static function class(): string
        {
            return User::class;
        }

        protected function defaults(): array
        {
            return [
                'email' => self::faker()->unique()->safeEmail(),
                'password' => '1234',
            ];
        }

        protected function initialize(): static
        {
            return $this
                ->afterInstantiate(function(User $user) {
                    if ($this->passwordHasher !== null) {
                        $user->setPassword($this->passwordHasher->hashPassword($user, $user->getPassword()));
                    }
                })
            ;
        }
    }

If using a standard Symfony Flex app, this will be autowired/autoconfigured. If not, register the service and tag
with ``foundry.factory``.

Use the factory as normal:

::

    UserFactory::createOne(['password' => 'mypass'])->getPassword(); // "mypass" encoded
    UserFactory::createOne()->getPassword(); // "1234" encoded (because "1234" is set as the default password)

.. note::

    The provided bundle is required for factories as services.

.. note::

    If using ``make:factory --test``, factories will be created in the ``tests/Factory`` directory which is not
    autowired/autoconfigured in a standard Symfony Flex app. You will have to manually register these as
    services.

.. warning::

    "Service factories" are meant to be used along with "functional" or "integration" tests (the ones using ``KernelTestCase``
    or ``WebTestCase``). If you want to use them in "unit tests" (the ones using ``TestCase``), where Symfony's container
    cannot be used, you will have to make the injected services nullable.

Anonymous Factories
~~~~~~~~~~~~~~~~~~~

Foundry can be used to create factories for entities that you don't have factories for:

::

    use App\Entity\Post;
    use function Zenstruck\Foundry\Persistence\persistent_factory;
    use function Zenstruck\Foundry\Persistence\repository;

    $factory = persistent_factory(Post::class);

    // has the same API as non-anonymous factories
    $factory->create(['field' => 'value']);
    $factory->many(5)->create(['field' => 'value']);
    $factory->instantiateWith(function () {});
    $factory->beforeInstantiate(function () {});
    $factory->afterInstantiate(function () {});
    $factory->afterPersist(function () {});

    // in order to access stored data, use `repository()` helper:
    $repository = repository(Post::class);

    $repository->first(); // get the first object (assumes an auto-incremented "id" column)
    $repository->first('createdAt'); // assuming "createdAt" is a datetime column, this will return latest object
    $repository->last(); // get the last object (assumes an auto-incremented "id" column)
    $repository->last('createdAt'); // assuming "createdAt" is a datetime column, this will return oldest object

    $repository->truncate(); // empty the database table
    $repository->count(); // the number of persisted Post's
    $repository->all(); // Post[] all the persisted Post's

    $repository->findBy(['author' => 'kevin']); // Post[] matching the filter

    $repository->find(5); // Post with the id of 5
    $repository->find(['title' => 'My First Post']); // Post matching the filter

    // get a random object that has been persisted
    $repository->random(); // returns Post
    $repository->random(['author' => 'kevin']); // filter by the passed attributes

    // get a random set of objects that have been persisted
    $repository->randomSet(4); // array containing 4 "Post" objects
    $repository->randomSet(4, ['author' => 'kevin']); // filter by the passed attributes

    // random range of persisted objects
    $repository->randomRange(0, 5); // array containing 0-5 "Post" objects
    $repository->randomRange(0, 5, ['author' => 'kevin']); // filter by the passed attributes

.. note::

    If your anonymous factory code is getting too complex, this could be a sign you need an explicit factory class.

Delay Flush
~~~~~~~~~~~

When creating/persisting many factories at once, it can improve performance
to instantiate them all without saving to the database, then flush them all at
once. To do this, wrap the operations in a ``flush_after()`` callback:

::

    use function Zenstruck\Foundry\Persistence\flush_after;

    flush_after(function() {
        CategoryFactory::createMany(100); // instantiated/persisted but not flushed
        TagFactory::createMany(200); // instantiated/persisted but not flushed
    }); // single flush

The ``flush_after()`` function forwards the callback's return, in case you need to use the objects in your tests:

::

    use function Zenstruck\Foundry\Persistence\flush_after;

    [$category, $tag] = flush_after(fn() => [
        CategoryFactory::createOne(),
        TagFactory::createOne(),
    ]);

Flush once
~~~~~~~~~~

Foundry used to call ``ObjectManager::flush()`` for every entity (or ODM document) created. This could have a performance
downside. Since 2.5, Foundry is able to only call ``flush()`` once per call of ``PersistentObjectFactory::create()`` in
userland. "Flush once" can change some behaviors in a subtle way, so it can be enabled by configuration. Not enabling it
is deprecated, but you can migrate at your own pace.

.. configuration-block::

    .. code-block:: yaml

        zenstruck_foundry:
            persistence:
                flush_once: true

.. versionadded::  2.5

    Flush once capability was introduced in Foundry 2.5.


Not-persisted objects factory
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

When dealing with objects which are not aimed to be persisted, you can make your factory inherit from
``Zenstruck\Foundry\ObjectFactory``. This will create plain objects, that does not interact with database.

.. _without-persisting:

Without Persisting
~~~~~~~~~~~~~~~~~~

"Persistent factories" can also create objects without persisting them. This can be useful for unit tests where you just
want to test the behavior of the actual object or for creating objects that are not entities.

::

    use App\Entity\Post;
    use App\Factory\PostFactory;
    use function Zenstruck\Foundry\object;
    use function Zenstruck\Foundry\Persistence\persistent_factory;
    use function Zenstruck\Foundry\Persistence\save;

    $post = PostFactory::new()->withoutPersisting()->create(); // returns Post
    $post->setTitle('something else'); // do something with object
    save($post); // persist the Post

    $posts = PostFactory::new()->withoutPersisting()->many(5)->create(); // returns Post[]

    // anonymous factories:
    $factory = persistent_factory(Post::class);

    $entity = $factory->withoutPersisting()->create(['field' => 'value']); // returns Post

    $entities = $factory->withoutPersisting()->many(5)->create(['field' => 'value']); // returns Post[]|Proxy[]

    // convenience functions
    $entity = object(Post::class, ['field' => 'value']);

If you'd like your factory to not persist by default, override its ``initialize()`` method to add this behavior:

::

    protected function initialize(): static
    {
        return $this
            ->withoutPersisting()
        ;
    }

Now, after creating objects using this factory, you'd have to call ``\Zenstruck\Foundry\Persistence\save()`` to actually
persist them to the database.

.. _without-doctrine-events:

Without Doctrine Events
~~~~~~~~~~~~~~~~~~~~~~~

When loading fixtures, Doctrine event listeners fire as usual and can cause unwanted side effects. You can disable
them during object creation to avoid this.

::

    use App\Factory\PostFactory;

    // disable ALL Doctrine event listeners during creation
    $post = PostFactory::new()->withoutDoctrineEvents()->create(); // returns Post

    // disable only a specific listener/subscriber
    $post = PostFactory::new()->withoutDoctrineEvents(PostListener::class)->create(); // returns Post

    $posts = PostFactory::new()->withoutDoctrineEvents()->many(5)->create(); // returns Post[]

If you'd like your factory to always disable Doctrine events, override its ``initialize()`` method:

::

    protected function initialize(): static
    {
        return $this
            ->withoutDoctrineEvents()
        ;
    }

.. note::

    ``withoutDoctrineEvents()`` cannot be used inside ``flush_after()``.

Persisting without Doctrine
~~~~~~~~~~~~~~~~~~~~~~~~~~~

.. warning::

    Persisting without Doctrine is experimental. It is not covered by the backward compatibility promise and may
    change in any minor version.

A class stored outside of Doctrine (a DBAL table, a legacy database layer, a search engine...) can still have a
persistent factory: implement ``Zenstruck\Foundry\Persistence\PersistenceAdapter`` and register it as a service. It is
autoconfigured, and works without any Doctrine bundle. One adapter serves every class its ``supports()`` method accepts.

::

    use App\Legacy\LegacyDb;
    use App\Legacy\LegacyModel;
    use Zenstruck\Foundry\Persistence\PersistenceAdapter;

    final class LegacyAdapter implements PersistenceAdapter
    {
        public function __construct(private LegacyDb $db)
        {
        }

        public function supports(string $class): bool
        {
            return is_a($class, LegacyModel::class, true);
        }

        public function save(object $object): void
        {
            $this->db->save($object);
        }

        public function delete(object $object): void
        {
            $this->db->delete($object);
        }

        public function find(string $class, mixed $id): ?object
        {
            return $this->db->find($class, $id);
        }

        public function findBy(string $class, array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
        {
            return $this->db->findBy($class, $criteria, $orderBy, $limit, $offset);
        }

        public function count(string $class, array $criteria = []): int
        {
            return $this->db->count($class, $criteria);
        }
    }

The factories of these classes then work as usual: ``create()``, ``repository()``, ``random()``, the assertions, and
``delete()``.

.. note::

    Some features cannot work without Doctrine: ``truncate()``, ``refresh()`` and ``withoutDoctrineEvents()`` throw an
    exception for these classes, the database reset does not cover them, auto-refresh is disabled for them, and the
    steps of the `Behat Integration`_ do not support them.

.. note::

    Foundry calls ``save()`` once per object: nothing flushes the changes made afterward. An ``afterPersist()`` hook
    that modifies the object must save it itself, through your own storage: ``Zenstruck\Foundry\Persistence\save()``
    does nothing on an object already saved.

Array factories
~~~~~~~~~~~~~~~

You can even create associative arrays, with the nice DX provided by Foundry:

::

    use Zenstruck\Foundry\ArrayFactory;

    final class SomeArrayFactory extends ArrayFactory
    {
        protected function defaults(): array|callable
        {
            return [
                'prop1' => 'default value 1',
                'prop2' => 'default value 2',
            ];
        }
    }

    // somewhere in a test

    // will create ['prop1' => 'foo', 'prop2' => 'default value 2']
    $array = SomeArrayFactory::createOne(['prop1' => 'foo']);

Helper Functions
~~~~~~~~~~~~~~~~

Foundry provides some helper functions:

Objects related helpers
.......................

- ``Zenstruck\Foundry\factory(string $class, array|callable $attributes = []): ObjectFactory``: Creates an "anonymous" factory, with default attributes
- ``Zenstruck\Foundry\object(string $class, array|callable $attributes = []): object``: Directly creates an object, based on the attributes provided
- ``Zenstruck\Foundry\set(object $object, string $property, mixed $value): object``: Forces set a property for an object (uses reflection)
- ``Zenstruck\Foundry\get(object $object, string $property): mixed``: Gets the value of a property
- ``Zenstruck\Foundry\lazy(): LazyValue``: see `Lazy Values`_
- ``Zenstruck\Foundry\memoize(): LazyValue``: see `Lazy Values`_
- ``Zenstruck\Foundry\force(): ForceValue``: see :ref:`force() helper <force-helper>`

Persistence related helpers
...........................

- ``Zenstruck\Foundry\Persistence\repository(string $class): FactoryRepository``: Returns a ``FactoryRepository`` for the given class
- ``Zenstruck\Foundry\Persistence\persistent_factory(string $class, array|callable $attributes = []): PersistentObjectFactory``: Creates an "anonymous" persistent factory, with default attributes
- ``Zenstruck\Foundry\Persistence\persist(string $class, array|callable $attributes = []): object``: Directly creates an object (and persist it), based on the attributes provided
- ``Zenstruck\Foundry\Persistence\save(object $object): object``: Saves to the database the given object
- ``Zenstruck\Foundry\Persistence\refresh(object &$object): object``: Refresh the object from the database
- ``Zenstruck\Foundry\Persistence\refresh_all(): void``: Refresh all persisted objects created by Foundry for which a reference exists (PHP 8.4 only)
- ``Zenstruck\Foundry\Persistence\delete(object $object): object``: Removes an object from the database
- ``Zenstruck\Foundry\Persistence\flush_after(callable $callback): mixed``: see `Delay Flush`_
- ``Zenstruck\Foundry\Persistence\disable_persisting(): void``: Disable the persistence of the factories for the current test
- ``Zenstruck\Foundry\Persistence\enable_persisting(): void``: Re-enable the persistence of the factories
- ``Zenstruck\Foundry\Persistence\assert_persisted(object $object, string $message = '{entity} is not persisted.'): object``: see `Assertions`_
- ``Zenstruck\Foundry\Persistence\assert_not_persisted(object $object, string $message = '{entity} is persisted.'): object``: see `Assertions`_

Stories
-------

Stories are useful if you find your test's *arrange* step is getting complex (loading lots of fixtures) or duplicating
logic between tests and/or your dev fixtures. They are used to extract a specific database *state* into a *story*.
Stories can be loaded in your fixtures and in your tests, they can also depend on other stories.

Create a story using the maker command:

.. code-block:: terminal

    $ php bin/console make:story Post

.. note::

    Creates ``PostStory.php`` in ``src/Story``, add ``--test`` flag to create in ``tests/Story``.

Modify the *build* method to set the state for this story:

::

    // src/Story/PostStory.php
    namespace App\Story;

    use App\Factory\CategoryFactory;
    use App\Factory\PostFactory;
    use App\Factory\TagFactory;
    use Zenstruck\Foundry\Story;

    final class PostStory extends Story
    {
        public function build(): void
        {
            // create 10 Category's
            CategoryFactory::createMany(10);

            // create 20 Tag's
            TagFactory::createMany(20);

            // create 50 Post's
            PostFactory::createMany(50, function() {
                return [
                    // each Post will have a random Category (created above)
                    'category' => CategoryFactory::random(),

                    // each Post will between 0 and 6 Tag's (created above)
                    'tags' => TagFactory::randomRange(0, 6),
                ];
            });
        }
    }

Use the new story in your tests, dev fixtures, or even other stories:

::

    PostStory::load(); // loads the state defined in PostStory::build()

    PostStory::load(); // does nothing - already loaded

.. note::

    Objects persisted in stories are cleared after each test (unless it is a
    :ref:`Global State Story <global-state>`).

Stories as Services
~~~~~~~~~~~~~~~~~~~

If your stories require dependencies, you can define them as a service:

::

    // src/Story/PostStory.php
    namespace App\Story;

    use App\Factory\PostFactory;
    use App\Service\MyService;
    use Zenstruck\Foundry\Story;

    final class PostStory extends Story
    {
        public function __construct(
            private MyService $myService,
        ) {
        }

        public function build(): void
        {
            // $this->myService can be used here to help build this story
        }
    }

If using a standard Symfony Flex app, this will be autowired/autoconfigured. If not, register the service and tag
with ``foundry.story``.

Story State
~~~~~~~~~~~

Another feature of *stories* is the ability for them to *remember* the objects they created to be referenced later:

::

    // src/Story/CategoryStory.php
    namespace App\Story;

    use App\Factory\CategoryFactory;
    use Zenstruck\Foundry\Story;

    final class CategoryStory extends Story
    {
        public function build(): void
        {
            $this->addState('php', CategoryFactory::createOne(['name' => 'php']));

            // factories are created when added as state
            $this->addState('symfony', CategoryFactory::new(['name' => 'symfony']));
        }
    }

Later, you can access the story's state when creating other fixtures:

::

    PostFactory::createOne(['category' => CategoryStory::get('php')]);

    // or use the magic method (functionally equivalent to above)
    PostFactory::createOne(['category' => CategoryStory::php()]);

.. tip::

    Unlike factories, stories are not tied to a specific type, and then they cannot be generic, but you can leverage
    the magic method and PHPDoc to improve autocompletion and fix static analysis issues with stories:

    ::

        // src/Story/CategoryStory.php
        namespace App\Story;

        use App\Factory\CategoryFactory;
        use Zenstruck\Foundry\Story;

        /**
         * @method static Category<Category> php()
         */
        final class CategoryStory extends Story
        {
            public function build(): void
            {
                $this->addState('php', CategoryFactory::createOne(['name' => 'php']));
            }
        }

    Now your IDE will know ``CategoryStory::php()`` returns an object of type ``Category``.

    Using a magic method also does not require a prior ``::load()`` call on the story, it will initialize itself.

.. note::

    Story state is cleared after each test (unless it is a :ref:`Global State Story <global-state>`).

Story Pools
~~~~~~~~~~~

Stories can store (as state) *pools* of objects:

::

    // src/Story/ProvinceStory.php
    namespace App\Story;

    use App\Factory\ProvinceFactory;
    use Zenstruck\Foundry\Story;

    final class ProvinceStory extends Story
    {
        public function build(): void
        {
            // add collection to a "pool"
            $this->addToPool('be', ProvinceFactory::createMany(5, ['country' => 'BE']));

            // equivalent to above
            $this->addToPool('be', ProvinceFactory::new(['country' => 'BE'])->many(5));

            // add single object to a pool
            $this->addToPool('be', ProvinceFactory::createOne(['country' => 'BE']));

            // add single object to single pool and make available as "state"
            $this->addState('be-1', ProvinceFactory::createOne(['country' => 'BE']), 'be');
        }
    }

Objects can be fetched from pools in your tests, fixtures or other stories:

::

    ProvinceStory::getRandom('be'); // random Province from "be" pool
    ProvinceStory::getRandomSet('be', 3); // 3 random Province from "be" pool
    ProvinceStory::getRandomRange('be', 1, 4); // between 1 and 4 random Province from "be" pool
    ProvinceStory::getPool('be'); // all Province from "be" pool

#[WithStory] Attribute
~~~~~~~~~~~~~~~~~~~~~~

.. versionadded:: 2.3

    The ``#[WithStory]`` attribute was added in Foundry 2.3.

.. warning::

    The `PHPUnit Extension`_ for Foundry is needed to use ``#[WithStory]`` attribute.

You can use the ``#[WithStory]`` attribute to load stories in your tests:

::

    use App\Story\CategoryStory;
    use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
    use Zenstruck\Foundry\Attribute\WithStory;

    // You can use the attribute on the class...
    #[WithStory(CategoryStory::class)]
    final class NeedsCategoriesTest extends KernelTestCase
    {
        // ... or on the method
        #[WithStory(CategoryStory::class)]
        public function testThatNeedStories(): void
        {
            // ...
        }
    }

If used on the class, the story is available in each test method.

.. versionadded:: 3.0

    Stories declared on a class are built once for all its tests with DAMADoctrineTestBundle 8.8+.

With `DAMADoctrineTestBundle`_ 8.8 or greater and its PHPUnit extension enabled, the stories declared on a class are
built once, before its first test, and every test is rolled back to the state right after they were built. The same
goes for the stories declared on a test method with a data provider: they are built once for all its data sets.

Otherwise, or when the test class or one of its tests uses ``#[SkipDatabaseRollback]`` or ``#[AsInMemoryTest]``, or
when both Doctrine ORM and ODM are used, the stories are built before each test.

.. note::

    As a story declared on a class is not built again for each test anymore, what its ``build()`` method does outside
    of the database only happens once per class.

.. _as-fixture-attribute:

Local Development Fixtures
--------------------------

.. versionadded:: 2.6

    The ``foundry:load-fixtures`` command and ``#[AsFixture]`` attribute were added in 2.6.

Using ``bin/console foundry:load-fixtures``, you can load stories as fixtures in your database.
This is mainly useful to load fixtures in "dev" mode.

Mark `Stories`_ you want loaded by the command with the ``#[AsFixture]`` attribute:

::

    use Zenstruck\Foundry\Attribute\AsFixture;

    #[AsFixture(name: 'category')]
    final class CategoryStory extends Story
    {
        // ...
    }

``bin/console foundry:load-fixtures category`` will first reset your database, then load the story ``CategoryStory``
in your database.

.. note::

    For the ORM, by default, the database schema is created with ``doctrine:schema:create``. See `Database Reset`_
    for how to use migrations or further customize this behavior.

.. note::

    If only a single story exists, you can omit the argument and just call ``bin/console foundry:load-fixtures`` to load it.

.. tip::

    Use the ``--append`` option to add the story to the database without resetting it first:
    ``bin/console foundry:load-fixtures category --append``

You can also load stories by group, by using the ``groups`` option:

::

    use Zenstruck\Foundry\Attribute\AsFixture;

    #[AsFixture(name: 'category', groups: ['all'])]
    final class CategoryStory extends Story {}

    #[AsFixture(name: 'post', groups: ['all'])]
    final class PostStory extends Story {}

``bin/console foundry:load-fixtures all`` will load both stories ``CategoryStory`` and ``PostStory``.

Several names can be passed at once, and story names and group names can be mixed:

.. code-block:: terminal

    $ php bin/console foundry:load-fixtures category post
    $ php bin/console foundry:load-fixtures all other-group category

The database is only reset once, and a story belonging to several of the given groups is only loaded once.

.. versionadded:: 2.12

    The ability to load several stories or groups at once was added in 2.12.

The stories are loaded in a transaction on each Doctrine ORM connection: if one of them fails, none of them is kept in
the database. MongoDB is not covered, so the documents persisted before the failure are kept.

If the transaction is a problem, the ``--no-transaction`` option skips it:

.. code-block:: terminal

    $ php bin/console foundry:load-fixtures category post --no-transaction

.. versionadded:: 2.14

    Loading the stories in a transaction and the ``--no-transaction`` option were added in 2.14.

.. tip::

    It is possible to call a story inside another story, by using ``OtherStory::load();``. Because the stories are only
    loaded once, it will work regardless of the order of the stories.

Using in your Tests
-------------------

Traditionally, data fixtures are defined in one or more files outside of your tests. When writing tests using these
fixtures, your fixtures are a sort of a *black box*. There is no clear connection between the fixtures and what you
are testing.

Foundry allows each individual test to fully follow the `AAA <https://www.thephilocoder.com/unit-testing-aaa-pattern/>`_
("Arrange", "Act", "Assert") testing pattern. You create your fixtures using "factories" at the beginning of each test.
You only create fixtures that are applicable for the test. Additionally, these fixtures are created with only the
attributes required for the test - attributes that are not applicable are filled with random data.

Let's look at an example:

::

    public function test_can_post_a_comment(): void
    {
        // 1. "Arrange"
        $post = PostFactory::new() // New Post factory
            ->published()          // Make the post in a "published" state
            ->create([             // Instantiate Post object and persist
                'slug' => 'post-a' // This test only requires the slug field - all other fields are random data
            ])
        ;

        // 1a. "Pre-Assertions"
        $this->assertCount(0, $post->getComments());

        // 2. "Act"
        static::ensureKernelShutdown(); // Note kernel must be shutdown if you use factories before create client
        $client = static::createClient();
        $client->request('GET', '/posts/post-a'); // Note the slug from the arrange step
        $client->submitForm('Add', [
            'comment[name]' => 'John',
            'comment[body]' => 'My comment',
        ]);

        // 3. "Assert"
        self::assertResponseRedirects('/posts/post-a');

        CommentFactory::assert()->exists([ // Doctrine repository assertions
            'name' => 'John',
            'body' => 'My comment',
        ]);

        CommentFactory::assert()->count(2, ['post' => $post]); // assert given $post has 2 comments
    }

.. _enable-foundry-in-your-testcase:

Globally Enable Foundry In PHPUnit
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Add Foundry's `PHPUnit Extension`_ in your `phpunit.xml` file:

.. configuration-block::

    .. code-block:: xml

        <phpunit>
            <extensions>
                <bootstrap class="Zenstruck\Foundry\PHPUnit\FoundryExtension"/>
            </extensions>
        </phpunit>

.. versionadded::  2.9

    The ability to globally enable Foundry with PHPUnit extension was introduced in Foundry 2.9 and requires at least
    PHPUnit 10.

.. note::

    If you're still using PHPUnit 9, Foundry can be enabled by adding the trait ``Zenstruck\Foundry\Test\Factories``
    in each test::

        use App\Factory\PostFactory;
        use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
        use Zenstruck\Foundry\Test\Factories;

        class MyTest extends WebTestCase
        {
            use Factories;

            public function test_something(): void
            {
                $post = PostFactory::createOne();

                // ...
            }
        }

Database Reset
~~~~~~~~~~~~~~

This library requires that your database be reset before each test. The packaged ``ResetDatabase`` attribute handles
this for you.

::

    use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
    use Zenstruck\Foundry\Attribute\ResetDatabase;

    #[ResetDatabase]
    class MyTest extends WebTestCase
    {
        // ...
    }

Before the first test using the ``ResetDatabase`` attribute, it drops (if exists) and creates the test database.
Then, by default, before each test, it resets the schema using ``doctrine:schema:drop``/``doctrine:schema:create``.

.. versionadded::  2.9

    ``#[ResetDatabase]`` attribute was added in Foundry 2.9 and requires at least PHPUnit 10.

.. note::

    If you're still using PHPUnit 9, the database can be reset by adding the trait ``Zenstruck\Foundry\Test\ResetDatabase``::

        use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
        use Zenstruck\Foundry\Test\Factories;
        use Zenstruck\Foundry\Test\ResetDatabase;

        class MyTest extends WebTestCase
        {
            use Factories, ResetDatabase;

            // ...
        }

.. tip::

    Create a base ``TestCase`` for tests using factories to avoid adding the attributes to every ``TestCase``.

.. tip::

    If your tests :ref:`are not persisting <without-persisting>` the objects they create, the ``ResetDatabase``
    attribute is not required.

.. _automatic-database-reset:

Automatic Database Reset
........................

Instead of adding the ``#[ResetDatabase]`` attribute to every test class, you can configure Foundry to
automatically reset the database for all tests extending ``Symfony\Bundle\FrameworkBundle\Test\KernelTestCase``.

.. configuration-block::

    .. code-block:: xml

        <!-- phpunit.xml -->
        <phpunit>
            <extensions>
                <bootstrap class="Zenstruck\Foundry\PHPUnit\FoundryExtension">
                    <parameter name="enabled-auto-reset" value="true"/>
                </bootstrap>
            </extensions>
        </phpunit>

.. versionadded::  2.9

    Automatic database reset for base test classes was added in Foundry 2.9 and requires at least PHPUnit 10.

By default, ``ResetDatabase`` resets the default configured connection's database and default configured object manager's
schema. To customize the connection's and object manager's to be reset (or reset multiple connections/managers), use the
bundle's configuration:

.. configuration-block::

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                orm:
                    reset:
                        connections:
                            - orm_connection_1
                            - orm_connection_2
                        entity_managers:
                            - orm_object_manager_1
                            - orm_object_manager_2
                        mode: schema # resets the schema with doctrine:schema commands ("migrate" and "auto" are also available, see below)
                mongo:
                    reset:
                        document_managers:
                            - odm_object_manager_1
                            - odm_object_manager_2

.. _database-reset-failure:

When the Database Reset Fails
.............................

When Foundry's `PHPUnit Extension`_ is enabled and the database cannot be reset before the first test (for instance,
because the database server is unreachable or another session prevents the database from being dropped), the test
suite is stopped with an error message and a non-zero exit code. Running the tests anyway would make them run against
a database in an unknown state, and PHPUnit would only report the failure as a warning.

To keep running the tests in this case, set the ``exit-on-reset-database-failure`` parameter to ``false``:

.. configuration-block::

    .. code-block:: xml

        <!-- phpunit.xml -->
        <phpunit>
            <extensions>
                <bootstrap class="Zenstruck\Foundry\PHPUnit\FoundryExtension">
                    <parameter name="exit-on-reset-database-failure" value="false"/>
                </bootstrap>
            </extensions>
        </phpunit>

.. versionadded:: 2.14

    Stopping the test suite when the database reset fails was added in Foundry 2.14.

Resetting using migrations
..........................

Alternatively, you can have it run your migrations instead by modifying the ``orm.reset.mode`` option in configuration file.
When using this *mode*, before each test, the database is dropped/created and your migrations run (via
``doctrine:migrations:migrate``). This mode can really make your test suite slow (especially if you have a lot of
migrations). It is highly recommended to use `DamaDoctrineTestBundle`_ to improve the
speed. When this bundle is enabled, the database is dropped/created and migrated only once for the suite.

Additionally, it is possible to provide `configuration files <https://www.doctrine-project.org/projects/doctrine-migrations/en/current/reference/configuration.html#migrations-configuration>`_
to be used by the migrations. The configuration files can be in any format supported by Doctrine Migrations (php, xml,
json, yml). Then the command ``doctrine:migrations:migrate`` will run as many times as the number of configuration
files.

.. configuration-block::

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                orm:
                    reset:
                        mode: migrate # enables resetting with migrations

                        # optional: allows you to pass additional configuration to the doctrine:migrations:migrate command
                        migrations:
                            configurations:
                                - '%kernel.root_dir%/migrations/configuration.php'
                                - 'migrations/configuration.yaml'

Resetting using migrations when available
.........................................

With the ``auto`` *mode*, Foundry resets the database using your migrations if your app has any, and falls back to
resetting the schema otherwise (for instance if DoctrineMigrationsBundle is not installed or no migrations were
generated yet). This lets you start with the ``schema`` behavior and switch to migrations without changing the
configuration. ``migrations.configurations`` cannot be used with this mode: use ``migrate`` instead.

.. configuration-block::

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                orm:
                    reset:
                        mode: auto

.. versionadded:: 2.15

    The ``auto`` reset mode was introduced in Foundry 2.15.

.. deprecated:: 2.15

    Not setting ``orm.reset.mode`` is deprecated: it defaults to ``schema`` but will default to ``auto`` in Foundry 3.

Extending reset mechanism
.........................

The reset mechanism can be extended thanks to decoration:

::

    use Symfony\Component\DependencyInjection\Attribute\AsDecorator;
    use Symfony\Component\DependencyInjection\Attribute\When;
    use Symfony\Component\HttpKernel\KernelInterface;
    use Zenstruck\Foundry\ORM\ResetDatabase\OrmResetter;

    // The decorator should be declared in test environment only.
    #[When('test')]
    // You can also decorate `MongoResetter::class`.
    #[AsDecorator(OrmResetter::class)]
    final readonly class DecorateDatabaseResetter implements OrmResetter
    {
        public function __construct(
            private OrmResetter $decorated
        ) {}

        public function resetBeforeFirstTest(KernelInterface $kernel): void
        {
            // do something once per test suite (for instance: install a PostgreSQL extension)

            $this->decorated->resetBeforeFirstTest($kernel);
        }

        public function resetBeforeEachTest(KernelInterface $kernel): void
        {
            // do something once per test case (for instance: restart PostgreSQL sequences)

            $this->decorated->resetBeforeEachTest($kernel);
        }
    }

If using a standard Symfony Flex app, this will be autowired/autoconfigured. If not, register the service

.. _auto-refresh:

Auto-Refresh
~~~~~~~~~~~~

.. warning::

    Auto-refresh mechanism leverages `PHP 8.4 lazy objects <https://www.php.net/manual/en/language.oop5.lazy-objects.php>`_,
    so this feature is only available when using PHP 8.4 or later.

.. note::

    For PHP versions older than PHP 8.4, auto-refresh is made using :ref:`Proxy mechanism <object-proxy>`.

Foundry provides a mechanism to automatically refresh inside a functional test the objects created by factories:

::

    use App\Factory\PostFactory;
    use Zenstruck\Foundry\Attribute\ResetDatabase;

    #[ResetDatabase]
    class MyTest extends WebTestCase
    {
        public function test_with_autorefresh(): void
        {
            $post = PostFactory::createOne(['title' => 'My Title']);

            $client = self::createClient();
            $client->request('GET', "/update-post/{$post->id}", ['title' => 'New Title']);
            self::assertResponseIsSuccessful();

            // no need to manually refresh the post from the database, it has been automatically refreshed
            $this->assertSame('New Title', $post->getTitle());
        }
    }

This will work for HTTP calls simulated by the client, as well as testing commands or message handlers.

You can enable auto-refreshing in the config:

.. configuration-block::

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                enable_auto_refresh_with_lazy_objects: true

.. _object-proxy:

Object Proxy
~~~~~~~~~~~~

.. warning::

    Object proxy are deprecated since Foundry 2.7. Please use `auto-refresh`_ mechanism instead (PHP 8.4 only).
    See `the upgrade guide to v2.7 <https://github.com/zenstruck/foundry/blob/2.x/UPGRADE-2.7.md>`_

Objects created by a factory extending ``PersistentProxyObjectFactory`` are wrapped in a special *Proxy* object.
These objects allow your doctrine entities to have `Active Record <https://en.wikipedia.org/wiki/Active_record_pattern>`_ *like* behavior:

::

    use App\Factory\PostFactory;

    $post = PostFactory::createOne(['title' => 'My Title']); // instance of Zenstruck\Foundry\Proxy

    // get the wrapped object
    $realPost = $post->_real(); // instance of Post

    // call any Post method
    $post->getTitle(); // "My Title"

    // set property and save to the database
    $post->setTitle('New Title');
    $post->_save();

    // refresh from the database
    $post->_refresh();

    // delete from the database
    $post->_delete();

    $post->_repository(); // repository proxy wrapping PostRepository (see Repository Proxy section below)

Force Setting
.............

Object proxies have helper methods to access non-public properties of the object they wrap:

::

    // set private/protected properties
    $post->_set('createdAt', new \DateTime());

    // get private/protected properties
    $post->_get('createdAt');

Auto-Refresh
............

Object proxies have the option to enable *auto refreshing* that removes the need to call ``->_refresh()`` before calling
methods on the underlying object. When auto-refresh is enabled, most calls to proxy objects first refresh the wrapped
object from the database. This is mainly useful with "integration" tests that interact with your database and Symfony's
kernel.

::

    use App\Factory\PostFactory;

    $post = PostFactory::new(['title' => 'Original Title'])
        ->create()
        ->_enableAutoRefresh()
    ;

    // ... logic that changes the $post title to "New Title" (like your functional test)

    $post->getTitle(); // "New Title" (equivalent to $post->_refresh()->getTitle())

Without auto-refreshing enabled, the above call to ``$post->getTitle()`` would return "Original Title".

.. note::

    A situation you need to be aware of when using auto-refresh is that all methods refresh the object first. If
    changing the object's state via multiple methods (or multiple force-sets), an "unsaved changes" exception will be
    thrown::

        use App\Factory\PostFactory;

        $post = PostFactory::new(['title' => 'Original Title', 'body' => 'Original Body'])
            ->create()
            ->_enableAutoRefresh()
        ;

        $post->setTitle('New Title');
        $post->setBody('New Body'); // exception thrown because of "unsaved changes" to $post from above

To overcome this, you need to first disable auto-refreshing, then re-enable after making/saving the changes:

::

        use App\Entity\Post;
        use App\Factory\PostFactory;

        $post = PostFactory::new(['title' => 'Original Title', 'body' => 'Original Body'])
            ->create()
            ->_enableAutoRefresh()
        ;

        $post->_disableAutoRefresh();
        $post->setTitle('New Title'); // or using ->_set('title', 'New Title')
        $post->setBody('New Body'); // or using ->_set('body', 'New Body')
        $post->_enableAutoRefresh();
        $post->_save();

        $post->getBody(); // "New Body"
        $post->getTitle(); // "New Title"

        // alternatively, use the ->_withoutAutoRefresh() helper which first disables auto-refreshing, then re-enables after
        // executing the callback.
        $post->_withoutAutoRefresh(function (Post $post) { // can pass either Post or Proxy to the callback
            $post->setTitle('New Title');
            $post->setBody('New Body');
        });
        $post->_save();

Proxy objects pitfalls
......................

Proxied objects may have some pitfalls when dealing with Doctrine's entity manager. You may encounter this error:

.. code-block:: text

    > Doctrine\ORM\ORMInvalidArgumentException: A new entity was found through the relationship
    'App\Entity\Post#category' that was not configured to cascade persist operations for entity: AppEntityCategoryProxy@3082.
    To solve this issue: Either explicitly call EntityManager#persist() on this unknown entity or configure cascade persist
    this association in the mapping for example @ManyToOne(..,cascade={"persist"}). If you cannot find out which entity
    causes the problem implement 'App\Entity\Category#__toString()' to get a clue.

The problem will occur if a proxy has been passed to ``EntityManager::persist()``. To fix this, you should pass the "real"
object, by calling ``$proxyfiedObject->_real()``.

Factory without proxy
.....................

It is possible to create factories which do not create "proxified" objects. Instead of making your factory inherit from
``PersistentProxyObjectFactory``, you can inherit from ``PersistentObjectFactory``. Your factory will then directly return
the "real" object, which won't be wrapped by ``Proxy`` class.

.. warning::

    Be aware that your objects won't refresh automatically if they are not wrapped with a proxy.

Factory Repository
~~~~~~~~~~~~~~~~~~

Foundry provides a *factory repository* that reads the persisted objects of a class, with useful assertions and methods:

::

    use App\Entity\Post;
    use App\Factory\PostFactory;
    use function Zenstruck\Foundry\Persistence\repository;

    // instance of FactoryRepository for the Post class
    $repository = PostFactory::repository();

    // alternative to above for getting a repository for which you haven't created factories for
    $repository = repository(Post::class);

    // helpful methods
    $repository->count(); // number of rows in the database table
    count($repository); // equivalent to above (FactoryRepository implements \Countable)
    $repository->first(); // get the first object (assumes an auto-incremented "id" column)
    $repository->first('createdAt'); // assuming "createdAt" is a datetime column, this will return latest object
    $repository->last(); // get the last object (assumes an auto-incremented "id" column)
    $repository->last('createdAt'); // assuming "createdAt" is a datetime column, this will return oldest object
    $repository->truncate(); // delete all rows in the database table
    $repository->random(); // get a random object
    $repository->random(['author' => 'kevin']); // get a random object filtered by the passed criteria
    $repository->randomSet(5); // get 5 random objects
    $repository->randomSet(5, ['author' => 'kevin']); // get 5 random objects filtered by the passed criteria
    $repository->randomRange(0, 5); // get 0-5 random objects
    $repository->randomRange(0, 5, ['author' => 'kevin']); // get 0-5 random objects filtered by the passed criteria

    $repository->find(1); // Post|null
    $repository->find(['title' => 'My Title']); // Post|null
    $repository->findOneBy(['title' => 'My Title']); // Post|null
    $repository->findAll(); // Post[]
    iterator_to_array($repository); // equivalent to above (FactoryRepository implements \IteratorAggregate)
    $repository->findBy(['title' => 'My Title']); // Post[]

For a class persisted by Doctrine, the repository is a ``DoctrineFactoryRepository``, which also gives access to the
Doctrine repository of the class:

::

    $repository->inner(); // the Doctrine repository, PostRepository here

    // methods of the Doctrine repository can be called directly
    $repository->findOneByTitle('My Title'); // Post|null

To have these methods typed, annotate the factory with the Doctrine repository class: ``make:factory`` generates this
annotation when the entity declares a custom repository.

::

    /**
     * @extends PersistentObjectFactory<Post>
     *
     * @method static DoctrineFactoryRepository<Post, PostRepository> repository()
     */
    final class PostFactory extends PersistentObjectFactory

Assertions
~~~~~~~~~~

Foundry provides helpful PHPUnit assertions:

::

    use App\Factory\PostFactory;
    use function Zenstruck\Foundry\Persistence\assert_not_persisted;
    use function Zenstruck\Foundry\Persistence\assert_persisted;

    $post = PostFactory::createOne();
    assert_persisted($post);
    assert_not_persisted($post);

    PostFactory::assert()->empty();
    PostFactory::assert()->count(3);
    PostFactory::assert()->countGreaterThan(3);
    PostFactory::assert()->countGreaterThanOrEqual(3);
    PostFactory::assert()->countLessThan(3);
    PostFactory::assert()->countLessThanOrEqual(3);
    PostFactory::assert()->exists(['title' => 'My Title']);
    PostFactory::assert()->notExists(['title' => 'My Title']);

.. _global-state:

Global State
~~~~~~~~~~~~

If you have an initial database state you want for all tests, you can set this in the config of the bundle. Accepted
values are: stories as service, "global" stories and invokable services. Global state is loaded before each test using
the ``ResetDatabase`` attribute. If you are using `DamaDoctrineTestBundle`_, it is only loaded once for the entire
test suite.

.. configuration-block::

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@test: # see Bundle Configuration section about sharing this in the test environment
            zenstruck_foundry:
                global_state:
                    - App\Story\StoryThatIsAService
                    - App\Story\GlobalStory
                    - invokable.service # just a service with ::invoke()
                    - ...

.. note::

    You can still access `Story State`_ for *Global State Stories* in your tests and they are still
    only loaded once.

.. note::

    The :ref:`ResetDatabase <enable-foundry-in-your-testcase>` attribute is required when using global state.

.. warning::

    Be aware that a complex global state could slow down your test suite.

PHPUnit Data Providers
~~~~~~~~~~~~~~~~~~~~~~

It is possible to use factories in
`PHPUnit data providers <https://docs.phpunit.de/en/11.5/writing-tests-for-phpunit.html#data-providers>`_.
Their usage depends on whether you're using Foundry's `PHPUnit Extension`_ or not:

With PHPUnit Extension
......................

.. versionadded::  2.2

    The ability to call ``Factory::create()`` in data providers was introduced in Foundry 2.2.

.. warning::

    You will need at least PHPUnit 11.4 to call ``Factory::create()`` in your data providers.

Thanks to Foundry's `PHPUnit Extension`_, you'll be able to use your factories in your data providers the same way
you're using them in tests. Thanks to it, you can:

* Call ``->create()`` or ``::createOne()`` or any other method which creates objects in unit tests
  (using ``PHPUnit\Framework\TestCase``) and functional tests (``Symfony\Bundle\FrameworkBundle\Test\KernelTestCase``);
* Use `Factories as Services`_ in functional tests;
* Use ``faker()`` normally, without wrapping its call in a callable.

::

    use App\Factory\PostFactory;
    use PHPUnit\Framework\Attributes\DataProvider;

    #[DataProvider('createMultipleObjectsInDataProvider')]
    public function test_post_via_data_provider(Post $post): void
    {
        // at this point, `$post` exists, and is already stored in database
    }

    public static function postDataProvider(): iterable
    {
        yield [PostFactory::createOne()];
        yield [PostWithServiceFactory::createOne()];
        yield [PostFactory::createOne(['body' => faker()->sentence()])];
    }

.. warning::

    With PHP < 8.4, Foundry is relying on its :ref:`Proxy mechanism <object-proxy>`, when using persistence,
    your factories must extend ``Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory`` to work in your data providers
    (with PHP >= 8.4, it will work out of the box).

.. warning::

    When in a data provider, calling ``->create()`` or ``::createOne()`` will return a `PHP 8.4 lazy objects <https://www.php.net/manual/en/language.oop5.lazy-objects.php>`_.
    You should not try to access any of its properties or methods inside the data provider, otherwise it will trigger
    the persist mechanism, which is something you don't want to do in a data provider (it will fail, anyway).
    For the same reason, on PHP versions above PHP 8.4, you should not call methods from ``Proxy`` class in your
    data providers, not even ``->_real()``.


Without PHPUnit Extension
.........................

Data providers are computed early in the phpunit process before Foundry is booted.
Be sure your data provider returns only instances of ``Factory`` and you do not try to call ``->create()`` on them:

::

    use App\Factory\PostFactory;

    /**
     * @dataProvider postDataProvider
     */
    public function test_post_via_data_provider(PostFactory $factory): void
    {
        $post = $factory->create();

        // ...
    }

    public static function postDataProvider(): iterable
    {
        yield [PostFactory::new()];
        yield [PostFactory::new()->published()];
    }

.. note::

    For the same reason as above, it is not possible to use `Factories as Services`_ with required
    constructor arguments (the container is not yet available).

.. note::

    Still for the same reason, if `Faker`_ is needed along with ``->with()`` within a data provider, you'll need
    to pass attributes as a *callable*.

    Given the data provider of the previous example, here is ``PostFactory::published()``

::

        public function published(): self
        {
            // This won't work in a data provider!
            // return $this->with(['published_at' => self::faker()->dateTime()]);

            // use this instead:
            return $this->with(
                static fn() => [
                    'published_at' => self::faker()->dateTime()
                ]
            );
        }

.. tip::

    ``ObjectFactory::new()->many()`` and ``ObjectFactory::new()->sequence()`` return a special ``FactoryCollection`` object
    which can be used to generate data providers:

::

        use App\Factory\PostFactory;

        /**
         * @dataProvider postDataProvider
         */
        public function test_post_via_data_provider(PostFactory $factory): void
        {
            $factory->create();

            // ...
        }

        public static function postDataProvider(): iterable
        {
            yield from PostFactory::new()->sequence(
                [
                    ['title' => 'foo'],
                    ['title' => 'bar'],
                ]
            )->asDataProvider();
        }

The ``FactoryCollection`` could also be passed directly to the test case in order to have several objects available in the same test:

::

        use App\Factory\PostFactory;

        /**
         * @dataProvider postDataProvider
         */
        public function test_post_via_data_provider(FactoryCollection $factoryCollection): void
        {
            $factoryCollection->create();

            // ...
        }

        public static function postDataProvider(): iterable
        {
            // 3 posts will be created for the first test case
            yield PostFactory::new()->sequence(
                [
                    ['title' => 'foo 1'],
                    ['title' => 'bar 1'],
                    ['title' => 'baz 1'],
                ]
            );

            // 2 posts will be created for the second test case
            yield PostFactory::new()->sequence(
                [
                    ['title' => 'foo 2'],
                    ['title' => 'bar 2'],
                ]
            );
        }


Performance
~~~~~~~~~~~

The following are possible options to improve the speed of your test suite.

DAMADoctrineTestBundle
......................

This library integrates seamlessly with `DAMADoctrineTestBundle <https://github.com/dmaicher/doctrine-test-bundle>`_ to
wrap each test in a transaction which dramatically reduces test time. This library's test suite runs 5x faster with
this bundle enabled.

Follow its documentation to install. Foundry's ``ResetDatabase`` attribute detects when using the bundle and adjusts
accordingly. Your database is still reset before running your test suite but the schema isn't reset before each test
(just the first).

.. note::

    If using `Global State`_, it is persisted to the database (not in a transaction) before your
    test suite is run. This could further improve test speed if you have a complex global state.

.. caution::

    Using `Global State`_ that creates both ORM and ODM factories when using DAMADoctrineTestBundle
    is not supported.

paratestphp/paratest
....................

You can use `paratestphp/paratest <https://github.com/paratestphp/paratest>`_ to run your tests in parallel.
This can dramatically improve test speed. The following considerations need to be taken into account:

1. Your doctrine package configuration needs to have paratest's ``TEST_TOKEN`` environment variable in
   the database name. This is so each parallel process has its own database. For example:

   .. code-block:: yaml

       # config/packages/doctrine.yaml
       when@test:
           doctrine:
               dbal:
                   dbname_suffix: '_test%env(default::TEST_TOKEN)%'

2. If using `DAMADoctrineTestBundle`_ and ``paratestphp/paratest`` < 7.0, you need to set the ``--runner`` option to
   ``WrapperRunner``. This is so the database is reset once per process (without this option, it is reset once per
   test class).

   .. code-block:: terminal

       vendor/bin/paratest --runner WrapperRunner

3. If running with debug mode disabled, you need to adjust the `Disable Debug Mode`_ code to the following:

   ::

       // tests/bootstrap.php
       // ...
       if (false === (bool) $_SERVER['APP_DEBUG'] && null === ($_SERVER['TEST_TOKEN'] ?? null)) {
           /*
            * Ensure a fresh cache when debug mode is disabled. When using paratest, this
            * file is required once at the very beginning, and once per process. Checking that
            * TEST_TOKEN is not set ensures this is only run once at the beginning.
            */
           (new Filesystem())->remove(__DIR__.'/../var/cache/test');
       }

Disable Debug Mode
..................

In your ``.env.test`` file, you can set ``APP_DEBUG=0`` to have your tests run without debug mode. This can speed up
your tests considerably. You will need to ensure your cache is cleared before running the test suite. The best place to
do this is in your ``tests/bootstrap.php``:

::

    // tests/bootstrap.php
    // ...
    if (false === (bool) $_SERVER['APP_DEBUG']) {
        // ensure fresh cache
        (new Symfony\Component\Filesystem\Filesystem())->remove(__DIR__.'/../var/cache/test');
    }

Reduce Password Encoder *Work Factor*
.....................................

If you have a lot of tests that work with encoded passwords, this will cause these tests to be unnecessarily slow.
You can improve the speed by reducing the *work factor* of your encoder:

.. code-block:: yaml

    # config/packages/test/security.yaml
    encoders:
        # use your user class name here
        App\Entity\User:
            # This should be the same value as in config/packages/security.yaml
            algorithm: auto
            cost: 4 # Lowest possible value for bcrypt
            time_cost: 3 # Lowest possible value for argon
            memory_cost: 10 # Lowest possible value for argon

Pre-Encode Passwords
....................

Pre-encode user passwords with a known value via ``bin/console security:hash-password`` and set this in
``defaults()``. Add the known value as a ``const`` on your factory:

::

    class UserFactory extends PersistentObjectFactory
    {
        public const DEFAULT_PASSWORD = '1234'; // the password used to create the pre-encoded version below

        protected function defaults(): array
        {
            return [
                // ...
                'password' => '$argon2id$v=19$m=65536,t=4,p=1$pLFF3D2gnvDmxMuuqH4BrA$3vKfv0cw+6EaNspq9btVAYc+jCOqrmWRstInB2fRPeQ',
            ];
        }
    }

Now, in your tests, when you need access to the unencoded password for a user created with ``UserFactory``, use
``UserFactory::DEFAULT_PASSWORD``.

Non-Kernel Tests
~~~~~~~~~~~~~~~~

Foundry can be used in standard PHPUnit unit tests (TestCase's that just extend ``PHPUnit\Framework\TestCase`` and not
``Symfony\Bundle\FrameworkBundle\Test\KernelTestCase``). These tests still require enabling Foundry with the PHPUnit extension
(or using the ``Factories`` trait if you still use PHPUnit 9) to boot Foundry but will not have doctrine available.
Factories created in these tests will not be persisted (calling ``->withoutPersisting()`` is not necessary). Because
the bundle is not available in these tests, any bundle configuration you have will not be picked up.

::

    use App\Factory\PostFactory;
    use PHPUnit\Framework\TestCase;
    use Zenstruck\Foundry\Test\Factories;

    class MyUnitTest extends TestCase
    {
        public function some_test(): void
        {
            $post = PostFactory::createOne();

            // $post is not persisted to the database
        }
    }

You will need to configure manually Foundry. Unfortunately, this may mean duplicating your bundle configuration here.

::

    // tests/bootstrap.php
    // ...

    Zenstruck\Foundry\Test\UnitTestConfig::configure(
        instantiator: Zenstruck\Foundry\Object\Instantiator::withoutConstructor()
            ->allowExtra()
            ->alwaysForce(),
        faker: Faker\Factory::create('fr_FR')
    );

.. note::

    `Factories as Services`_ and `Stories as Services`_ with required
    constructor arguments are not usable in non-Kernel tests. The container is not available to resolve their dependencies.
    The easiest work-around is to make the test an instance of ``Symfony\Bundle\FrameworkBundle\Test\KernelTestCase`` so the
    container is available.

.. _stories:

In-memory Behavior
~~~~~~~~~~~~~~~~~~

Foundry allows to use "in-memory" repositories in your factories. This is mainly useful for `DDD <https://en.wikipedia.org/wiki/Domain-driven_design>`_
applications or with `hexagonal architecture <https://en.wikipedia.org/wiki/Hexagonal_architecture_(software)>`_, where
repositories in the domain are usually interfaces for which main implementations are Doctrine ones. You can tell Foundry to
use the "in-memory" version of these repositories.

.. versionadded:: 2.5

    The "in-memory" behavior was added in Foundry 2.5 and is experimental. Experimental features are not
    covered by the backward compatibility promise.

.. warning::

    The `PHPUnit Extension`_ for Foundry is needed to use "in-memory" behavior (along with PHPUnit ^11.4).

First, you need to create an "in-memory" version of your repository. This repository must implement the
``Zenstruck\Foundry\InMemory\InMemoryRepository`` interface. You can use the trait
``Zenstruck\Foundry\InMemory\InMemoryRepositoryTrait`` to help you with this:

::

    use App\Domain\Address\DomainAddressRepositoryInterface;
    use Zenstruck\Foundry\InMemory\InMemoryRepository;
    use Zenstruck\Foundry\InMemory\InMemoryRepositoryTrait;

    /**
     * @implements InMemoryRepository<Address>
     */
    final class InMemoryAddressRepository implements InMemoryRepository, DomainAddressRepositoryInterface
    {
        /** @use InMemoryRepositoryTrait<Address> */
        use InMemoryRepositoryTrait;

        // The class returned by this method is the class managed by this repository
        public static function _class(): string
        {
            return Address::class;
        }

        // + all methods implementing "DomainAddressRepository"
    }

Then, the "in-memory" repository should be used in Symfony's container, as the main repository implementation. For this
purpose, you can either use a new environment ``test-in-memory``, or use a ``InMemoryKernel``.

In your tests, use the ``#[AsInMemoryTest]`` attribute, which will disable persistence of the factories, and register an
"after instantiate" hook, which will store the objects in their respective "in memory" repositories:

::

    use Zenstruck\Foundry\InMemory\AsInMemoryTest;

    #[AsInMemoryTest]
    final class SomeTest extends KernelTestCase
    {
        private InMemoryAddressRepository $addressRepository;

        protected function setUp(): void
        {
            $this->addressRepository = self::getContainer()->get(InMemoryAddressRepository::class);
        }

        #[Test]
        public function object_should_be_accessible_from_in_memory_repository(): void
        {
            $address = AddressFactory::createOne();

            self::assertSame([$address], $this->addressRepository->_all());

            // The following assertion is also true, `YourFactory::repository()` returns a special "in-memory" repository
            // no request to the database will be made.
            self::assertSame(1, AddressFactory::repository()->count(1));

            // You can even use `YourFactory::repository()->assert()`
            AddressFactory::repository()->assert()->count(1);
        }

        protected static function getKernelClass(): string
        {
            // This is one of the ways to use the "in-memory" repositories in a "kernel test":
            // the "InMemoryKernel" would use "in-memory" repositories instead of the main ones.
            return InMemoryKernel::class;
        }
    }

A ``GenericInMemoryRepository`` class is also provided for convenience, when the "in-memory" repository is missing for a
specific class. This way, you're not forced to create a "in-memory" version for all your repositories, but only for the
ones used in the current test.

Static Analysis
---------------

Psalm
~~~~~

A Psalm extension is shipped with the library.
Please, enable it with:

.. code-block:: terminal

    $ vendor/bin/psalm-plugin enable zenstruck/foundry

PHPUnit Extension
-----------------

Foundry is shipped with an extension for PHPUnit. You can install it by modifying the file ``phpunit.xml.dist``:

.. configuration-block::

    .. code-block:: xml

        <phpunit>
            <extensions>
                <bootstrap class="Zenstruck\Foundry\PHPUnit\FoundryExtension"/>
            </extensions>
        </phpunit>

This extension provides the following features:

* :ref:`globally boot Foundry <enable-foundry-in-your-testcase>` (and remove the needs of `Factories` trait)
* possibility to :ref:`automate the reset database mechanism <automatic-database-reset>`
* :ref:`stop the test suite <database-reset-failure>` when the database cannot be reset
* support for the `#[WithStory] Attribute`_
* ability to use ``Factory::create()`` in `PHPUnit Data Providers`_ (along with PHPUnit ^11.4)

.. versionadded:: 2.2

    The PHPUnit extension was introduced in Foundry 2.2.

.. warning::

    The PHPUnit extension is only compatible with PHPUnit 10+.

Behat Integration
-----------------

.. warning::

    The Behat integration is experimental. It is not covered by the backward compatibility promise and may
    change in any minor version.

.. versionadded:: 2.11

    The Behat integration was added in Foundry 2.11.

Foundry provides a Behat extension that correctly boots the Foundry for you.

Installation
~~~~~~~~~~~~

1. The Behat extension is shipped as an independent packagist package, so you need to install it in addition to the main Foundry package:

.. code-block:: terminal

    $ composer require --dev zenstruck/foundry-behat

2. Enable the Foundry extension in your ``behat.yaml``:

.. code-block:: yaml

    default:
        extensions:
            Zenstruck\Foundry\Test\Behat\FoundryExtension: ~

            # SymfonyExtension is required for the Foundry Behat extension to work, so make sure to enable it as well
            FriendsOfBehat\SymfonyExtension: ~

Database Reset Modes
~~~~~~~~~~~~~~~~~~~~

Like in PHPUnit, using the ``ResetDatabase`` attribute, Foundry can be configured to automatically reset the database
in your Behat tests. This is useful to ensure a clean state for your tests. You can configure this in your ``behat.yaml``:

.. code-block:: yaml

    default:
        extensions:
            Zenstruck\Foundry\Test\Behat\FoundryExtension:
                database_reset_mode: scenario # or "feature" or "manual"

The ``database_reset_mode`` option controls when the database is reset:

- ``disabled``: Never reset automatically (default)
- ``scenario``: Reset before each scenario
- ``feature``: Reset before each feature file
- ``manual``: Only reset when using the ``@resetDB`` tag

.. tip::

    With ``scenario`` mode, you can skip the reset for a specific scenario with the ``@noResetDB`` tag.
    Used on a **feature**, the tag is inherited: none of the feature's scenarios resets the database.

    .. code-block:: gherkin

        @noResetDB
        Scenario: Keep data from previous scenario
          Then 1 contact should exist

.. tip::

    When using ``database_reset_mode: manual`` or ``database_reset_mode: feature``,
    you can force a reset using the ``@resetDB`` tag. Unlike ``@noResetDB``, this tag is not
    inherited: on a **scenario** the database is reset before that scenario, on a **feature**
    it is reset once before the feature.

    .. code-block:: gherkin

        @resetDB
        Scenario: Start with fresh database
          Then 0 contacts should exist

.. note::

    Redundant or contradictory tag usages are rejected: ``@resetDB`` with the ``scenario`` mode,
    ``@resetDB`` on a feature with the ``feature`` mode, ``@noResetDB`` with the ``manual`` or
    ``feature`` modes, and both tags on the same scenario or feature.

DAMA DoctrineTestBundle Support
...............................

This Behat extension supports `DAMADoctrineTestBundle`_ out of the box. But some features are not compatible with its
native extension, such as the ``@noResetDB`` tag or the ``feature`` and ``manual`` database reset modes.

To use these features along with DAMA DoctrineTestBundle, enable Foundry's own DAMA support:

.. code-block:: yaml

    default:
        extensions:
            Zenstruck\Foundry\Test\Behat\FoundryExtension:
                database_reset_mode: scenario
                enable_dama_support: true

.. note::

    When using Foundry's DAMA support, do not enable the native DAMA Behat extension
    (``DAMA\DoctrineTestBundle\Behat\ServiceContainer\DoctrineExtension``).
    Also note that ``enable_dama_support: true`` requires an actual reset mode: combining it
    with ``database_reset_mode: disabled`` is a configuration error.

.. note::

    With ``enable_dama_support: true``, the database schema is provisioned once when the suite
    starts, whatever the reset mode: everything then runs inside DAMA's static transaction. In
    ``manual`` mode, the ``@resetDB`` tag keeps its meaning — it rolls the static transaction
    back, discarding the data accumulated by the previous scenarios.

Built-in Behat Context
~~~~~~~~~~~~~~~~~~~~~~

Foundry ships a built-in context with steps definitions, which helps to create objects, access them and make assertions on them.
To use it, add the following to your ``behat.yaml``:

.. code-block:: yaml

    default:
        suites:
            main:
                contexts:
                    - Zenstruck\Foundry\Test\Behat\FoundryContext

``FoundryContext`` provides every built-in step and transformation described below. If you only want a subset of
them, load one or several granular contexts instead:

.. code-block:: yaml

    default:
        suites:
            main:
                contexts:
                    # the "Given" steps creating objects
                    - Zenstruck\Foundry\Test\Behat\FoundryCreationContext
                    # the "Then" steps asserting on objects and on the database
                    - Zenstruck\Foundry\Test\Behat\FoundryAssertionContext
                    # the transformations resolving <foundry:...> id placeholders
                    - Zenstruck\Foundry\Test\Behat\FoundryPlaceholderContext

.. tip::

    These contexts are thin compositions of the ``CreationSteps``, ``AssertionSteps`` and
    ``PlaceholderTransforms`` traits: you can compose your own context from the same traits, e.g. to replace the
    wording of some built-in steps, see `Overriding built-in step definitions`_.

Create objects
..............

.. code-block:: gherkin

    # Create a single object
    # "contact" is a short name resolved from the factory class name (ContactFactory → contact)
    Given there is a contact

    # Create a named object: this name will be useful for later reference
    Given there is a contact named "john"

    # Create an object with properties
    Given there is a contact named "john" with:
      | name     | email          |
      | John Doe | john@email.com |

    # Create multiple objects
    # Notice that you can use the plural form of the factory name
    Given there are contacts with:
      | _ref | name     |
      | A    | John Doe |
      | B    | Jane Doe |

Naming an object stores it in an **object registry**: later steps can then reference it by its name,
as a relation value, in assertions or through id placeholders (all described below).

The ``_ref`` column is a special column that allows you to name the created objects for later reference;
leave the cell empty for objects you don't need to reference.

.. tip::

    Factory short names and object names can be either quoted or unquoted. Quoting is required when the name
    contains spaces (e.g. ``"blog post"``):

    .. code-block:: gherkin

        # both are equivalent
        Given there is a "contact" named "john"
        Given there is a contact named john

        # quoting is required for multi-word factory names
        Given there is a "blog post" named "Foundry rocks"

.. note::

    You can use custom names or disambiguate factory names by using the attribute ``#[FactoryShortName]``:

    ::

        use Zenstruck\Foundry\Test\Behat\Attribute\FactoryShortName;

        #[FactoryShortName(shortName: 'person', pluralName: 'people')]
        final class PersonFactory extends PersistentObjectFactory
        {}

Type handling in table values
.............................

When using properties in Gherkin tables, Foundry automatically converts string values based on the target property type:

.. code-block:: gherkin

    Given there is a post named "my-post" with:
      | title   | category | publishedAt | status       | body |
      | My Post | tech     | 2026-01-15  | published    | null |

- **Object references**: If the property type has a registered factory, the value is treated as an object name
  looked up in the registry — see `Referencing objects in another object`_ below
- **null**: The literal string ``null`` is converted to PHP ``null``
- **Booleans**: ``true`` and ``false`` are converted to PHP booleans
- **Dates**: If the property type implements ``DateTimeInterface``, the value is parsed using PHP's native date parsing
  (e.g. ``2026-01-15``, ``yesterday``, ``+1 week``)
- **Enums**: If the property type is a ``BackedEnum``, the value is resolved from its string or integer backing value

.. note::

    Two kinds of properties cannot be set through a table: ``-ToMany`` relations (collections) and properties
    typed with a class that has no registered factory and is neither a date nor a backed enum. Use a custom
    step or a :ref:`Story <stories>` for those.

Referencing objects in another object
.....................................

.. code-block:: gherkin

    Given there is a category named "tech"
    Given there is a post named "my-post" with:
      | title   | category |
      | My Post | tech     |

The property ``Post::$category`` expects a ``Category`` object. Foundry detects this and looks up
the category named "tech" in the registry.

.. tip::

    If for any reason the property type cannot be resolved, you can use the special syntax ``<foundry:object(type, name)>``:

    .. code-block:: gherkin

        Given there is a category named "tech"
        Given there is a post named "my-post" with:
          | title   | category                         |
          | My Post | <foundry:object(category, tech)> |

    The ``<foundry:object(type, name)>`` syntax is an escape hatch for edge cases where automatic type resolution fails.
    Prefer using automatic resolution (just the object name) whenever possible, as it is cleaner and more readable.

You can also reference the **latest object** of a type with ``<foundry:lastObject(type)>``, without naming it.
It is resolved from the database (the row with the highest id), so it also sees objects created by the
application under test — like ``<foundry:lastId(type)>`` below. It comes in handy in assertion tables:

.. code-block:: gherkin

    Given there is a category
    And there is a post named "my-post" with:
      | title   | category                       |
      | My Post | <foundry:lastObject(category)> |

    Then post named "my-post" should have properties:
      | category                       |
      | <foundry:lastObject(category)> |

.. note::

    ``<foundry:object(...)>`` and ``<foundry:lastObject(...)>`` resolve to **objects**: they only work
    inside the property tables of the built-in steps. The id placeholders described below resolve to
    **scalar** values and also work in PyStrings and in the table cells of any step.

.. note::

    Objects can be referenced by their name until the next database reset occurs. How long they persist depends on your
    ``database_reset_mode``. In any case, the object registry is always cleared between features, even when using
    ``database_reset_mode: disabled`` (the data may still exist in the database, but the named references are lost).
    This is also true for the assertions and id access described below.

Assertions
..........

.. code-block:: gherkin

    # count objects of a type
    Then 2 contacts should exist

    # assert a specific object has properties
    Then contact named "john" should have properties:
      | name     |
      | John Doe |

    # You can also use various natural language forms:
    Then the contact named "john" should exist and have properties:
      | name     |
      | John Doe |

    # assert if objects are persisted or not: the database is checked whenever the
    # object is persisted and identifiable (objects from non-persistent factories
    # fall back to a registry-only check).
    # "should exist" requires the name to have been registered by a "Given" step (or a fixture),
    # then asserts the row is still present in the database.
    Then contact named "john" should exist

    # "should not exist" passes if the name was never registered, or if the row was
    # deleted from the database (e.g. by the endpoint under test).
    Then contact named "jane" should not exist

    # assert against the database with a set of properties, whoever created the
    # row (a Foundry "Given" step or the application under test):
    Then a contact should exist with:
      | name     |
      | John Doe |
    Then no contact should exist with:
      | name |
      | Jane |

    # assert by id, either a literal one or an id placeholder (see below).
    # Like names, ids must be quoted when they contain a space:
    Then the contact with id 42 should exist
    Then the contact with id "<foundry:id(contact, john)>" should have properties:
      | name     |
      | John Doe |
    Then the contact with id 42 should not exist

.. _accessing-ids-of-created-objects:

Accessing ids of created objects
................................

.. code-block:: gherkin

    Given there is a contact named "john"

    # Access the id of the last contact in the database:
    When I am on "/contacts/<foundry:lastId(contact)>"

    # Be even more specific with the name:
    When I am on "/contacts/<foundry:id(contact, john)>"

.. note::

    The ``foundry:`` prefix prevents any clash with Scenario Outline tokens (which also use the
    ``<...>`` syntax) or with literal text handled by the application under test: any ``<...>``
    value without the prefix is left untouched by Foundry.

.. tip::

    Several placeholders can be combined in a single step argument:

    .. code-block:: gherkin

        When I am on "/categories/<foundry:id(category, tech)>/posts/<foundry:lastId(post)>"

.. warning::

    Inside a **quoted** step argument, write multi-word names **without** quotes: a quote inside the
    placeholder would close the step pattern's own ``"([^"]*)"`` group prematurely, and the step would
    no longer match. Quoted names remain valid in PyStrings and table cells, which are not captured
    by a quoted pattern:

    .. code-block:: gherkin

        # inline arguments: no quotes around multi-word names
        When I am on "/events/<foundry:id(event date, opening)>"

        # PyStrings and table cells: quoted names are fine
        Then the response should equal:
          """
          <foundry:id("event date", "opening")>
          """

.. warning::

    ``<foundry:lastId(...)>`` is resolved from the database: the row with the **highest id** is considered the
    last one. This works whoever created the row — a Foundry ``Given`` step, a fixture, or the
    application under test — but it assumes ids follow the creation order (auto-increment columns,
    sequences, or time-ordered uids such as Uuid v7 and Ulid). For randomly distributed ids (e.g.
    Uuid v4), name the object and use ``<foundry:id(factory, name)>`` instead.

.. warning::

    The ``<foundry:lastId(...)>`` and ``<foundry:id(...)>`` syntax only work for object which have "simple" ids (integer, string or Uuid).
    This means it won't work for objects with `composite keys <https://www.doctrine-project.org/projects/doctrine-orm/en/3.6/tutorials/composite-primary-keys.html>`_
    nor for `derived entities <https://www.doctrine-project.org/projects/doctrine-orm/en/3.6/tutorials/composite-primary-keys.html#use-case-2-simple-derived-identity>`_.

.. note::

    ``<foundry:id(factory, name)>`` relies on the object registry: as for object references, these ids can be
    accessed until the next database reset occurs, and they are cleared after each feature.
    ``<foundry:lastId(factory)>`` only relies on the database content.

To sum up — the object placeholders resolve to objects, so they can only live in the property
tables the built-in steps normalize, while the id placeholders resolve to scalar values with
``#[Transform]``, applied to plain step arguments, PyStrings and tables alike:

.. list-table::
    :header-rows: 1

    * - Placeholder
      - Works in
      - Resolved from
    * - ``<foundry:object(type, name)>``
      - Property tables of the built-in steps
      - Object registry
    * - ``<foundry:lastObject(type)>``
      - Property tables of the built-in steps
      - Database (row with the highest id)
    * - ``<foundry:id(type, name)>``
      - Any step argument (plain, PyString, table cell)
      - Object registry
    * - ``<foundry:lastId(type)>``
      - Any step argument (plain, PyString, table cell)
      - Database (row with the highest id)

Overriding built-in step definitions
....................................

If some built-in step definitions don't fit your need — a wording is too generic and conflicts with your own steps,
or you simply want another phrasing — compose your own context from the step traits and **re-define** the methods you
want to change. A method re-defined by the composing class takes precedence over the trait one, attributes included:
your wording really **replaces** the built-in one. Alias the trait method as ``private`` to keep access to the
built-in implementation (Behat only reads public methods, so the built-in wording carried by the alias stays
invisible)::

    // tests/Behat/CustomFoundryContext.php
    namespace App\Tests\Behat;

    use Behat\Step\Given;
    use Zenstruck\Foundry\Test\Behat\AssertionSteps;
    use Zenstruck\Foundry\Test\Behat\CreationSteps;
    use Zenstruck\Foundry\Test\Behat\FoundryContextInterface;
    use Zenstruck\Foundry\Test\Behat\PlaceholderTransforms;

    final class CustomFoundryContext implements FoundryContextInterface
    {
        use AssertionSteps;
        use CreationSteps {
            createObject as private builtinCreateObject;
        }
        use PlaceholderTransforms;

        #[Given('create a :factoryShortName called :objectName')]
        public function createObject(string $factoryShortName, ?string $objectName = null): void
        {
            $this->builtinCreateObject($factoryShortName, $objectName);
        }
    }

Then use your context **instead of** ``FoundryContext`` in your ``behat.yaml``:

.. code-block:: yaml

    default:
        suites:
            main:
                contexts:
                    - App\Tests\Behat\CustomFoundryContext

You can now write:

.. code-block:: gherkin

    Given create a contact called "john"

The built-in wordings of ``createObject`` (``there is a(n) :factoryShortName``, …) don't exist anymore in this
context, while every step you don't re-define keeps its built-in wording. Everything being plain PHP attributes on
real methods, your IDE resolves the wordings, autocompletes them in ``.feature`` files and navigates to the methods.

Two more customizations fall out of the same mechanism:

* **change the implementation** behind a built-in wording: re-define the method and re-declare the built-in pattern
  (there is no duplicate, the trait one is gone);
* **remove a step**: re-define the method without any step attribute.

The built-in ``#[Transform]`` methods resolving the :ref:`id placeholders <accessing-ids-of-created-objects>` can be
replaced the same way — here the placeholder syntax becomes ``[lastId(...)]`` in your feature files::

    use Behat\Transformation\Transform;
    use Zenstruck\Foundry\Test\Behat\PlaceholderTransforms;

    use PlaceholderTransforms {
        transformLastIdForSpecificObject as private builtinTransformLastIdForSpecificObject;
    }

    #[Transform('/(.*)\[lastId\(([^)]+?)\)\](.*)/')]
    public function transformLastIdForSpecificObject(string $before, string $factoryShortName, string $after): string
    {
        return $this->builtinTransformLastIdForSpecificObject($before, $factoryShortName, $after);
    }

Delegating to the built-in implementation is enough, whatever your custom syntax looks like: it rebuilds
the canonical ``<foundry:lastId(...)>`` placeholder from the captured groups before resolving it.

.. warning::

    Your wording must keep the same **placeholders / capturing groups** as the built-in pattern (``:factoryShortName``
    and ``:objectName`` for turnip patterns, ``(?P<factoryShortName>...)`` and ``(?P<objectName>...)`` for regex
    patterns). Named capture groups are recommended; anonymous groups also work as long as they appear in the
    same order as the underlying method parameters.

Loading Fixtures with Tags
~~~~~~~~~~~~~~~~~~~~~~~~~~

Foundry's Behat extension leverages :ref:`the #[AsFixture] attribute <as-fixture-attribute>` in order to load stories.

First, mark a Story with the ``#[AsFixture]`` attribute:

::

    use Zenstruck\Foundry\Attribute\AsFixture;
    use Zenstruck\Foundry\Story;

    #[AsFixture(name: 'my-contacts')]
    final class ContactsStory extends Story
    {
        public function build(): void
        {
            $this->addState('john', ContactFactory::createOne(['name' => 'John']));
            $this->addState('jane', ContactFactory::createOne(['name' => 'Jane']));
            $this->addState('bob', ContactFactory::createOne(['name' => 'Bob']));
        }
    }

Then use the ``@withFixture`` tag to load a Story before a scenario:

.. code-block:: gherkin

    @withFixture(my-contacts)
    Scenario: View contacts
      Then 3 contacts should exist

    @withFixture(my-contacts)
    Scenario: Assert john exists
      # Objects added with "addState()" are automatically available in the objects registry and can be
      # referenced in your scenarios.
      Then contact named "john" should have properties:
        | name     |
        | John     |

The tag can be repeated to load several fixtures (``@withFixture(users) @withFixture(products)``),
and it also accepts an ``#[AsFixture]`` group name to load all the stories of that group at once.

The ``@withFixture`` tag can also be used on a **feature**: the fixtures are then loaded for every
scenario in that feature, and reloaded after each database reset and at each new feature. Note that with
``database_reset_mode: disabled``, this means the fixture rows accumulate in the database across features:

.. code-block:: gherkin

    @withFixture(my-contacts)
    Feature: Contacts management
      Scenario: List contacts
        Then 3 contacts should exist

      Scenario: Find john
        Then contact named "john" should exist

.. tip::

    When combining ``@withFixture`` with ``@resetDB`` (either on a scenario or inherited from the feature), the fixtures
    are automatically reloaded after the database is reset.

    .. code-block:: gherkin

        @withFixture(my-contacts)
        Feature: Contacts management
          Scenario: List all contacts
            Then 3 contacts should exist

          @resetDB
          Scenario: Start fresh but still have fixtures
            # Database was reset, but fixtures were reloaded
            Then 3 contacts should exist

.. note::

    ``@withFixture`` also works with Scenario Outlines (``Examples`` tables).

Bundle Configuration
--------------------

Since the bundle is intended to be used in your *dev* and *test* environments, you'll want the configuration
for each environment to match. The easiest way to do this is to use *YAML anchors* with ``when@dev``/``when@test``.
This way, there is just one place to set your config.

.. configuration-block::

    .. code-block:: yaml

        # config/packages/zenstruck_foundry.yaml
        when@dev: &dev
            zenstruck_foundry:
                # ... put all your config here

        when@test: *dev # "copies" the config from above

Full Default Bundle Configuration
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

.. code-block:: yaml

    zenstruck_foundry:
        # Enable auto-refresh with lazy objects (PHP >= 8.4 only).
        enable_auto_refresh_with_lazy_objects: false

        # Configure faker to be used by your factories.
        faker:

            # Change the default faker locale.
            locale:               null # Example: fr_FR

            # Automatically manage faker seed to ensure consistent data between test runs.
            manage_seed:          true

            # Customize the faker service.
            service:              null # Example: my_faker

        # Configure the default instantiator used by your factories.
        instantiator:

            # Use the constructor to instantiate objects.
            use_constructor:      ~

            # Whether or not to allow extra attributes.
            allow_extra_attributes: false

            # Whether or not to skip setters and force set object properties (public/private/protected) directly.
            always_force_properties: false

            # Customize the instantiator service.
            service:              null # Example: my_instantiator
        orm:
            reset:

                # DBAL connections to reset with the reset database mechanism
                connections:

                    # Default:
                    - default

                # Entity Managers to reset with the reset database mechanism
                entity_managers:

                    # Default:
                    - default

                # Reset mode to use with the reset database mechanism ("auto" migrates if the app has migrations, otherwise resets the schema)
                # Not setting it is deprecated: it falls back to "schema" but will default to "auto" in 3.0
                mode:                 null # One of "schema"; "migrate"; "auto"
                migrations:

                    # Migration configurations
                    configurations:       []

        mongo:
            reset:

                # Document Managers to reset with the reset database mechanism
                document_managers:

                    # Default:
                    - default

        # Array of stories that should be used as global state.
        global_state:         []

        make_factory:

            # Default namespace where factories will be created by maker.
            default_namespace:    Factory

            # Add "beginner" hints in the created factory.
            add_hints:    true
        make_story:

            # Default namespace where stories will be created by maker.
            default_namespace:    Story
