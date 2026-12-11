<?php

/*
 * This file is part of the zenstruck/foundry package.
 *
 * (c) Kevin Bond <kevinbond@gmail.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Zenstruck\Foundry\Maker\Factory;

use Doctrine\ODM\MongoDB\Mapping\ClassMetadata as ODMClassMetadata;
use Doctrine\ORM\Mapping\ClassMetadata as ORMClassMetadata;
use Doctrine\ORM\Mapping\FieldMapping;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Uid\Ulid;
use Symfony\Component\Uid\Uuid;

/**
 * @internal
 */
final class DoctrineScalarFieldsDefaultPropertiesGuesser extends AbstractDoctrineDefaultPropertiesGuesser
{
    private const DEFAULTS = [
        'ARRAY' => '[],',
        'ASCII_STRING' => 'self::faker()->text({length}),',
        'BIGINT' => 'self::faker()->randomNumber(),',
        'BLOB' => 'self::faker()->text(),',
        'BOOLEAN' => 'self::faker()->boolean(),',
        'DATE' => 'self::faker()->dateTime(),',
        'DATE_MUTABLE' => 'self::faker()->dateTime(),',
        'DATE_IMMUTABLE' => '\DateTimeImmutable::createFromMutable(self::faker()->dateTime()),',
        'DATETIME' => 'self::faker()->dateTime(),',
        'DATETIME_MUTABLE' => 'self::faker()->dateTime(),',
        'DATETIME_IMMUTABLE' => '\DateTimeImmutable::createFromMutable(self::faker()->dateTime()),',
        'DATETIMETZ_MUTABLE' => 'self::faker()->dateTime(),',
        'DATETIMETZ_IMMUTABLE' => '\DateTimeImmutable::createFromMutable(self::faker()->dateTime()),',
        'DECIMAL' => 'self::faker()->randomFloat(),',
        'FLOAT' => 'self::faker()->randomFloat(),',
        'GUID' => 'self::faker()->uuid(),',
        'INTEGER' => 'self::faker()->randomNumber(),',
        'INT' => 'self::faker()->randomNumber(),',
        'JSON' => '[],',
        'JSONB' => '[],',
        'JSON_ARRAY' => '[],',
        'SIMPLE_ARRAY' => '[],',
        'SMALLINT' => 'self::faker()->numberBetween(1, 32767),',
        'STRING' => 'self::faker()->text({length}),',
        'TEXT' => 'self::faker()->text({length}),',
        'TIME_MUTABLE' => 'self::faker()->datetime(),',
        'TIME_IMMUTABLE' => '\DateTimeImmutable::createFromMutable(self::faker()->datetime()),',
        'ULID' => 'Ulid::fromString(self::faker()->uuid()),',
        'UUID' => 'Uuid::fromString(self::faker()->uuid()),',
    ];

    private const ARRAY_TYPES = ['ARRAY', 'COLLECTION', 'HASH', 'JSON', 'JSON_ARRAY', 'JSONB', 'SIMPLE_ARRAY'];

    public function __invoke(SymfonyStyle $io, MakeFactoryData $makeFactoryData, MakeFactoryQuery $makeFactoryQuery): void
    {
        /** @var ODMClassMetadata|ORMClassMetadata $metadata */
        $metadata = $this->getClassMetadata($makeFactoryData);

        $ids = $metadata->getIdentifierFieldNames();

        foreach ($metadata->fieldMappings as $property) {
            if (\is_array($property) && ($property['embedded'] ?? false)) {
                // skip ODM embedded
                continue;
            }

            $fieldName = $this->extractFieldMappingData($property, 'fieldName');

            if (\str_contains($fieldName, '.')) {
                // this is a "subfield" of an ORM embeddable field.
                continue;
            }

            $nullable = $this->extractFieldMappingData($property, 'nullable', false);

            // ignore identifiers and nullable fields
            if ((!$makeFactoryQuery->isAllFields() && $nullable) || \in_array($fieldName, $ids, true)) {
                continue;
            }

            $unique = $this->isUnique($metadata, $property);

            // unlike relational databases, MongoDB only allows a single null value in a unique index
            $nullable = $nullable && $makeFactoryData->acceptsNull($fieldName) && !($unique && $metadata instanceof ODMClassMetadata);

            $type = \mb_strtoupper($this->extractFieldMappingData($property, 'type'));
            if ($this->extractFieldMappingData($property, 'enumType')) {
                $makeFactoryData->addEnumDefaultProperty(
                    $fieldName,
                    $this->extractFieldMappingData($property, 'enumType'),
                    isList: \in_array($type, self::ARRAY_TYPES, true),
                    nullable: $nullable,
                    unique: $unique,
                );

                continue;
            }

            $value = "null, // TODO add {$type} type manually";
            $length = $this->extractFieldMappingData($property, 'length', '');

            if ('ULID' === $type) {
                $makeFactoryData->addUse(Ulid::class);
            }

            if ('UUID' === $type) {
                $makeFactoryData->addUse(Uuid::class);
            }

            $value = FakerFormatterGuesser::guess($fieldName, $type, \is_int($length) ? $length : null)
                ?? self::DEFAULTS[$type]
                ?? $value;

            $makeFactoryData->addDefaultProperty($fieldName, \str_replace('{length}', (string) $length, $value), $nullable, $unique);
        }
    }

    public function supports(MakeFactoryData $makeFactoryData): bool
    {
        return $makeFactoryData->isPersisted();
    }

    /**
     * Unique constraints on several fields are ignored: none of their fields is unique by itself.
     */
    private function isUnique(ODMClassMetadata|ORMClassMetadata $metadata, FieldMapping|array $fieldMapping): bool
    {
        if ($metadata instanceof ODMClassMetadata) {
            return array_any(
                $metadata->getIndexes(),
                static fn(array $index): bool => ($index['options']['unique'] ?? false) && [$fieldMapping['name']] === \array_keys($index['keys']),
            );
        }

        return $this->extractFieldMappingData($fieldMapping, 'unique', false)
            || array_any(
                $metadata->table['uniqueConstraints'] ?? [],
                fn(array $constraint): bool => [$this->extractFieldMappingData($fieldMapping, 'fieldName')] === ($constraint['fields'] ?? null)
                    || [$this->extractFieldMappingData($fieldMapping, 'columnName')] === ($constraint['columns'] ?? null),
            );
    }

    // handles both ORM 3 & 4
    private function extractFieldMappingData(FieldMapping|array $fieldMapping, string $field, mixed $default = null): mixed
    {
        if ($fieldMapping instanceof FieldMapping) {
            return $fieldMapping->{$field};
        }

        return $fieldMapping[$field] ?? $default;
    }
}
