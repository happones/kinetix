<?php

declare(strict_types=1);

namespace Happones\Kinetix\Forms\Contracts;

/**
 * A field whose one value is kept in several attributes of the record (a map
 * pin in `latitude` and `longitude` columns, say).
 *
 * The form fills the field from those attributes and, on save, writes them
 * back instead of an attribute named after the field. Validation still runs
 * on the field's own name, against its whole value.
 */
interface WritesAttributes
{
    /**
     * The attributes the value is kept in. Empty when it is kept in the
     * attribute named after the field, like any other field.
     *
     * @return list<string>
     */
    public function attributeNames(): array;

    /**
     * The field's value from its attributes' stored values.
     *
     * @param array<string, mixed> $attributes attribute => stored value
     */
    public function stateFromAttributes(array $attributes): mixed;

    /**
     * The attributes to write for the field's (dehydrated) value.
     *
     * @return array<string, mixed> attribute => value
     */
    public function attributesFromState(mixed $state): array;
}
