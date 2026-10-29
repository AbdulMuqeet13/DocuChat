<?php

namespace App\Services\AI\Data;

/**
 * A JSON Schema the model's output must follow. Every object in the schema
 * must set "additionalProperties": false and list all keys in "required".
 */
final readonly class JsonSchema
{
    /**
     * @param  array<string, mixed>  $schema
     */
    public function __construct(
        public string $name,
        public array $schema,
    ) {}
}
