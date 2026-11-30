<?php

namespace SIU\Kolla\SchemaRegistry;

final class ValidatedJson
{
    public function __construct(
        public readonly object $object,
        public readonly array $array,
        public readonly string $schemaName,
        public readonly string $schemaVersion
    ) {}

    function getArray()
    {
        return $this->array;
    }

    function getObject()
    {
        return $this->object;
    }
}
