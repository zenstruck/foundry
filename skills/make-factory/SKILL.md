---
name: make-factory
description: Create or update a Zenstruck Foundry model factory for a Doctrine entity, document, or plain object, with suitable default values
---

# Make Factory

Create or update a Zenstruck Foundry factory class for a Doctrine entity/document or a plain
object. Choose suitable `defaults()` from the target's mapping and property names. Preserve
custom logic when updating an existing factory.

## Arguments

- `<Class>`: The target class or an existing factory to update, as a short name (`Post`,
  `PostFactory`) or a fully-qualified class name (`App\Entity\Post`, `App\Factory\PostFactory`).
  New factories use the target's short name with the `Factory` suffix.
- No args: prompt the user (list entities under `<src>/Entity/`, or accept an FQCN for a
  non-persisted object).

## Workflow

### Step 0 - Detect project conventions

Read `composer.json` for the PSR-4 roots:
- `autoload.psr-4` root + source path (e.g. `"App\\"` → `"src/"`).
- `autoload-dev.psr-4` test root (e.g. `"App\\Tests\\"` → `"tests/"`).

Defaults if absent: namespace `App` / `src/`, test namespace `App\Tests` / `tests/`.

Foundry's default factory namespace is `Factory` (override: `make_factory.default_namespace` in
`config/packages/zenstruck_foundry.yaml`). Also honour `make_factory.add_hints` (default **true**).

Determine the minimum supported **PHP version** from `composer.json` `require.php` - it selects
the base class and available syntax below. Do not assume the consumer requires PHP 8.4 just
because the installed CLI supports it.

Derived paths:
- **App factory** (default): `<src>/Factory/`, namespace `<RootNamespace>\Factory`
- **Test factory** (`--test`): `<testDir>/Factory/`, namespace `<RootNamespace>\Tests\Factory`

If the user passes `--namespace <NS>`, use it in place of `Factory` (still relative to the root
namespace, still prefixed with `Tests\` when `--test`). For an entity in a sub-namespace
(`App\Entity\Blog\Post`), mirror the suffix under the factory namespace (`App\Factory\Blog`).

### Step 1 - Resolve the target class

- If the user names an existing factory, read its `class()` method to resolve the target.
- Otherwise, resolve a short target name to `<src>/Entity/<Name>.php` (or the project's document
  directory). If that file doesn't exist, ask the user for the full class; it may be a
  non-Doctrine object to treat as `--no-persistence`.
- If no argument, list the entity classes under `<src>/Entity/` and let the user choose, or let
  them type an FQCN for a plain object.
- Search existing factories for the resolved target before creating a new file, including custom
  namespaces and test factories. If several match and the request does not identify one, ask
  which to update.
- The generated factory class name is `<ShortName>Factory` (e.g. `Post` → `PostFactory`).

### Step 2 - Persistence & options

Decide whether the target is **persisted** (a Doctrine entity - its class has an `#[ORM\Entity]`
attribute / is a managed class) or **not persisted** (`--no-persistence`). This selects the base
class:

| Case | Base class (FQCN) |
|------|-------------------|
| Persisted, PHP ≥ 8.4 | `Zenstruck\Foundry\Persistence\PersistentObjectFactory` |
| Persisted, PHP < 8.4 | `Zenstruck\Foundry\Persistence\PersistentProxyObjectFactory` |
| Not persisted (`--no-persistence`) | `Zenstruck\Foundry\ObjectFactory` |

Use the requested options or existing project conventions, otherwise apply these defaults:
- **`--test`** - generate under `tests/` instead of `src/`.
- **`--all-fields`** - generate defaults for *all* columns, not only required (non-nullable) ones.
  Default: only required fields.
- **Hints** - include the beginner hint scaffolding (constructor, `initialize()`, todo phpdocs).
  Defaults to the `add_hints` config value (true).
- **`--with-phpdoc`** - add `@method`/`@phpstan-method` phpdoc. **Discouraged** and off by default;
  only include it if the user explicitly asks.

Resolve the factory path `<factoryDir>/<ShortName>Factory.php` for a new factory. If a factory
already exists for the target, switch to **update mode** and retain its path, namespace, base
class, and scaffolding. Read the whole factory before editing. If the intended path is occupied
by a factory for a different target, ask for another name or location instead of overwriting it.

### Step 3 - Guess `defaults()` from the mapping

For a **persisted** entity, read the entity file and build the `defaults()` array by walking its
mapped fields **in declaration order**:

- **Always skip identifiers.** Skip nullable fields unless `--all-fields` is set.
- Choose Faker formatters using the property's name, PHP type, validation constraints, and domain
  context, rather than its Doctrine type alone. For example, use `self::faker()->safeEmail()` for
  an email address, `phoneNumber()` for a phone number, `firstName()` / `lastName()` for person
  names, `url()` for a URL, or `slug()` for a slug. Use context to distinguish a person's name
  from a product or company name.
- Keep values compatible with the mapped type, column length, numeric bounds/precision, and
  validation constraints. Use `self::faker()->unique()` when uniqueness is required. Do not
  truncate structured values such as emails into invalid values to satisfy a length limit.
- When no more suitable formatter is apparent, fall back to the Doctrine column type (length
  `N` substituted from `length:`):

  | Doctrine type | Generated value |
  |---------------|-----------------|
  | `string`, `text`, `ascii_string` | `self::faker()->text(N),` (omit `N` if no length) |
  | `boolean` | `self::faker()->boolean(),` |
  | `integer`, `int`, `bigint` | `self::faker()->randomNumber(),` |
  | `smallint` | `self::faker()->numberBetween(1, 32767),` |
  | `float`, `decimal` | `self::faker()->randomFloat(),` |
  | `datetime`, `datetime_mutable`, `date`, `time` | `self::faker()->dateTime(),` |
  | `datetime_immutable`, `date_immutable` | `\DateTimeImmutable::createFromMutable(self::faker()->dateTime()),` |
  | `json`, `array`, `simple_array` | `[],` |
  | `guid` | `self::faker()->uuid(),` |
  | `uuid` | `Uuid::fromString(self::faker()->uuid()),` (add `use Symfony\Component\Uid\Uuid;`) |
  | *unknown* | `null, // TODO add <TYPE> type manually` |

- **Enum columns** (`enumType:`): generate a random case, e.g.
  `self::faker()->randomElement(<Enum>::cases()),` and import the enum.
- **Required (non-nullable) to-one relations** (`ManyToOne`/`OneToOne` owning, join column not
  nullable): add `'<field>' => <TargetShortName>Factory::new(),` and note the related factory must
  exist. Skip to-many relations. Nullable relations are only included with `--all-fields`.

For a new factory for a **non-persisted** object, generate an empty `defaults()` (return `[]`)
with a todo hint - a plain class has no mapping to introspect.

For a new factory, emit the array keys in field declaration order.

**Update mode:** apply the requested changes. When asked to sync with the mapping, compare the
target's current fields with the existing `defaults()`. Add missing required fields, plus missing
nullable fields when `--all-fields` is requested. Preserve existing values and ordering, including
hand-written Faker choices, callable defaults, and composed defaults. Change an existing value
only when the request calls for it; flag obsolete fields or values incompatible with the mapping
instead of silently replacing custom logic. Do not add a second entry for a field already
supplied by the existing defaults.

### Step 4 - Present plan

Print a concise summary of the proposed changes:
- Factory class and path (new or **update**)
- Target class + base factory class
- Options: test / all-fields / hints / with-phpdoc
- The new or changed `defaults()` entries (field → value), and any obsolete or incompatible entries
- Any imports that will be added (entity, `Uuid`, related factories, enums)
- Warn about referenced factories/entities that don't exist yet

Proceed with the requested creation or update. Ask only if an unresolved choice changes the
target or requires replacing existing custom logic beyond the request.

### Step 5 - Generate or update the factory

**Create mode:** write `<factoryDir>/<ShortName>Factory.php` in this shape:

```php
<?php

namespace <FactoryNamespace>;

use <Target FQCN>;
use <Base factory FQCN>;
<...any extra uses: Uuid, related factories, enums...>

/**
 * @extends <BaseFactoryShortName><<TargetShortName>>
 */
final class <ShortName>Factory extends <BaseFactoryShortName>
{
    #[\Override]
    public static function class(): string
    {
        return <TargetShortName>::class;
    }

    #[\Override]
    protected function defaults(): array|callable
    {
        return [
            // guessed defaults, one per line: '<field>' => <value>,
        ];
    }

    #[\Override]
    protected function initialize(): static
    {
        return $this
            // ->afterInstantiate(function(<TargetShortName> $<var>): void {})
        ;
    }
}
```

Rules for generation:
- Class is always `final` and extends the resolved base factory class.
- Always include the `@extends <Base><Target>` phpdoc and the `class()` method.
- **`#[\Override]`** on `class()`, `defaults()`, and `initialize()` only when the project's minimum
  supported PHP version is ≥ 8.3.
- **Hints on** (default): also emit the `__construct()` hint block, the `// @todo add your default
  values here` phpdoc, `initialize()`, and the `defaults(): array|callable` return type. **Hints
  off**: omit `__construct()` and `initialize()`, and use `defaults(): array` (no `|callable`), and
  drop the todo phpdocs.
- `--with-phpdoc` (only if requested): add the `@method`/`@phpstan-method` lines above the class
  (e.g. `@method Post create(...)`, static + instance variants).
- Import only what is used; group the entity/object and base class first, extra uses after.
- Always end the file with a trailing newline.

**Update mode:** make targeted edits to the existing factory instead of regenerating it from the
skeleton. Keep its constructor and injected services, `initialize()` hooks, named state methods,
attributes, and PHPDoc. Add only imports needed by the changes; preserve imports used elsewhere
in the class. Do not switch base classes, add hint scaffolding, or change method signatures as a
side effect of refreshing defaults.

### Step 6 - Post-generation instructions

Tell the user:
1. Review the changed defaults and any fields that still need manual values. Add named state
   methods if needed.
2. Make sure any **related factories** referenced in `defaults()` exist (generate them with this
   skill).
3. Use it: `<ShortName>Factory::createOne([...])`, `::createMany(n)`,
   `::new()->withoutPersisting()`, etc. Reference it from stories (see the `make-story` skill).
4. Docs: https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#factories

## Rules

- For new factories, pick the base class from persistence + PHP version (see the table).
- Choose `defaults()` from the actual mapping and property semantics. Always skip identifiers;
  skip nullable fields unless `--all-fields`.
- New factories are named `<ShortName>Factory` and are `final`; preserve existing declarations
  when updating.
- Do not import unused classes; add `Uuid`/enum/related-factory imports only when referenced.
- Respect the `add_hints` config for the hint scaffolding; omit `--with-phpdoc` unless requested
  (it is deprecated).
- If the factory already exists, update it in place and preserve its custom logic.
